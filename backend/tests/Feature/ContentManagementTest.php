<?php
namespace Tests\Feature;

use App\Models\Church;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContentManagementTest extends TestCase
{
    use RefreshDatabase;
    private function setupChurch(): array
    {
        $owner = User::factory()->create(); $admin = User::factory()->create(); $member = User::factory()->create(); $outsider = User::factory()->create();
        $church = Church::create(['name' => 'Test Church', 'country' => 'Nigeria']);
        foreach ([[$owner, 'owner'], [$admin, 'admin'], [$member, 'member']] as [$user, $role]) $church->users()->attach($user->id, ['role' => $role]);
        return [$church, $owner, $admin, $member, $outsider];
    }
    private function token(User $user): string { app('auth')->forgetGuards(); return $user->createToken('test')->plainTextToken; }
    private function data(array $extra = []): array { return array_merge(['title' => 'Test post', 'caption' => 'Caption', 'category_id' => 1, 'tags' => ['faith', 'hope']], $extra); }
    public function test_categories_crud_statuses_and_pagination(): void
    {
        [$church, $owner] = $this->setupChurch(); $base = '/api/churches/'.$church->id.'/content'; $token = $this->token($owner);
        $this->withToken($token)->getJson('/api/churches/'.$church->id.'/content-categories')->assertOk()->assertJsonCount(8)->assertJsonPath('0.name', 'Sermon')->assertJsonPath('7.name', 'General Ministry Content');
        for ($category = 1; $category <= 8; $category++) $this->withToken($token)->postJson($base, $this->data(['category_id' => $category]))->assertCreated()->assertJsonPath('format', 'Text')->assertJsonPath('status', 'draft');
        for ($i = 0; $i < 3; $i++) $this->withToken($token)->postJson($base, $this->data())->assertCreated();
        $this->withToken($token)->getJson($base.'?status=all')->assertOk()->assertJsonPath('total', 11)->assertJsonCount(10, 'data');
        $id = $this->withToken($token)->postJson($base, $this->data())->json('id');
        $this->withToken($token)->postJson($base.'/'.$id, $this->data(['title' => 'Edited']))->assertOk()->assertJsonPath('title', 'Edited');
        $this->withToken($token)->getJson($base.'/'.$id)->assertJsonPath('title', 'Edited')->assertJsonCount(2, 'tags');
        $copy = $this->withToken($token)->postJson($base.'/'.$id.'/duplicate')->assertCreated()->assertJsonPath('status', 'draft')->json('id');
        $this->assertNotEquals($id, $copy);
        $this->withToken($token)->postJson($base.'/'.$id.'/archive')->assertOk()->assertJsonPath('status', 'archived');
        $this->withToken($token)->getJson($base.'?status=archived')->assertJsonPath('total', 1);
        $this->withToken($token)->getJson($base.'?status=published')->assertJsonPath('total', 0);
        $this->withToken($token)->getJson($base.'?status=scheduled')->assertJsonPath('total', 0);
        $this->withToken($token)->postJson($base.'/'.$id.'/restore')->assertOk()->assertJsonPath('status', 'draft');
        $this->withToken($token)->deleteJson($base.'/'.$id)->assertNoContent();
        $this->assertSoftDeleted('content_posts', ['id' => $id]);
        $this->withToken($token)->getJson($base.'/'.$id)->assertNotFound();
        $this->withToken($token)->postJson($base, $this->data(['title' => '', 'category_id' => 999]))->assertUnprocessable();
    }
    public function test_roles_tenant_and_unverified_are_enforced(): void
    {
        [$church, $owner, $admin, $member, $outsider] = $this->setupChurch(); $base = '/api/churches/'.$church->id.'/content';
        $ownerToken = $this->token($owner); $own = $this->withToken($ownerToken)->postJson($base, $this->data())->json('id');
        $memberToken = $this->token($member); $mine = $this->withToken($memberToken)->postJson($base, $this->data())->assertCreated()->json('id');
        $this->withToken($memberToken)->getJson($base.'/'.$own)->assertOk();
        $this->withToken($memberToken)->postJson($base.'/'.$own, $this->data())->assertForbidden();
        $this->withToken($memberToken)->postJson($base.'/'.$own.'/duplicate')->assertForbidden();
        $this->withToken($memberToken)->postJson($base.'/'.$mine, $this->data(['title' => 'Member edit']))->assertOk();
        $this->withToken($memberToken)->postJson($base.'/'.$mine.'/duplicate')->assertCreated();
        $this->withToken($memberToken)->postJson($base.'/'.$mine.'/archive')->assertForbidden();
        $this->withToken($memberToken)->deleteJson($base.'/'.$mine)->assertForbidden();
        $adminToken = $this->token($admin); $this->withToken($adminToken)->postJson($base.'/'.$mine, $this->data())->assertOk();
        $this->withToken($adminToken)->postJson($base.'/'.$mine.'/archive')->assertOk();
        $this->withToken($adminToken)->postJson($base.'/'.$mine.'/restore')->assertOk();
        $this->withToken($adminToken)->deleteJson($base.'/'.$mine)->assertNoContent();
        $this->withToken($this->token($outsider))->getJson($base.'/'.$own)->assertNotFound();
        $this->withToken($this->token($outsider))->postJson($base.'/'.$own, $this->data())->assertNotFound();
        $unverified = User::factory()->unverified()->create(); $church->users()->attach($unverified->id, ['role' => 'owner']);
        $this->withToken($this->token($unverified))->getJson($base)->assertForbidden();
        app('auth')->forgetGuards(); $this->withoutHeaders(['Authorization'])->getJson($base)->assertUnauthorized();
    }
    public function test_private_media_validation_duplicate_and_isolation(): void
    {
        Storage::fake('local'); [$church, $owner, $admin, $member, $outsider] = $this->setupChurch(); $base = '/api/churches/'.$church->id.'/content'; $token = $this->token($owner);
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lWQAAAAASUVORK5CYII=');
        $upload = fn () => UploadedFile::fake()->createWithContent('image.png', $png);
        $created = $this->withToken($token)->postJson($base, $this->data(['files' => [$upload()]]))->assertCreated()->assertJsonPath('format', 'Image');
        $id = $created->json('id'); $media = $created->json('media.0.id');
        $this->withToken($token)->get($base.'/'.$id.'/media/'.$media)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->withToken($this->token($outsider))->get($base.'/'.$id.'/media/'.$media)->assertNotFound();
        app('auth')->forgetGuards();
        $this->withToken($token)->postJson($base.'/'.$id.'/duplicate')->assertCreated()->assertJsonCount(1, 'media');
        $this->withToken($token)->postJson($base, $this->data(['files' => [UploadedFile::fake()->create('bad.txt', 1, 'text/plain')]]))->assertUnprocessable();
        $this->withToken($token)->postJson($base, $this->data(['files' => [$upload()->size(10241)]]))->assertUnprocessable();
        $mp4 = fn () => new UploadedFile(base_path('tests/Fixtures/one-frame.mp4'), 'video.mp4', 'video/mp4', null, true);
        $this->withToken($token)->postJson($base, $this->data(['files' => [$mp4()]]))->assertCreated()->assertJsonPath('format', 'Video');
        $this->withToken($token)->postJson($base, $this->data(['files' => [UploadedFile::fake()->create('large.mp4', 102401, 'video/mp4')]]))->assertUnprocessable();
        $this->withToken($token)->postJson($base, $this->data(['files' => [$upload(), $mp4()]]))->assertUnprocessable();
        $this->withToken($token)->postJson($base, $this->data(['files' => array_map(fn () => $upload(), range(1, 11))]))->assertUnprocessable();
        $this->withToken($token)->postJson($base.'/'.$id, $this->data(['remove_media' => [99999]]))->assertUnprocessable();
    }
}
