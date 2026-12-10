<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CampaignDestinationController extends Controller
{
    private function workspace(Request $request, string $church)
    {
        $workspace = $request->user()->churches()->where('churches.id', $church)->firstOrFail();
        abort_unless(in_array($workspace->pivot->role, ['owner', 'admin', 'member'], true), 403);
        return $workspace;
    }
    private function campaign($workspace, string $id, bool $lock = false): Campaign
    {
        $query = Campaign::where('church_id', $workspace->id);
        return ($lock ? $query->lockForUpdate() : $query)->findOrFail($id);
    }
    private function editable(Request $request, $workspace, Campaign $campaign): void
    {
        abort_unless($campaign->status === 'draft' && (in_array($workspace->pivot->role, ['owner', 'admin'], true) || (int) $campaign->created_by === (int) $request->user()->id), 403);
    }
    private function fields(Request $request, array $rules): array
    {
        if (array_diff(array_keys($request->all()), array_keys($rules))) throw ValidationException::withMessages(['request' => 'Unexpected fields are not allowed.']);
        return $request->validate($rules);
    }
    private function version(Campaign $campaign, int $version): void
    {
        if ((int) $campaign->version !== $version) abort(409, 'This campaign has changed. Reload before trying again.');
    }
    public function index(Request $request, string $church, string $campaign)
    {
        $workspace = $this->workspace($request, $church);
        $item = $this->campaign($workspace, $campaign);
        $rows = DB::table('campaign_communities as cc')->join('communities as c', 'c.id', '=', 'cc.community_id')
            ->where('cc.campaign_id', $item->id)->orderBy('cc.id')
            ->select('cc.id', 'cc.community_id', 'cc.caption_mode', 'cc.caption', 'cc.caption_needs_review', 'cc.created_at', 'cc.updated_at', 'c.name', 'c.platform', 'c.listing_status', 'c.verification_status')->get();
        return response()->json(['campaign_version' => $item->version, 'destinations' => $rows]);
    }
    public function store(Request $request, string $church, string $campaign)
    {
        $this->workspace($request, $church);
        $data = $this->fields($request, ['community_id' => 'required|integer|min:1', 'version' => 'required|integer|min:1']);
        return DB::transaction(function () use ($request, $church, $campaign, $data) {
            $workspace = $this->workspace($request, $church); $item = $this->campaign($workspace, $campaign, true);
            $this->editable($request, $workspace, $item); $this->version($item, (int) $data['version']);
            // Campaign then community: suspension uses the community lock and never locks a campaign.
            $community = DB::table('communities')->where('id', $data['community_id'])->lockForUpdate()->first();
            if (! $community || $community->listing_status !== 'available') throw ValidationException::withMessages(['community_id' => 'This community is unavailable.']);
            if (DB::table('campaign_communities')->where('campaign_id', $item->id)->where('community_id', $community->id)->exists()) return response()->json(['message' => 'This community is already in the campaign.'], 409);
            $id = DB::table('campaign_communities')->insertGetId(['campaign_id' => $item->id, 'community_id' => $community->id, 'caption_mode' => 'inherited', 'caption' => null, 'caption_needs_review' => false, 'created_at' => now(), 'updated_at' => now()]);
            $item->version++; $item->save();
            return response()->json(['id' => $id, 'campaign_version' => $item->version], 201);
        }, 3);
    }
    public function update(Request $request, string $church, string $campaign, string $destination)
    {
        $this->workspace($request, $church);
        $data = $this->fields($request, ['version' => 'required|integer|min:1', 'caption_mode' => ['required', Rule::in(['inherited', 'manual'])], 'caption' => 'nullable|string|max:5000']);
        if ($data['caption_mode'] === 'inherited' && array_key_exists('caption', $data) && $data['caption'] !== null) throw ValidationException::withMessages(['caption' => 'Inherited captions cannot contain manual text.']);
        if ($data['caption_mode'] === 'manual' && (! isset($data['caption']) || preg_match('~(*UCP)\S~u', $data['caption']) !== 1)) throw ValidationException::withMessages(['caption' => 'Enter a manual caption with text, or use the source caption.']);
        return DB::transaction(function () use ($request, $church, $campaign, $destination, $data) {
            $workspace = $this->workspace($request, $church); $item = $this->campaign($workspace, $campaign, true);
            $this->editable($request, $workspace, $item); $this->version($item, (int) $data['version']);
            $row = DB::table('campaign_communities')->where('campaign_id', $item->id)->where('id', $destination)->lockForUpdate()->first();
            abort_unless($row, 404);
            DB::table('campaign_communities')->where('id', $row->id)->update(['caption_mode' => $data['caption_mode'], 'caption' => $data['caption_mode'] === 'manual' ? $data['caption'] : null, 'caption_needs_review' => false, 'updated_at' => now()]);
            $item->version++; $item->save();
            return response()->json(['campaign_version' => $item->version]);
        }, 3);
    }
    public function destroy(Request $request, string $church, string $campaign, string $destination)
    {
        $this->workspace($request, $church);
        $data = $this->fields($request, ['version' => 'required|integer|min:1']);
        return DB::transaction(function () use ($request, $church, $campaign, $destination, $data) {
            $workspace = $this->workspace($request, $church); $item = $this->campaign($workspace, $campaign, true);
            $this->editable($request, $workspace, $item); $this->version($item, (int) $data['version']);
            $row = DB::table('campaign_communities')->where('campaign_id', $item->id)->where('id', $destination)->lockForUpdate()->first();
            abort_unless($row, 404); DB::table('campaign_communities')->where('id', $row->id)->delete();
            $item->version++; $item->save(); return response()->json(['campaign_version' => $item->version]);
        }, 3);
    }
}
