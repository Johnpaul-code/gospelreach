<?php

namespace App\Services;

use App\Models\ContentPost;
use App\Models\MediaAsset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ContentMediaCleanup
{
    /** Delete only a generated content path, and never a file referenced by another media record. */
    private function removeFile(string $path, ?int $exceptId = null): bool
    {
        if (! preg_match('~^content-media/[A-Za-z0-9._-]+$~D', $path)) {
            Log::error('Content media cleanup rejected an unsafe path.'); return false;
        }
        if (MediaAsset::where('path', $path)->when($exceptId, fn ($query) => $query->where('id', '!=', $exceptId))->exists()) {
            // Another record owns this file; remove only this reference, not its bytes.
            return true;
        }
        try {
            if (! Storage::disk('local')->delete($path)) throw new \RuntimeException('Storage deletion failed.');
            return true;
        } catch (\Throwable $error) {
            Log::error('Content media deletion failed; it will be retried.', ['path' => $path]); return false;
        }
    }

    public function removePending(int $postId): bool
    {
        return DB::transaction(function () use ($postId) {
            $post = ContentPost::withTrashed()->whereKey($postId)->lockForUpdate()->first();
            if (! $post) return true;
            $success = true;
            foreach ($post->allMedia()->where('pending_delete', true)->get() as $asset) {
                if ($this->removeFile($asset->path, $asset->id)) $asset->delete(); else $success = false;
            }
            return $success;
        });
    }

    public function enqueueOrphan(string $path): void
    {
        DB::table('content_media_cleanup')->updateOrInsert(['path' => $path], ['updated_at' => now(), 'created_at' => now()]);
    }

    public function run(): bool
    {
        $success = true;
        foreach (ContentPost::withTrashed()->whereHas('allMedia', fn ($query) => $query->where('pending_delete', true))->pluck('id') as $id) {
            if (! $this->removePending($id)) $success = false;
        }
        foreach (ContentPost::onlyTrashed()->where('deleted_at', '<=', now()->subDays(30))->pluck('id') as $id) {
            $cleaned = DB::transaction(function () use ($id) {
                $post = ContentPost::onlyTrashed()->whereKey($id)->where('deleted_at', '<=', now()->subDays(30))->lockForUpdate()->first();
                if (! $post) return true;
                foreach ($post->allMedia()->get() as $asset) {
                    if (! $this->removeFile($asset->path, $asset->id)) return false;
                    $asset->delete();
                }
                $post->forceDelete(); return true;
            });
            if (! $cleaned) $success = false;
        }
        foreach (DB::table('content_media_cleanup')->get() as $task) {
            if ($this->removeFile($task->path)) DB::table('content_media_cleanup')->where('id', $task->id)->delete(); else $success = false;
        }
        return $success;
    }
}
