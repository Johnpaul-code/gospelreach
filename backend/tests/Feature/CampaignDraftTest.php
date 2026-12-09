<?php
namespace Tests\Feature;

use App\Models\Church;
use App\Models\ContentPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CampaignDraftTest extends TestCase
{
    use RefreshDatabase;
    private function token(User $user): string { app('auth')->forgetGuards(); return $user->createToken('test')->plainTextToken; }
    private function content(Church $church, User $author): ContentPost {
        $post = new ContentPost(); $post->church_id = $church->id; $post->author_id = $author->id; $post->category_id = 1; $post->title = 'Fixture post'; $post->caption = 'Fixture caption'; $post->status = 'draft'; $post->format = 'Text'; $post->save(); return $post;
    }
    public function test_roles_isolation_validation_persistence_and_stale_edits(): void
    {
        $church = Church::create(['name' => 'Fixture church', 'country' => 'Nigeria']);
        $other = Church::create(['name' => 'Other church', 'country' => 'Ghana']);
        foreach (['owner', 'admin', 'member', 'member2'] as $role) { $users[$role] = User::factory()->create(); $church->users()->attach($users[$role]->id, ['role' => $role === 'member2' ? 'member' : $role]); }
        $outsider = User::factory()->create(); $other->users()->attach($outsider->id, ['role' => 'owner']);
        $post = $this->content($church, $users['owner']); $foreign = $this->content($other, $outsider);
        $base = '/api/churches/'.$church->id.'/campaigns'; $payload = ['name' => 'Draft campaign', 'description' => 'Planning', 'content_post_id' => $post->id];
        foreach (['owner', 'admin', 'member'] as $role) {
            $token = $this->token($users[$role]);
            $ids[$role] = $this->withToken($token)->postJson($base, $payload)->assertCreated()->assertJsonPath('status', 'draft')->assertJsonPath('version', 1)->assertJsonPath('content.title', 'Fixture post')->json('id');
        }
        $member = $this->token($users['member']);
        $this->withToken($member)->getJson($base)->assertOk()->assertJsonPath('total', 3);
        $this->withToken($member)->getJson($base.'/'.$ids['owner'])->assertOk()->assertJsonPath('content.category.name', 'Sermon');
        $this->withToken($member)->putJson($base.'/'.$ids['owner'], $payload + ['version' => 1])->assertForbidden();
        $this->withToken($member)->putJson($base.'/'.$ids['member'], array_merge($payload, ['version' => 1, 'name' => 'Edited']))->assertOk()->assertJsonPath('version', 2);
        $this->withToken($member)->putJson($base.'/'.$ids['member'], $payload + ['version' => 1])->assertStatus(409);
        $this->withToken($this->token($users['member2']))->putJson($base.'/'.$ids['member'], $payload + ['version' => 2])->assertForbidden();
        $this->withToken($this->token($users['admin']))->putJson($base.'/'.$ids['member'], $payload + ['version' => 2])->assertOk()->assertJsonPath('version', 3);
        $this->withToken($this->token($users['owner']))->putJson($base.'/'.$ids['member'], $payload + ['version' => 3])->assertOk()->assertJsonPath('version', 4);
        $token = $this->token($outsider);
        $this->withToken($token)->getJson($base)->assertNotFound();
        $this->withToken($token)->getJson($base.'/'.$ids['member'])->assertNotFound();
        $this->withToken($token)->putJson($base.'/'.$ids['member'], $payload + ['version' => 4])->assertNotFound();
        $this->withToken($token)->getJson('/api/churches/'.$other->id.'/campaigns/'.$ids['member'])->assertNotFound();
        $owner = $this->token($users['owner']);
        foreach ([$foreign->id, 999999] as $bad) $this->withToken($owner)->postJson($base, array_merge($payload, ['content_post_id' => $bad]))->assertUnprocessable();
        $this->withToken($owner)->postJson($base, $payload + ['status' => 'active'])->assertUnprocessable();
        $this->withToken($owner)->postJson($base, array_merge($payload, ['name' => '']))->assertUnprocessable();
        $this->assertDatabaseHas('campaigns', ['id' => $ids['member'], 'version' => 4, 'status' => 'draft']);
        $unverified = User::factory()->unverified()->create(); $church->users()->attach($unverified->id, ['role' => 'member']);
        $this->withToken($this->token($unverified))->getJson($base)->assertForbidden();
        app('auth')->forgetGuards(); $this->withoutHeaders(['Authorization'])->getJson($base)->assertUnauthorized();
    }
    public function test_content_archiving_trash_and_permanent_cleanup_do_not_break_campaigns(): void
    {
        $church = Church::create(['name' => 'Fixture', 'country' => 'Nigeria']); $user = User::factory()->create(); $church->users()->attach($user->id, ['role' => 'owner']);
        $post = $this->content($church, $user); $token = $this->token($user); $base = '/api/churches/'.$church->id; $payload = ['name' => 'Draft', 'content_post_id' => $post->id];
        $id = $this->withToken($token)->postJson($base.'/campaigns', $payload)->assertCreated()->json('id');
        $this->withToken($token)->postJson($base.'/content/'.$post->id.'/archive')->assertOk();
        $this->withToken($token)->postJson($base.'/campaigns', $payload)->assertUnprocessable();
        $this->withToken($token)->getJson($base.'/campaigns/'.$id)->assertJsonPath('content.status', 'archived');
        $this->withToken($token)->postJson($base.'/content/'.$post->id.'/restore')->assertOk();
        $this->withToken($token)->deleteJson($base.'/content/'.$post->id)->assertNoContent();
        $this->withToken($token)->getJson($base.'/campaigns/'.$id)->assertJsonPath('content', null);
        $this->withToken($token)->postJson($base.'/campaigns', $payload)->assertUnprocessable();
        DB::table('content_posts')->where('id', $post->id)->update(['deleted_at' => now()->subDays(31)]);
        $this->artisan('content:cleanup')->assertExitCode(0);
        $this->assertDatabaseMissing('content_posts', ['id' => $post->id]);
        $this->withToken($token)->getJson($base.'/campaigns/'.$id)->assertOk()->assertJsonPath('content_post_id', null);
    }
}
