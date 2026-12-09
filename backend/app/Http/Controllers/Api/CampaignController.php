<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\ContentPost;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CampaignController extends Controller
{
    private function workspace(Request $request, string $church)
    {
        $workspace = $request->user()->churches()->where('churches.id', $church)->firstOrFail();
        abort_unless(in_array($workspace->pivot->role, ['owner', 'admin', 'member'], true), 403);
        return $workspace;
    }
    private function result(Campaign $campaign): Campaign
    {
        return $campaign->load(['creator:id,name', 'content:id,church_id,title,caption,category_id,status', 'content.category:id,name']);
    }
    private function validateInput(Request $request, bool $update): array
    {
        $allowed = ['name', 'description', 'content_post_id'];
        if ($update) $allowed[] = 'version';
        if (array_diff(array_keys($request->all()), $allowed)) throw ValidationException::withMessages(['request' => 'Unexpected fields are not allowed.']);
        return $request->validate([
            'name' => 'required|string|max:255', 'description' => 'nullable|string|max:5000',
            'content_post_id' => 'required|integer|min:1', 'version' => $update ? 'required|integer|min:1' : 'prohibited',
        ]);
    }
    public function index(Request $request, string $church)
    {
        $workspace = $this->workspace($request, $church);
        $filter = $request->validate(['editable' => 'nullable|in:1']);
        $query = Campaign::where('church_id', $workspace->id);
        if (($filter['editable'] ?? null) === '1') {
            $query->where('status', 'draft');
            if ($workspace->pivot->role === 'member') $query->where('created_by', $request->user()->id);
        }
        return $query->with(['creator:id,name', 'content:id,church_id,title,caption,category_id,status', 'content.category:id,name'])->orderByDesc('id')->paginate(10);
    }
    public function show(Request $request, string $church, string $campaign)
    {
        $workspace = $this->workspace($request, $church);
        return $this->result(Campaign::where('church_id', $workspace->id)->findOrFail($campaign));
    }
    public function store(Request $request, string $church)
    {
        $this->workspace($request, $church);
        $data = $this->validateInput($request, false);
        $campaign = DB::transaction(function () use ($request, $church, $data) {
            $workspace = $this->workspace($request, $church);
            $content = ContentPost::where('church_id', $workspace->id)->where('status', 'draft')->whereKey($data['content_post_id'])->lockForUpdate()->first();
            if (! $content) throw ValidationException::withMessages(['content_post_id' => 'Choose an available draft from this church.']);
            $campaign = new Campaign();
            $campaign->church_id = $workspace->id; $campaign->created_by = $request->user()->id;
            $campaign->name = $data['name']; $campaign->description = $data['description'] ?? null;
            $campaign->content_post_id = $content->id; $campaign->status = 'draft'; $campaign->version = 1; $campaign->save();
            return $campaign;
        }, 3);
        return response()->json($this->result($campaign), 201);
    }
    public function update(Request $request, string $church, string $campaign)
    {
        $this->workspace($request, $church);
        $data = $this->validateInput($request, true);
        $campaign = DB::transaction(function () use ($request, $church, $campaign, $data) {
            $workspace = $this->workspace($request, $church);
            $item = Campaign::where('church_id', $workspace->id)->whereKey($campaign)->lockForUpdate()->firstOrFail();
            abort_unless($item->status === 'draft' && (in_array($workspace->pivot->role, ['owner', 'admin'], true) || $item->created_by === $request->user()->id), 403);
            if ((int) $item->version !== (int) $data['version']) abort(409, 'This campaign has changed. Reload before editing.');
            $content = ContentPost::where('church_id', $workspace->id)->where('status', 'draft')->whereKey($data['content_post_id'])->lockForUpdate()->first();
            if (! $content) throw ValidationException::withMessages(['content_post_id' => 'Choose an available draft from this church.']);
            if ((int) $item->content_post_id !== (int) $content->id) {
                DB::table('campaign_communities')->where('campaign_id', $item->id)->where('caption_mode', 'manual')->update(['caption_needs_review' => true, 'updated_at' => now()]);
            }
            $item->name = $data['name']; $item->description = $data['description'] ?? null; $item->content_post_id = $content->id;
            $item->version++; $item->save();
            return $item;
        }, 3);
        return $this->result($campaign);
    }
}
