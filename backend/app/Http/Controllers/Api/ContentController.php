<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ContentCategory;
use App\Models\ContentPost;
use App\Models\ContentTag;
use App\Policies\ContentPostPolicy;
use App\Services\ContentMediaCleanup;
use App\Services\VideoInspector;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ContentController extends Controller
{
    private function workspace(Request $request, string $church)
    {
        $workspace = $request->user()->churches()->where('churches.id', $church)->firstOrFail();
        abort_unless(in_array($workspace->pivot->role, ['owner', 'admin', 'member'], true), 403);
        return $workspace;
    }
    private function post($workspace, string $id): ContentPost
    {
        return ContentPost::where('church_id', $workspace->id)->findOrFail($id);
    }
    private function result(ContentPost $post): ContentPost
    {
        return $post->load(['author:id,name', 'category:id,name', 'tags:id,name', 'media:id,content_post_id,mime,size']);
    }
    public function categories(Request $request, string $church)
    {
        $this->workspace($request, $church);
        return ContentCategory::orderBy('id')->get(['id', 'name']);
    }
    public function index(Request $request, string $church)
    {
        $workspace = $this->workspace($request, $church);
        $data = $request->validate(['status' => 'nullable|in:all,draft,published,scheduled,archived,trash']);
        $status = $data['status'] ?? 'all';
        if ($status === 'trash') abort_unless(app(ContentPostPolicy::class)->manage($workspace->pivot->role), 403);
        $query = ($status === 'trash' ? ContentPost::onlyTrashed() : ContentPost::query())->where('church_id', $workspace->id)->with(['author:id,name', 'category:id,name', 'tags:id,name', 'media:id,content_post_id,mime,size']);
        if ($status !== 'trash') $status === 'all' ? $query->where('status', '!=', 'archived') : $query->where('status', $status);
        $page = $query->orderByDesc('id')->paginate(10);
        if ($status === 'trash') foreach ($page->items() as $item) $item->setAttribute('recoverable', $item->deleted_at->gt(now()->subDays(30)));
        return $page;
    }
    public function show(Request $request, string $church, string $content)
    {
        return $this->result($this->post($this->workspace($request, $church), $content));
    }
    public function save(Request $request, string $church, ?string $content = null)
    {
        // Reject non-members before potentially expensive upload inspection.
        $workspace = $this->workspace($request, $church);
        if ($content) abort_unless(app(ContentPostPolicy::class)->edit($request->user(), $this->post($workspace, $content), $workspace->pivot->role), 403);
        $data = $request->validate([
            'version' => $content ? 'required|integer|min:1' : 'prohibited',
            'title' => 'required|string|max:255', 'caption' => 'nullable|string', 'category_id' => 'required|exists:content_categories,id',
            'tags' => 'nullable|array', 'tags.*' => 'string|max:255', 'remove_media' => 'nullable|array',
            'remove_media.*' => 'integer|distinct', 'files' => 'nullable|array|max:10', 'files.*' => 'file|max:102400',
        ]);
        $remove = collect($data['remove_media'] ?? [])->map(fn ($id) => (int) $id);
        $files = $request->file('files', []);
        $newKinds = [];
        foreach ($files as $file) {
            $mime = $file->getMimeType();
            if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'video/mp4'], true)) throw ValidationException::withMessages(['files' => 'Only JPEG, PNG, WebP and MP4 files are allowed.']);
            if (str_starts_with($mime, 'image/') && ($file->getSize() > 10 * 1024 * 1024 || @getimagesize($file->getRealPath()) === false)) throw ValidationException::withMessages(['files' => 'Images must be valid and no larger than 10 MB.']);
            if ($mime === 'video/mp4') app(VideoInspector::class)->validate($file);
            $newKinds[] = str_starts_with($mime, 'image/') ? 'image' : 'video';
        }
        $created = [];
        try {
            $post = DB::transaction(function () use ($request, $church, $content, $data, $remove, $files, $newKinds, &$created) {
                $workspace = $this->workspace($request, $church);
                // A locking read excludes soft-deleted posts and sees the latest committed row.
                $post = $content ? ContentPost::where('church_id', $workspace->id)->whereKey($content)->lockForUpdate()->firstOrFail() : new ContentPost();
                if ($content) {
                    abort_unless(app(ContentPostPolicy::class)->edit($request->user(), $post, $workspace->pivot->role), 403);
                    if ((int) $data['version'] !== (int) $post->version) abort(409, 'This post has changed. Reload it before trying again.');
                }
                // Locking reads are essential here: MySQL's default repeatable-read snapshot can otherwise be stale.
                $existing = $content ? $post->media()->lockForUpdate()->get() : collect();
                if ($remove->diff($existing->pluck('id'))->isNotEmpty()) throw ValidationException::withMessages(['remove_media' => 'The attachment has changed or no longer exists. Reload and try again.']);
                $kinds = $existing->whereNotIn('id', $remove)->map(fn ($asset) => str_starts_with($asset->mime, 'image/') ? 'image' : 'video')->values()->all();
                $kinds = array_merge($kinds, $newKinds);
                if ((in_array('video', $kinds, true) && count($kinds) !== 1) || count($kinds) > 10) throw ValidationException::withMessages(['files' => 'Use up to ten images or one video, not both.']);
                foreach ($files as $file) {
                    $path = $file->store('content-media', 'local');
                    if (! $path) throw new \RuntimeException('Media storage failed.');
                    $created[] = ['path' => $path, 'mime' => $file->getMimeType(), 'size' => $file->getSize()];
                }
                if (! $content) { $post->church_id = $workspace->id; $post->author_id = $request->user()->id; $post->status = 'draft'; $post->version = 1; }
                else { $post->version++; }
                $post->title = $data['title']; $post->caption = $data['caption'] ?? null; $post->category_id = $data['category_id'];
                $post->format = count($kinds) ? ($kinds[0] === 'image' ? 'Image' : 'Video') : 'Text'; $post->save();
                $post->media()->whereIn('id', $remove)->update(['pending_delete' => true]);
                foreach ($created as $asset) $post->media()->create($asset);
                $ids = collect($data['tags'] ?? [])->map(fn ($tag) => trim($tag))->filter()->unique()->map(fn ($tag) => ContentTag::firstOrCreate(['church_id' => $workspace->id, 'name' => $tag])->id);
                $post->tags()->sync($ids->all());
                return $post;
            });
        } catch (\Throwable $error) {
            foreach ($created as $asset) app(ContentMediaCleanup::class)->enqueueOrphan($asset['path']);
            throw $error;
        }
        $cleaned = app(ContentMediaCleanup::class)->removePending($post->id);
        $post = $this->result($post); $post->setAttribute('media_cleanup_pending', ! $cleaned);
        return response()->json($post, $content ? 200 : 201);
    }
    public function duplicate(Request $request, string $church, string $content)
    {
        $this->workspace($request, $church);
        $paths = [];
        try {
            $copy = DB::transaction(function () use ($request, $church, $content, &$paths) {
                $workspace = $this->workspace($request, $church);
                $post = ContentPost::where('church_id', $workspace->id)->whereKey($content)->lockForUpdate()->firstOrFail();
                abort_unless(app(ContentPostPolicy::class)->duplicate($request->user(), $post, $workspace->pivot->role), 403);
                $media = $post->media()->lockForUpdate()->get();
                $tagIds = DB::table('content_post_tag')->where('content_post_id', $post->id)->lockForUpdate()->pluck('content_tag_id');
                $copy = $post->replicate(); $copy->version = 1; $copy->author_id = $request->user()->id; $copy->status = 'draft'; $copy->save();
                $copy->tags()->sync($tagIds->all());
                foreach ($media as $asset) {
                    $path = 'content-media/'.bin2hex(random_bytes(20));
                    if (! Storage::disk('local')->copy($asset->path, $path)) throw new \RuntimeException('Media copy failed.');
                    $paths[] = $path; $copy->media()->create(['path' => $path, 'mime' => $asset->mime, 'size' => $asset->size]);
                }
                return $copy;
            });
        } catch (\Throwable $error) { foreach ($paths as $path) app(ContentMediaCleanup::class)->enqueueOrphan($path); throw $error; }
        return response()->json($this->result($copy), 201);
    }
    public function archive(Request $request, string $church, string $content, string $action)
    {
        abort_unless(in_array($action, ['archive', 'restore'], true), 404);
        return DB::transaction(function () use ($request, $church, $content, $action) {
            $workspace = $this->workspace($request, $church);
            $post = ContentPost::where('church_id', $workspace->id)->whereKey($content)->lockForUpdate()->firstOrFail();
            abort_unless(app(ContentPostPolicy::class)->manage($workspace->pivot->role), 403);
            if ($action === 'archive' && $post->status !== 'draft' || $action === 'restore' && $post->status !== 'archived') return response()->json(['message' => 'Invalid status transition.'], 422);
            $post->status = $action === 'archive' ? 'archived' : 'draft'; $post->version++; $post->save(); return $this->result($post);
        });
    }
    public function delete(Request $request, string $church, string $content)
    {
        return DB::transaction(function () use ($request, $church, $content) {
            $workspace = $this->workspace($request, $church);
            $post = ContentPost::where('church_id', $workspace->id)->whereKey($content)->lockForUpdate()->firstOrFail();
            abort_unless(app(ContentPostPolicy::class)->manage($workspace->pivot->role), 403);
            $post->version++; $post->save(); $post->delete(); return response()->noContent();
        });
    }
    public function restoreTrash(Request $request, string $church, string $content)
    {
        return DB::transaction(function () use ($request, $church, $content) {
            $workspace = $this->workspace($request, $church);
            abort_unless(app(ContentPostPolicy::class)->manage($workspace->pivot->role), 403);
            $post = ContentPost::onlyTrashed()->where('church_id', $workspace->id)->whereKey($content)->lockForUpdate()->firstOrFail();
            if ($post->deleted_at->lte(now()->subDays(30))) return response()->json(['message' => 'The recovery period has expired.'], 410);
            $post->version++; $post->restore(); return response()->json($this->result($post));
        });
    }
    public function media(Request $request, string $church, string $content, string $media)
    {
        $post = $this->post($this->workspace($request, $church), $content); $asset = $post->media()->findOrFail($media);
        abort_unless(Storage::disk('local')->exists($asset->path), 404);
        return Storage::disk('local')->response($asset->path, null, ['Content-Type' => $asset->mime, 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
