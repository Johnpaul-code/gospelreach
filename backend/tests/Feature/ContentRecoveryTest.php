<?php
namespace Tests\Feature;

use App\Models\Church;
use App\Models\ContentPost;
use App\Models\MediaAsset;
use App\Models\User;
use App\Services\ContentMediaCleanup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContentRecoveryTest extends TestCase
{
    use RefreshDatabase;
    private function setupWorkspace(): array
    {
        $owner = User::factory()->create(); $admin = User::factory()->create(); $member = User::factory()->create();
        $church = Church::create(['name' => 'Recovery', 'country' => 'Nigeria']);
        foreach ([[$owner, 'owner'], [$admin, 'admin'], [$member, 'member']] as [$user, $role]) $church->users()->attach($user->id, ['role' => $role]);
        return [$church, $owner, $admin, $member];
    }
    private function token(User $user): string { app('auth')->forgetGuards(); return $user->createToken('test')->plainTextToken; }
    private function payload(array $other = []): array { return array_merge(['title' => 'Post', 'category_id' => 1], $other); }
    private function image(): UploadedFile { return UploadedFile::fake()->createWithContent('image.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lWQAAAAASUVORK5CYII=')); }
    private function video(): UploadedFile { return new UploadedFile(base_path('tests/Fixtures/one-frame.mp4'), 'video.mp4', 'video/mp4', null, true); }

    public function test_trash_restore_expiry_purge_and_idempotence(): void
    {
        Storage::fake('local'); [$church, $owner, $admin, $member] = $this->setupWorkspace();
        $url = '/api/churches/'.$church->id.'/content'; $ownerToken = $this->token($owner);
        $item = $this->withToken($ownerToken)->postJson($url, $this->payload(['files' => [$this->image()]]))->assertCreated()->json();
        $path = MediaAsset::findOrFail($item['media'][0]['id'])->path;
        $this->withToken($ownerToken)->deleteJson($url.'/'.$item['id'])->assertNoContent();
        $this->withToken($ownerToken)->get($url.'/'.$item['id'].'/media/'.$item['media'][0]['id'])->assertNotFound();
        Storage::disk('local')->assertExists($path);
        $memberToken = $this->token($member);
        $this->withToken($memberToken)->getJson($url.'?status=trash')->assertForbidden();
        $this->withToken($memberToken)->postJson($url.'/'.$item['id'].'/trash-restore')->assertForbidden();
        $adminToken = $this->token($admin);
        $this->withToken($adminToken)->getJson($url.'?status=trash')->assertOk()->assertJsonPath('total', 1);
        $this->withToken($adminToken)->postJson($url.'/'.$item['id'].'/trash-restore')->assertOk();
        $this->withToken($adminToken)->get($url.'/'.$item['id'].'/media/'.$item['media'][0]['id'])->assertOk();
        $this->withToken($adminToken)->deleteJson($url.'/'.$item['id'])->assertNoContent();
        $this->travel(29)->days(); $this->artisan('content:cleanup')->assertExitCode(0); Storage::disk('local')->assertExists($path);
        $this->travel(1)->days();
        $this->withToken($adminToken)->postJson($url.'/'.$item['id'].'/trash-restore')->assertStatus(410);
        $this->artisan('content:cleanup')->assertExitCode(0); $this->artisan('content:cleanup')->assertExitCode(0);
        $this->assertDatabaseMissing('content_posts', ['id' => $item['id']]);
        $this->assertDatabaseMissing('media_assets', ['id' => $item['media'][0]['id']]); Storage::disk('local')->assertMissing($path);
    }

    public function test_remove_first_replace_and_duplicate_independent_files(): void
    {
        Storage::fake('local'); [$church, $owner] = $this->setupWorkspace(); $url = '/api/churches/'.$church->id.'/content'; $token = $this->token($owner);
        $post = $this->withToken($token)->postJson($url, $this->payload(['files' => [$this->image(), $this->image()]]))->assertCreated()->json();
        $first = $post['media'][0]['id']; $second = $post['media'][1]['id']; $firstPath = MediaAsset::findOrFail($first)->path;
        $copy = $this->withToken($token)->postJson($url.'/'.$post['id'].'/duplicate')->assertCreated()->json();
        $copyPath = MediaAsset::findOrFail($copy['media'][0]['id'])->path;
        $this->assertNotEquals($firstPath, $copyPath); Storage::disk('local')->assertExists($copyPath);
        $this->withToken($token)->postJson($url.'/'.$post['id'], $this->payload(['version' => 1, 'remove_media' => [$first]]))->assertOk()->assertJsonPath('format', 'Image')->assertJsonCount(1, 'media');
        Storage::disk('local')->assertMissing($firstPath); Storage::disk('local')->assertExists($copyPath);
        $this->withToken($token)->postJson($url.'/'.$post['id'], $this->payload(['version' => 2, 'files' => [$this->video()]]))->assertUnprocessable();
        $this->withToken($token)->postJson($url.'/'.$post['id'], $this->payload(['version' => 2, 'remove_media' => [$second], 'files' => [$this->video()]]))->assertOk()->assertJsonPath('format', 'Video');
        $videoId = ContentPost::findOrFail($post['id'])->media()->firstOrFail()->id;
        $this->withToken($token)->postJson($url.'/'.$post['id'], $this->payload(['version' => 3, 'remove_media' => [$videoId], 'files' => [$this->image()]]))->assertOk()->assertJsonPath('format', 'Image');
        $imageId = ContentPost::findOrFail($post['id'])->media()->firstOrFail()->id;
        $this->withToken($token)->postJson($url.'/'.$post['id'], $this->payload(['version' => 4, 'remove_media' => [$imageId]]))->assertOk()->assertJsonPath('format', 'Text');
    }

    public function test_cross_church_media_and_deleted_restore_are_denied(): void
    {
        Storage::fake('local'); [$church, $owner] = $this->setupWorkspace(); [$other, $otherOwner] = $this->setupWorkspace();
        $a = '/api/churches/'.$church->id.'/content'; $b = '/api/churches/'.$other->id.'/content';
        $ownerToken = $this->token($owner); $post = $this->withToken($ownerToken)->postJson($a, $this->payload(['files' => [$this->image()]]))->assertCreated()->json();
        $this->withToken($ownerToken)->getJson($b.'/'.$post['id'])->assertNotFound();
        $this->withToken($ownerToken)->deleteJson($a.'/'.$post['id'])->assertNoContent();
        $otherToken = $this->token($otherOwner);
        $this->withToken($otherToken)->postJson($a.'/'.$post['id'].'/trash-restore')->assertNotFound();
        $this->withToken($otherToken)->postJson($b.'/'.$post['id'].'/trash-restore')->assertNotFound();
        $this->withToken($otherToken)->get($b.'/'.$post['id'].'/media/'.$post['media'][0]['id'])->assertNotFound();
    }

    public function test_purge_never_removes_a_file_referenced_by_another_church(): void
    {
        Storage::fake('local'); [$a, $owner] = $this->setupWorkspace(); [$b, $otherOwner] = $this->setupWorkspace();
        $urlA = '/api/churches/'.$a->id.'/content'; $urlB = '/api/churches/'.$b->id.'/content';
        $aToken = $this->token($owner); $postA = $this->withToken($aToken)->postJson($urlA, $this->payload(['files' => [$this->image()]]))->assertCreated()->json();
        $bToken = $this->token($otherOwner); $postB = $this->withToken($bToken)->postJson($urlB, $this->payload())->assertCreated()->json();
        $original = MediaAsset::findOrFail($postA['media'][0]['id']);
        $shared = MediaAsset::create(['content_post_id' => $postB['id'], 'path' => $original->path, 'mime' => $original->mime, 'size' => $original->size]);
        app('auth')->forgetGuards(); $this->withToken($aToken)->deleteJson($urlA.'/'.$postA['id'])->assertNoContent();
        $this->travel(30)->days(); $this->artisan('content:cleanup')->assertExitCode(0);
        $this->assertDatabaseMissing('content_posts', ['id' => $postA['id']]); $this->assertDatabaseHas('media_assets', ['id' => $shared->id]);
        Storage::disk('local')->assertExists($shared->path);
        app('auth')->forgetGuards(); $this->withToken($bToken)->get($urlB.'/'.$postB['id'].'/media/'.$shared->id)->assertOk();
    }

    public function test_video_structure_rejects_truncated_misleading_and_missing_tools(): void
    {
        Storage::fake('local'); [$church, $owner] = $this->setupWorkspace(); $url = '/api/churches/'.$church->id.'/content'; $token = $this->token($owner);
        $this->withToken($token)->postJson($url, $this->payload(['files' => [$this->video()]]))->assertCreated()->assertJsonPath('format', 'Video');
        $bytes = file_get_contents(base_path('tests/Fixtures/one-frame.mp4'));
        $truncated = UploadedFile::fake()->createWithContent('truncated.mp4', substr($bytes, 0, 32));
        try {
            app(\App\Services\VideoInspector::class)->validate($truncated);
            $this->fail('Structural inspection accepted a truncated MP4.');
        } catch (\Illuminate\Validation\ValidationException $error) {
            $this->assertArrayHasKey('files', $error->errors());
        }
        $this->withToken($token)->postJson($url, $this->payload(['files' => [$truncated]]))->assertUnprocessable();
        $this->withToken($token)->postJson($url, $this->payload(['files' => [UploadedFile::fake()->createWithContent('misleading.mp4', 'not a video')]]))->assertUnprocessable();
        config(['content.ffprobe' => '/no-such-gospelreach-ffprobe']);
        $this->withToken($token)->postJson($url, $this->payload(['files' => [$this->video()]]))->assertStatus(503);
    }

    public function test_failed_expired_purge_keeps_record_and_retries(): void
    {
        Storage::fake('local'); [$church, $owner] = $this->setupWorkspace(); $url = '/api/churches/'.$church->id.'/content'; $token = $this->token($owner);
        $post = $this->withToken($token)->postJson($url, $this->payload(['files' => [$this->image()]]))->assertCreated()->json();
        $asset = MediaAsset::findOrFail($post['media'][0]['id']); $disk = Storage::disk('local'); $manager = app('filesystem');
        $this->withToken($token)->deleteJson($url.'/'.$post['id'])->assertNoContent(); $this->travel(30)->days();
        $mock = \Mockery::mock(\Illuminate\Filesystem\FilesystemAdapter::class); $mock->shouldReceive('delete')->once()->andReturn(false);
        Storage::shouldReceive('disk')->with('local')->once()->andReturn($mock); \Illuminate\Support\Facades\Log::shouldReceive('error')->once();
        $this->artisan('content:cleanup')->assertExitCode(1);
        $this->assertSoftDeleted('content_posts', ['id' => $post['id']]); $this->assertDatabaseHas('media_assets', ['id' => $asset->id]);
        Storage::swap($manager); Storage::set('local', $disk);
        $this->artisan('content:cleanup')->assertExitCode(0); $this->artisan('content:cleanup')->assertExitCode(0);
        $this->assertDatabaseMissing('content_posts', ['id' => $post['id']]); $disk->assertMissing($asset->path);
    }

    public function test_failed_deletion_is_logged_retained_and_retried(): void
    {
        Storage::fake('local'); [$church, $owner] = $this->setupWorkspace(); $url = '/api/churches/'.$church->id.'/content'; $token = $this->token($owner);
        $post = $this->withToken($token)->postJson($url, $this->payload(['files' => [$this->image()]]))->assertCreated()->json();
        $asset = MediaAsset::findOrFail($post['media'][0]['id']); $disk = Storage::disk('local'); $manager = app('filesystem');
        $mock = \Mockery::mock(\Illuminate\Filesystem\FilesystemAdapter::class); $mock->shouldReceive('delete')->once()->andReturn(false);
        Storage::shouldReceive('disk')->with('local')->once()->andReturn($mock);
        \Illuminate\Support\Facades\Log::shouldReceive('error')->once();
        $this->withToken($token)->postJson($url.'/'.$post['id'], $this->payload(['version' => 1, 'remove_media' => [$asset->id]]))->assertOk()->assertJsonPath('media_cleanup_pending', true)->assertJsonCount(0, 'media');
        $this->assertDatabaseHas('media_assets', ['id' => $asset->id, 'pending_delete' => true]);
        Storage::swap($manager); Storage::set('local', $disk);
        $this->assertTrue(app(ContentMediaCleanup::class)->run());
        $this->assertDatabaseMissing('media_assets', ['id' => $asset->id]); $disk->assertMissing($asset->path);
    }
}
