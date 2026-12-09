<?php
namespace Tests\Feature;

use App\Models\Church;
use App\Models\ContentPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CampaignDestinationTest extends TestCase
{
    use RefreshDatabase;
    private function token(User $user): string { app('auth')->forgetGuards(); return $user->createToken('test')->plainTextToken; }
    private function createContent(Church $church, User $user, string $caption = 'Original caption'): ContentPost {
        $post = new ContentPost(); $post->church_id = $church->id; $post->author_id = $user->id; $post->category_id = 1; $post->title = 'Fixture content'; $post->caption = $caption; $post->status = 'draft'; $post->format = 'Text'; $post->save(); return $post;
    }
    private function community(string $status = 'available', string $verification = 'unverified'): int {
        return DB::table('communities')->insertGetId(['category_id' => 1, 'name' => 'Fixture community', 'platform' => 'Web', 'public_url' => 'https://example.test/community', 'listing_status' => $status, 'verification_status' => $verification, 'created_at' => now(), 'updated_at' => now()]);
    }
    private function fixture(): array {
        $church = Church::create(['name' => 'Fixture church', 'country' => 'Nigeria']);
        foreach (['owner', 'admin', 'member', 'other'] as $role) { $users[$role] = User::factory()->create(); $church->users()->attach($users[$role]->id, ['role' => $role === 'other' ? 'member' : $role]); }
        $post = $this->createContent($church, $users['owner']); $owner = $this->token($users['owner']);
        $base = '/api/churches/'.$church->id; $campaign = $this->withToken($owner)->postJson($base.'/campaigns', ['name' => 'Fixture campaign', 'content_post_id' => $post->id])->assertCreated()->json('id');
        return [$church, $users, $post, $base, $campaign];
    }
    public function test_permissions_tenant_isolation_duplicate_and_available_states(): void
    {
        [$church, $users, $post, $base, $campaign] = $this->fixture(); $url = $base.'/campaigns/'.$campaign.'/destinations';
        $one = $this->community(); $verified = $this->community('available', 'verified'); $suspended = $this->community('suspended');
        $owner = $this->token($users['owner']);
        $first = $this->withToken($owner)->postJson($url, ['community_id' => $one, 'version' => 1])->assertCreated()->assertJsonPath('campaign_version', 2)->json('id');
        $this->withToken($owner)->postJson($url, ['community_id' => $one, 'version' => 2])->assertStatus(409);
        $this->withToken($owner)->postJson($url, ['community_id' => $verified, 'version' => 1])->assertStatus(409);
        $this->withToken($owner)->postJson($url, ['community_id' => $suspended, 'version' => 2])->assertUnprocessable();
        $this->withToken($owner)->postJson($url, ['community_id' => 9999999, 'version' => 2])->assertUnprocessable();
        $this->withToken($owner)->postJson($url, ['community_id' => $verified, 'version' => 2, 'church_id' => $church->id])->assertUnprocessable();
        $admin = $this->token($users['admin']);
        $second = $this->withToken($admin)->postJson($url, ['community_id' => $verified, 'version' => 2])->assertCreated()->json('id');
        $member = $this->token($users['member']);
        $this->withToken($member)->getJson($url)->assertOk()->assertJsonCount(2, 'destinations')->assertJsonPath('destinations.0.verification_status', 'unverified')->assertJsonPath('destinations.1.verification_status', 'verified');
        $this->withToken($member)->patchJson($url.'/'.$first, ['version' => 3, 'caption_mode' => 'manual', 'caption' => 'No'])->assertForbidden();
        $this->withToken($member)->deleteJson($url.'/'.$first, ['version' => 3])->assertForbidden();
        $this->withToken($member)->postJson($url, ['community_id' => $suspended, 'version' => 3])->assertForbidden();
        $mine = $this->withToken($member)->postJson($base.'/campaigns', ['name' => 'Member draft', 'content_post_id' => $post->id])->assertCreated()->json('id');
        $this->withToken($member)->getJson($base.'/campaigns?editable=1')->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $mine);
        $mineUrl = $base.'/campaigns/'.$mine.'/destinations';
        $memberDest = $this->withToken($member)->postJson($mineUrl, ['community_id' => $one, 'version' => 1])->assertCreated()->json('id');
        $this->withToken($member)->patchJson($mineUrl.'/'.$memberDest, ['version' => 2, 'caption_mode' => 'manual', 'caption' => 'Member text'])->assertOk();
        $this->withToken($this->token($users['other']))->deleteJson($mineUrl.'/'.$memberDest, ['version' => 3])->assertForbidden();
        $this->withToken($this->token($users['admin']))->deleteJson($mineUrl.'/'.$memberDest, ['version' => 3])->assertOk();
        $member = $this->token($users['member']);
        $this->withToken($member)->postJson($mineUrl, ['community_id' => $one, 'version' => 4])->assertCreated();
        $otherChurch = Church::create(['name' => 'Other church', 'country' => 'Ghana']); $outsider = User::factory()->create(); $otherChurch->users()->attach($outsider->id, ['role' => 'owner']); $outside = $this->token($outsider);
        $this->withToken($outside)->getJson($url)->assertNotFound(); $this->withToken($outside)->postJson($url, ['community_id' => $one, 'version' => 3])->assertNotFound();
        $this->withToken($outside)->getJson('/api/churches/'.$otherChurch->id.'/campaigns/'.$campaign.'/destinations')->assertNotFound();
        $unverified = User::factory()->unverified()->create(); $church->users()->attach($unverified->id, ['role' => 'member']); $this->withToken($this->token($unverified))->getJson($url)->assertForbidden();
        app('auth')->forgetGuards(); $this->withoutHeaders(['Authorization'])->getJson($url)->assertUnauthorized();
        $this->assertDatabaseHas('campaign_communities', ['id' => $second, 'community_id' => $verified]);
    }
    public function test_caption_and_source_lifecycle_and_community_suspension(): void
    {
        [$church, $users, $post, $base, $campaign] = $this->fixture(); $token = $this->token($users['owner']); $url = $base.'/campaigns/'.$campaign.'/destinations';
        $one = $this->community(); $two = $this->community();
        $inherited = $this->withToken($token)->postJson($url, ['community_id' => $one, 'version' => 1])->assertCreated()->json('id');
        $manual = $this->withToken($token)->postJson($url, ['community_id' => $two, 'version' => 2])->assertCreated()->json('id');
        $this->withToken($token)->patchJson($url.'/'.$manual, ['version' => 3, 'caption_mode' => 'manual', 'caption' => 'Manual text'])->assertOk();
        $this->withToken($token)->patchJson($url.'/'.$manual, ['version' => 4, 'caption_mode' => 'manual', 'caption' => str_repeat('x', 5001)])->assertUnprocessable();
        $this->withToken($token)->patchJson($url.'/'.$manual, ['version' => 4, 'caption_mode' => 'inherited', 'caption' => 'unexpected'])->assertUnprocessable();
        $this->withToken($token)->postJson($base.'/content/'.$post->id, ['title' => 'Fixture content', 'caption' => 'Changed source', 'category_id' => 1, 'version' => 1])->assertOk();
        $this->withToken($token)->getJson($base.'/campaigns/'.$campaign)->assertJsonPath('content.caption', 'Changed source');
        $this->withToken($token)->getJson($url)->assertJsonPath('destinations.0.caption_mode', 'inherited')->assertJsonPath('destinations.0.caption', null)->assertJsonPath('destinations.1.caption', 'Manual text');
        $replacement = $this->createContent($church, $users['owner'], 'Replacement caption');
        $this->withToken($token)->putJson($base.'/campaigns/'.$campaign, ['name' => 'Fixture campaign', 'content_post_id' => $replacement->id, 'version' => 4])->assertOk()->assertJsonPath('version', 5);
        $this->withToken($token)->getJson($url)->assertJsonPath('destinations.1.caption', 'Manual text')->assertJsonPath('destinations.1.caption_needs_review', 1);
        DB::table('communities')->where('id', $two)->update(['listing_status' => 'suspended', 'verification_status' => 'verified']);
        $this->withToken($token)->getJson($url)->assertJsonPath('destinations.1.listing_status', 'suspended')->assertJsonPath('destinations.1.verification_status', 'verified');
        $this->withToken($token)->patchJson($url.'/'.$manual, ['version' => 5, 'caption_mode' => 'manual', 'caption' => 'Updated while suspended'])->assertOk();
        $this->withToken($token)->postJson($base.'/content/'.$replacement->id.'/archive')->assertOk();
        $this->withToken($token)->getJson($base.'/campaigns/'.$campaign)->assertJsonPath('content.status', 'archived');
        $this->withToken($token)->postJson($base.'/content/'.$replacement->id.'/restore')->assertOk();
        $this->withToken($token)->deleteJson($base.'/content/'.$replacement->id)->assertNoContent();
        $this->withToken($token)->getJson($base.'/campaigns/'.$campaign)->assertJsonPath('content', null);
        $this->withToken($token)->postJson($base.'/content/'.$replacement->id.'/trash-restore')->assertOk();
        $this->withToken($token)->deleteJson($base.'/content/'.$replacement->id)->assertNoContent();
        DB::table('content_posts')->where('id', $replacement->id)->update(['deleted_at' => now()->subDays(31)]); $this->artisan('content:cleanup')->assertExitCode(0);
        $this->withToken($token)->getJson($base.'/campaigns/'.$campaign)->assertJsonPath('content_post_id', null);
        $this->withToken($token)->getJson($url)->assertJsonPath('destinations.0.caption', null)->assertJsonPath('destinations.1.caption', 'Updated while suspended');
        $this->withToken($token)->deleteJson($url.'/'.$manual, ['version' => 6])->assertOk();
        $this->withToken($token)->postJson($url, ['community_id' => $two, 'version' => 7])->assertUnprocessable();
        DB::table('communities')->where('id', $two)->update(['listing_status' => 'available']);
        $again = $this->withToken($token)->postJson($url, ['community_id' => $two, 'version' => 7])->assertCreated()->json('id');
        foreach (['', "  \t  ", "\u{00A0}\u{2003}"] as $empty) {
            $this->withToken($token)->patchJson($url.'/'.$again, ['version' => 8, 'caption_mode' => 'manual', 'caption' => $empty])->assertUnprocessable()->assertJsonValidationErrors('caption');
        }
        $this->withToken($token)->patchJson($url.'/'.$again, ['version' => 8, 'caption_mode' => 'manual'])->assertUnprocessable()->assertJsonValidationErrors('caption');
        $this->withToken($token)->getJson($url)->assertJsonPath('campaign_version', 8)->assertJsonPath('destinations.1.caption_mode', 'inherited')->assertJsonPath('destinations.1.caption', null);
        $this->withToken($token)->patchJson($url.'/'.$again, ['version' => 8, 'caption_mode' => 'manual', 'caption' => str_repeat('x', 5000)])->assertOk();
        $this->withToken($token)->getJson($url)->assertJsonPath('destinations.1.caption_mode', 'manual')->assertJsonPath('destinations.1.caption', str_repeat('x', 5000));
        $this->withToken($token)->patchJson($url.'/'.$again, ['version' => 9, 'caption_mode' => 'inherited'])->assertOk();
        $this->withToken($token)->getJson($url)->assertJsonPath('destinations.1.caption_mode', 'inherited')->assertJsonPath('destinations.1.caption', null);
        $this->assertDatabaseHas('campaign_communities', ['id' => $inherited, 'caption_mode' => 'inherited']);
    }
    public function test_referenced_communities_cannot_be_hard_deleted(): void
    {
        [$church, $users, $post, $base, $campaign] = $this->fixture();
        $community = $this->community(); $token = $this->token($users['owner']);
        $this->withToken($token)->postJson($base.'/campaigns/'.$campaign.'/destinations', ['community_id' => $community, 'version' => 1])->assertCreated();
        try { DB::table('communities')->where('id', $community)->delete(); $this->fail('A referenced community was deleted.'); }
        catch (\Illuminate\Database\QueryException $e) { $this->assertDatabaseHas('communities', ['id' => $community]); }
    }

}
