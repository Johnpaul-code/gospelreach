<?php

// Runs against disposable MySQL in CI. Separate PHP processes execute real API
// requests while an independent transaction controls the row-lock barrier.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';

if (($argv[1] ?? '') === 'worker') {
    $spec = json_decode(file_get_contents($argv[2]), true, 512, JSON_THROW_ON_ERROR);
    if ($spec['kind'] === 'held-edit') {
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        \Illuminate\Support\Facades\DB::transaction(function () use ($spec) {
            $post = \App\Models\ContentPost::whereKey($spec['id'])->lockForUpdate()->firstOrFail();
            $post->title = 'Committed title'; $post->caption = 'Committed caption'; $post->category_id = 2; $post->version++; $post->save();
            $tag = \App\Models\ContentTag::firstOrCreate(['church_id' => $post->church_id, 'name' => 'new-tag']);
            $post->tags()->sync([$tag->id]);
            $asset = $post->media()->firstOrFail(); $asset->pending_delete = true; $asset->save();
            $post->media()->create(['path' => $spec['newPath'], 'mime' => 'image/png', 'size' => $spec['size']]);
            file_put_contents($spec['ready'], 'ready');
            $deadline = microtime(true) + 30;
            while (! file_exists($spec['release'])) { if (microtime(true) > $deadline) throw new RuntimeException('Release barrier timed out'); usleep(50000); }
        });
        echo json_encode(['status' => 0]); exit(0);
    }
    if ($spec['kind'] === 'cleanup') {
        $kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
        $status = $kernel->call('content:cleanup');
        echo json_encode(['status' => $status]);
        exit(0);
    }
    $files = [];
    if (! empty($spec['image'])) $files['files'] = [new \Illuminate\Http\UploadedFile($spec['image'], 'image.png', 'image/png', null, true)];
    if (! empty($spec['video'])) $files['files'] = [new \Illuminate\Http\UploadedFile($spec['video'], 'video.mp4', 'video/mp4', null, true)];
    $request = \Illuminate\Http\Request::create($spec['url'], $spec['method'] ?? 'POST', $spec['data'], [], $files, [
        'HTTP_AUTHORIZATION' => 'Bearer '.$spec['token'], 'HTTP_ACCEPT' => 'application/json',
    ]);
    $kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
    $response = $kernel->handle($request);
    echo json_encode(['status' => $response->getStatusCode(), 'body' => $response->getContent()]);
    $kernel->terminate($request, $response);
    exit(0);
}

$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\Church;
use App\Models\ContentPost;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

function check(bool $ok, string $message): void { if (! $ok) throw new RuntimeException($message); }
check(DB::connection()->getDriverName() === 'mysql', 'Concurrency test requires disposable MySQL.');
$dir = sys_get_temp_dir().'/gospelreach-concurrency-'.bin2hex(random_bytes(6));
mkdir($dir, 0700, true);
$png = $dir.'/image.png';
file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lWQAAAAASUVORK5CYII='));
$user = User::factory()->create();
$church = Church::create(['name' => 'Concurrency Test', 'country' => 'Nigeria']);
$church->users()->attach($user->id, ['role' => 'owner']);
$token = $user->createToken('concurrency-test')->plainTextToken;

