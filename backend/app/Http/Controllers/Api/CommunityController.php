<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CommunityController extends Controller
{
    private function workspace(Request $request, string $church)
    {
        $workspace = $request->user()->churches()->where('churches.id', $church)->firstOrFail();
        abort_unless(in_array($workspace->pivot->role, ['owner', 'admin', 'member'], true), 403);
        return $workspace;
    }

    private function listings(int $churchId)
    {
        return DB::table('communities as c')->join('community_categories as cat', 'cat.id', '=', 'c.category_id')
            ->leftJoin('church_saved_communities as saved', function ($join) use ($churchId) {
                $join->on('saved.community_id', '=', 'c.id')->where('saved.church_id', '=', $churchId);
            })->where('c.listing_status', 'available')
            ->select('c.id', 'c.name', 'c.description', 'c.category_id', 'cat.name as category', 'c.platform', 'c.public_url', 'c.country', 'c.location', 'c.language', 'c.sharing_requirements', 'c.content_restrictions', 'c.verification_status', 'c.last_reviewed_at')
            ->selectRaw('CASE WHEN saved.community_id IS NULL THEN 0 ELSE 1 END AS is_saved');
    }

    public function categories(Request $request, string $church)
    {
        $this->workspace($request, $church);
        return DB::table('community_categories')->orderBy('id')->get(['id', 'name']);
    }

    public function index(Request $request, string $church)
    {
        $workspace = $this->workspace($request, $church);
        $data = $request->validate([
            'q' => 'nullable|string|max:100', 'category_id' => 'nullable|integer|exists:community_categories,id',
            'country' => 'nullable|string|max:100', 'location' => 'nullable|string|max:255', 'language' => 'nullable|string|max:100',
            'platform' => 'nullable|string|max:100', 'verification_status' => ['nullable', Rule::in(['verified', 'unverified'])],
            'saved' => ['nullable', Rule::in(['1'])], 'page' => 'nullable|integer|min:1',
        ]);
        $query = $this->listings($workspace->id);
        $escape = fn ($s) => str_replace(['!', '%', '_'], ['!!', '!%', '!_'], trim($s));
        if (! empty($data['q'])) {
            $term = '%'.$escape($data['q']).'%';
            $query->where(fn ($q) => $q->whereRaw("LOWER(c.name) LIKE LOWER(?) ESCAPE '!'", [$term])->orWhereRaw("LOWER(c.description) LIKE LOWER(?) ESCAPE '!'", [$term]));
        }
        foreach (['category_id', 'country', 'language', 'platform', 'verification_status'] as $field) {
            if (isset($data[$field]) && $data[$field] !== '') $query->where('c.'.$field, $data[$field]);
        }
        if (! empty($data['location'])) $query->whereRaw("LOWER(c.location) LIKE LOWER(?) ESCAPE '!'", ['%'.$escape($data['location']).'%']);
        if (($data['saved'] ?? null) === '1') $query->whereNotNull('saved.community_id');
        return $query->orderBy('c.name')->orderBy('c.id')->paginate(10);
    }

    public function show(Request $request, string $church, string $community)
    {
        $workspace = $this->workspace($request, $church);
        return $this->listings($workspace->id)->where('c.id', $community)->first() ?? abort(404);
    }

    public function save(Request $request, string $church, string $community)
    {
        $workspace = $this->workspace($request, $church);
        DB::transaction(function () use ($workspace, $community) {
            $entry = DB::table('communities')->where('id', $community)->where('listing_status', 'available')->lockForUpdate()->first();
            abort_unless($entry, 404);
            DB::table('church_saved_communities')->insertOrIgnore(['church_id' => $workspace->id, 'community_id' => $entry->id, 'created_at' => now()]);
        });
        return response()->noContent();
    }

    public function unsave(Request $request, string $church, string $community)
    {
        $workspace = $this->workspace($request, $church);
        DB::table('church_saved_communities')->where('church_id', $workspace->id)->where('community_id', $community)->delete();
        return response()->noContent();
    }

    public function submit(Request $request, string $church)
    {
        $workspace = $this->workspace($request, $church);
        $allowed = ['name', 'category_id', 'description', 'platform', 'public_url', 'country', 'location', 'language', 'sharing_requirements', 'content_restrictions'];
        if (array_diff(array_keys($request->all()), $allowed)) throw ValidationException::withMessages(['request' => 'Unexpected fields are not allowed.']);
        $data = $request->validate([
            'name' => 'required|string|max:255', 'category_id' => 'required|integer|exists:community_categories,id',
            'platform' => 'required|string|max:100', 'public_url' => ['required', 'string', 'max:2048', 'url:https'],
            'description' => 'nullable|string|max:5000', 'country' => 'nullable|string|max:100', 'location' => 'nullable|string|max:255',
            'language' => 'nullable|string|max:100', 'sharing_requirements' => 'nullable|string|max:5000', 'content_restrictions' => 'nullable|string|max:5000',
        ]);
        $id = DB::table('community_submissions')->insertGetId(array_merge($data, ['church_id' => $workspace->id, 'submitted_by_user_id' => $request->user()->id, 'status' => 'pending_review', 'created_at' => now(), 'updated_at' => now()]));
        return response()->json(['id' => $id, 'status' => 'pending_review', 'message' => 'Submitted for review; not yet verified or published.'], 201);
    }
}