function postWithMedia(int $count): ContentPost {
    global $user, $church, $png;
    $post = new ContentPost(); $post->church_id = $church->id; $post->author_id = $user->id;
    $post->category_id = 1; $post->title = 'Original'; $post->format = $count ? 'Image' : 'Text'; $post->status = 'draft'; $post->save();
    for ($i = 0; $i < $count; $i++) {
        $path = 'content-media/'.bin2hex(random_bytes(20)).'.png'; Storage::disk('local')->put($path, file_get_contents($png));
        $post->media()->create(['path' => $path, 'mime' => 'image/png', 'size' => filesize($png)]);
    }
    return $post;
}
function spawn(array $spec): Process {
    global $dir;
    $path = $dir.'/'.bin2hex(random_bytes(8)).'.json'; file_put_contents($path, json_encode($spec)); chmod($path, 0600);
    $process = new Process([PHP_BINARY, __FILE__, 'worker', $path], base_path()); $process->setTimeout(40); $process->start(); return $process;
}
function editSpec(ContentPost $post, array $data, bool $image = false): array {
    global $token, $church, $png;
    return ['kind' => 'edit', 'url' => '/api/churches/'.$church->id.'/content/'.$post->id, 'token' => $token,
        'data' => array_merge(['title' => 'Edited', 'category_id' => 1, 'version' => (int) ($post->version ?? 1)], $data), 'image' => $image ? $png : null];
}
function waitForLocks(int $count, array $workers): void {
    $deadline = microtime(true) + 20;
    do {
        foreach ($workers as $worker) if (! $worker->isRunning()) throw new RuntimeException('Worker exited before row lock: '.$worker->getOutput().' '.$worker->getErrorOutput());
        $waiting = (int) DB::selectOne("SELECT COUNT(*) AS n FROM information_schema.innodb_trx WHERE trx_state = 'LOCK WAIT'")->n;
        if ($waiting >= $count) return;
        usleep(50000);
    } while (microtime(true) < $deadline);
    throw new RuntimeException('Workers did not reach the MySQL row-lock barrier.');
}
function results(array $workers): array {
    $results = [];
    foreach ($workers as $worker) {
        $worker->wait(); check($worker->isSuccessful(), 'Worker failed: '.$worker->getErrorOutput());
        $out = json_decode($worker->getOutput(), true);
        check(is_array($out) && isset($out['status']), 'Invalid worker response: '.$worker->getOutput().' '.$worker->getErrorOutput());
        $results[] = $out['status'];
    }
    sort($results); return $results;
}
try {
    // An independent writer commits a new complete state while the duplicate API waits.
    $post = postWithMedia(1); $old = $post->media()->firstOrFail();
    $oldTag = \App\Models\ContentTag::firstOrCreate(['church_id' => $church->id, 'name' => 'old-tag']);
    $post->tags()->sync([$oldTag->id]);
    $newPath = 'content-media/'.bin2hex(random_bytes(20)).'.png'; Storage::disk('local')->put($newPath, file_get_contents($png).'new-content');
    $ready = $dir.'/edit-ready'; $release = $dir.'/edit-release';
    $writer = spawn(['kind' => 'held-edit', 'id' => $post->id, 'newPath' => $newPath, 'size' => filesize($png) + strlen('new-content'), 'ready' => $ready, 'release' => $release]);
    $deadline = microtime(true) + 20;
    while (! file_exists($ready)) { check($writer->isRunning() && microtime(true) < $deadline, 'Writer did not reach barrier: '.$writer->getErrorOutput()); usleep(50000); }
    $dup = spawn(['kind' => 'duplicate', 'url' => '/api/churches/'.$church->id.'/content/'.$post->id.'/duplicate', 'token' => $token, 'data' => []]);
    waitForLocks(1, [$dup]); file_put_contents($release, 'release');
    check(results([$writer]) === [0] && results([$dup]) === [201], 'Duplicate/edit race failed');
    $body = json_decode(json_decode($dup->getOutput(), true)['body'], true);
    check($body['title'] === 'Committed title' && $body['caption'] === 'Committed caption' && $body['category_id'] === 2, 'Duplicate copied stale fields');
    check(count($body['tags']) === 1 && $body['tags'][0]['name'] === 'new-tag', 'Duplicate copied stale tags');
    check(count($body['media']) === 1 && $body['media'][0]['id'] !== $old->id, 'Duplicate media is inconsistent');
    $duplicateAsset = \App\Models\MediaAsset::findOrFail($body['media'][0]['id']);
    check(Storage::disk('local')->exists($duplicateAsset->path) && Storage::disk('local')->get($duplicateAsset->path) === Storage::disk('local')->get($newPath), 'Duplicate media bytes are inconsistent');

    // Two forms with the same version cannot both save, even on different fields.
    $post = postWithMedia(0);
    DB::beginTransaction(); ContentPost::whereKey($post->id)->lockForUpdate()->firstOrFail();
    $workers = [spawn(editSpec($post, ['title' => 'First', 'caption' => 'First caption'])), spawn(editSpec($post, ['title' => 'Second', 'caption' => 'Second caption']))];
    waitForLocks(2, $workers); DB::commit();
    check(results($workers) === [200, 409], 'Competing edits must detect a stale version.');
    $post = $post->fresh();
    check((int) $post->version === 2 && in_array([$post->title, $post->caption], [['First', 'First caption'], ['Second', 'Second caption']], true), 'Competing edits left an inconsistent state.');

    // Concurrent, independent API saves for the same church remain idempotent.
    $community = DB::table('communities')->insertGetId(['category_id' => 1, 'name' => 'Concurrency fixture', 'platform' => 'Web', 'public_url' => 'https://example.test/concurrency', 'listing_status' => 'available', 'verification_status' => 'unverified', 'created_at' => now(), 'updated_at' => now()]);
    DB::beginTransaction(); DB::table('communities')->where('id', $community)->lockForUpdate()->first();
    $save = ['kind' => 'save', 'url' => '/api/churches/'.$church->id.'/saved-communities/'.$community, 'method' => 'PUT', 'token' => $token, 'data' => []];
    $workers = [spawn($save), spawn($save)]; waitForLocks(2, $workers); DB::commit();
    check(results($workers) === [204, 204], 'Concurrent saves must be idempotent.');
    check(DB::table('church_saved_communities')->where('church_id', $church->id)->where('community_id', $community)->count() === 1, 'Concurrent saves created duplicates.');

    // Hold the lock while a request begins; Trash wins before the request acquires it.
    $post = postWithMedia(1); $asset = $post->media()->firstOrFail();
    DB::beginTransaction(); $locked = ContentPost::whereKey($post->id)->lockForUpdate()->firstOrFail();
    $workers = [spawn(editSpec($post, []))]; waitForLocks(1, $workers); $locked->delete(); DB::commit();
    check(results($workers) === [404], 'Edit begun before Trash must be rejected.');
    check(ContentPost::withTrashed()->findOrFail($post->id)->title === 'Original', 'Trashed post was edited.');
    check(Storage::disk('local')->exists($asset->path), 'Trashed post lost its attachment.');

    $post = postWithMedia(1); $asset = $post->media()->firstOrFail();
    DB::beginTransaction(); $locked = ContentPost::whereKey($post->id)->lockForUpdate()->firstOrFail();
    $workers = [spawn(editSpec($post, ['remove_media' => [$asset->id]]))]; waitForLocks(1, $workers); $locked->delete(); DB::commit();
    check(results($workers) === [404], 'Attachment removal begun before Trash must be rejected.');
    check($post->allMedia()->whereKey($asset->id)->exists() && Storage::disk('local')->exists($asset->path), 'Trash did not preserve attachment.');

    // Two real API mutations compete after a third connection releases the row.
    $post = postWithMedia(1); $asset = $post->media()->firstOrFail();
    DB::beginTransaction(); ContentPost::whereKey($post->id)->lockForUpdate()->firstOrFail();
    $delete = editSpec($post, []); $delete['method'] = 'DELETE';
    $workers = [spawn(editSpec($post, [])), spawn($delete)]; waitForLocks(2, $workers); DB::commit();
    $statuses = results($workers);
    check($statuses === [200, 204] || $statuses === [204, 404], 'Edit/Delete race returned unexpected statuses: '.json_encode($statuses));
    $deleted = ContentPost::onlyTrashed()->findOrFail($post->id);
    check($deleted->title === ($statuses === [200, 204] ? 'Edited' : 'Original'), 'Edit and Trash did not serialize.');
    check(Storage::disk('local')->exists($asset->path), 'Edit/Delete race lost recoverable media.');

    $post = postWithMedia(1); $asset = $post->media()->firstOrFail();
    DB::beginTransaction(); ContentPost::whereKey($post->id)->lockForUpdate()->firstOrFail();
    $delete = editSpec($post, []); $delete['method'] = 'DELETE';
    $workers = [spawn(editSpec($post, ['remove_media' => [$asset->id]])), spawn($delete)]; waitForLocks(2, $workers); DB::commit();
    $statuses = results($workers);
    check($statuses === [200, 204] || $statuses === [204, 404], 'Removal/Delete race returned unexpected statuses: '.json_encode($statuses));
    $deleted = ContentPost::onlyTrashed()->findOrFail($post->id);
    if ($statuses === [204, 404]) {
        check($deleted->media()->whereKey($asset->id)->exists() && Storage::disk('local')->exists($asset->path), 'Trash-first race lost recoverable media.');
    } else {
        check(! $deleted->media()->whereKey($asset->id)->exists(), 'Edit-first removal was not committed before Trash.');
    }

    $post = postWithMedia(9);
    DB::beginTransaction(); ContentPost::whereKey($post->id)->lockForUpdate()->firstOrFail();
    $workers = [spawn(editSpec($post, [], true)), spawn(editSpec($post, [], true))]; waitForLocks(2, $workers); DB::commit();
    check(results($workers) === [200, 409], 'Concurrent additions must not exceed ten images.');
    check($post->fresh()->media()->count() === 10 && $post->fresh()->format === 'Image', 'Incorrect final attachment state after additions.');
    check(results([spawn(editSpec($post->fresh(), [], true))]) === [422], 'A current-version edit must still enforce the ten-image limit.');

    $video = base_path('tests/Fixtures/one-frame.mp4');
    $post = postWithMedia(0);
    DB::beginTransaction(); ContentPost::whereKey($post->id)->lockForUpdate()->firstOrFail();
    $videoSpec = editSpec($post, []); $videoSpec['video'] = $video;
    $workers = [spawn(editSpec($post, [], true)), spawn($videoSpec)]; waitForLocks(2, $workers); DB::commit();
    check(results($workers) === [200, 409], 'Concurrent image and video must not create mixed media.');
    $asset = $post->fresh()->media()->firstOrFail();
    check($post->fresh()->media()->count() === 1 && $post->fresh()->format === (str_starts_with($asset->mime, 'image/') ? 'Image' : 'Video'), 'Incorrect format after mixed-media race.');
    $opposite = editSpec($post->fresh(), [], ! str_starts_with($asset->mime, 'image/'));
    if (str_starts_with($asset->mime, 'image/')) $opposite['video'] = $video;
    check(results([spawn($opposite)]) === [422], 'A current-version edit must still reject mixed media.');

    $post = postWithMedia(0);
    DB::beginTransaction(); ContentPost::whereKey($post->id)->lockForUpdate()->firstOrFail();
    $videoSpec = editSpec($post, []); $videoSpec['video'] = $video;
    $workers = [spawn($videoSpec), spawn($videoSpec)]; waitForLocks(2, $workers); DB::commit();
    check(results($workers) === [200, 409], 'Concurrent video additions must not create multiple videos.');
    check($post->fresh()->media()->count() === 1 && $post->fresh()->format === 'Video', 'Incorrect final video state.');
    $extraVideo = editSpec($post->fresh(), []); $extraVideo['video'] = $video;
    check(results([spawn($extraVideo)]) === [422], 'A current-version edit must still reject a second video.');

    $post = postWithMedia(1); $old = $post->media()->firstOrFail();
    DB::beginTransaction(); ContentPost::whereKey($post->id)->lockForUpdate()->firstOrFail();
    $workers = [spawn(editSpec($post, ['remove_media' => [$old->id]], true)), spawn(editSpec($post, ['remove_media' => [$old->id]], true))]; waitForLocks(2, $workers); DB::commit();
    check(results($workers) === [200, 409], 'Concurrent replacement must reject the stale version.');
    check($post->fresh()->media()->count() === 1 && $post->fresh()->format === 'Image', 'Incorrect final attachment state after replacements.');
    check(Storage::disk('local')->exists($post->fresh()->media()->firstOrFail()->path), 'Replacement attachment is missing.');
    check(results([spawn(editSpec($post->fresh(), ['remove_media' => [$old->id]], true))]) === [422], 'A current-version edit must still reject a stale removal ID.');

    $post = postWithMedia(1); $asset = $post->media()->firstOrFail(); $post->delete();
    DB::table('content_posts')->where('id', $post->id)->update(['deleted_at' => now()->subDays(31)]);
    DB::beginTransaction(); ContentPost::onlyTrashed()->whereKey($post->id)->lockForUpdate()->firstOrFail();
    $restore = ['kind' => 'restore', 'url' => '/api/churches/'.$church->id.'/content/'.$post->id.'/trash-restore', 'token' => $token, 'data' => []];
    $workers = [spawn($restore), spawn(['kind' => 'cleanup'])]; waitForLocks(2, $workers); DB::commit();
    $statuses = results($workers);
    check($statuses === [0, 404] || $statuses === [0, 410], 'Expired restore and cleanup returned unexpected statuses: '.json_encode($statuses));
    check(! ContentPost::withTrashed()->whereKey($post->id)->exists() && ! Storage::disk('local')->exists($asset->path), 'Expired cleanup did not finish safely.');
    // Two real requests edit the same campaign version under a MySQL row-lock barrier.
    $post = postWithMedia(0);
    $campaign = new \App\Models\Campaign(); $campaign->church_id = $church->id; $campaign->created_by = $user->id;
    $campaign->content_post_id = $post->id; $campaign->name = 'Original campaign'; $campaign->status = 'draft'; $campaign->version = 1; $campaign->save();
    $spec = ['kind' => 'campaign-edit', 'method' => 'PUT', 'url' => '/api/churches/'.$church->id.'/campaigns/'.$campaign->id, 'token' => $token,
        'data' => ['name' => 'Changed campaign', 'description' => 'Fixture', 'content_post_id' => $post->id, 'version' => 1]];
    DB::beginTransaction(); \App\Models\Campaign::whereKey($campaign->id)->lockForUpdate()->firstOrFail();
    $workers = [spawn($spec), spawn($spec)]; waitForLocks(2, $workers); DB::commit();
    check(results($workers) === [200, 409], 'Concurrent campaign edits must reject the stale version.');
    check((int) $campaign->fresh()->version === 2 && $campaign->fresh()->name === 'Changed campaign', 'Campaign race produced an invalid result.');
    $community = DB::table('communities')->insertGetId(['category_id' => 1, 'name' => 'Destination race', 'platform' => 'Web', 'public_url' => 'https://example.test/dest', 'listing_status' => 'available', 'verification_status' => 'unverified', 'created_at' => now(), 'updated_at' => now()]);
    $base = '/api/churches/'.$church->id.'/campaigns/'.$campaign->id;
    $add = ['kind' => 'destination', 'method' => 'POST', 'url' => $base.'/destinations', 'token' => $token, 'data' => ['community_id' => $community, 'version' => 2]];
    DB::beginTransaction(); \App\Models\Campaign::whereKey($campaign->id)->lockForUpdate()->firstOrFail();
    $workers = [spawn($add), spawn($add)]; waitForLocks(2, $workers); DB::commit();
    check(results($workers) === [201, 409], 'Concurrent destination additions must serialize.');
    check(DB::table('campaign_communities')->where('campaign_id', $campaign->id)->where('community_id', $community)->count() === 1, 'Concurrent additions created duplicate destinations.');
    $destinationId = DB::table('campaign_communities')->where('campaign_id', $campaign->id)->where('community_id', $community)->value('id');
    $captionEdit = ['kind' => 'caption', 'method' => 'PATCH', 'url' => $base.'/destinations/'.$destinationId, 'token' => $token, 'data' => ['caption_mode' => 'manual', 'caption' => 'Manual race text', 'version' => 3]];
    $campaignEdit = ['kind' => 'campaign', 'method' => 'PUT', 'url' => $base, 'token' => $token, 'data' => ['name' => 'Concurrent update', 'content_post_id' => $post->id, 'version' => 3]];
    DB::beginTransaction(); \App\Models\Campaign::whereKey($campaign->id)->lockForUpdate()->firstOrFail();
    $workers = [spawn($captionEdit), spawn($campaignEdit)]; waitForLocks(2, $workers); DB::commit();
    check(results($workers) === [200, 409], 'Concurrent campaign and destination edits must reject stale version.');
    $newCommunity = DB::table('communities')->insertGetId(['category_id' => 1, 'name' => 'Suspension race', 'platform' => 'Web', 'public_url' => 'https://example.test/suspend', 'listing_status' => 'available', 'verification_status' => 'unverified', 'created_at' => now(), 'updated_at' => now()]);
    $add['data'] = ['community_id' => $newCommunity, 'version' => 4];
    DB::beginTransaction(); DB::table('communities')->where('id', $newCommunity)->lockForUpdate()->first();
    $worker = spawn($add); waitForLocks(1, [$worker]);
    DB::table('communities')->where('id', $newCommunity)->update(['listing_status' => 'suspended']); DB::commit();
    check(results([$worker]) === [422], 'Add must observe a concurrently committed suspension.');
    check(! DB::table('campaign_communities')->where('campaign_id', $campaign->id)->where('community_id', $newCommunity)->exists(), 'Suspended community was added.');
    echo "MySQL concurrency scenarios passed: edit/Trash, attachment removal/Trash, simultaneous image/video additions, replacements, expired restore/cleanup.\n";
} finally {
    if (DB::transactionLevel()) DB::rollBack();
    foreach (glob($dir.'/*') as $file) @unlink($file);
    @rmdir($dir);
}
