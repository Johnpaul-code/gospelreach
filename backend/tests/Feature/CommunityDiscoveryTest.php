<?php

namespace Tests\Feature;

use App\Models\Church;
use App\Models\User;
use App\Services\CommunityOperatorAuthorization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CommunityDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    private function workspace(): array
    {
        $church = Church::create(['name' => 'Test Workspace', 'country' => 'Nigeria']);
        $users = [];
        foreach (['owner', 'admin', 'member'] as $role) { $user = User::factory()->create(); $church->users()->attach($user->id, ['role' => $role]); $users[$role] = $user; }
        return [$church, $users];
    }
    private function token(User $user): string { app('auth')->forgetGuards(); return $user->createToken('test')->plainTextToken; }
    private function listing(array $values = []): int
    {
        return DB::table('communities')->insertGetId(array_merge(['category_id' => 1, 'name' => 'Fixture Alpha', 'description' => 'Fixture prayer', 'platform' => 'Web', 'public_url' => 'https://example.test/community', 'country' => 'Nigeria', 'location' => 'Ibadan', 'language' => 'English', 'verification_status' => 'unverified', 'listing_status' => 'available', 'created_at' => now(), 'updated_at' => now()], $values));
    }
    private function payload(): array { return ['name' => 'Submitted fixture', 'category_id' => 1, 'platform' => 'Web', 'public_url' => 'https://example.test/submitted']; }
    private function authorizedOperator(): void
    {
        $mock = \Mockery::mock(CommunityOperatorAuthorization::class); $mock->shouldReceive('identity')->andReturn('123:operator-test'); $this->app->instance(CommunityOperatorAuthorization::class, $mock);
    }

    public function test_categories_empty_directory_roles_and_tenant_isolation(): void
    {
        [$church, $users] = $this->workspace(); [$other, $otherUsers] = $this->workspace(); $base = '/api/churches/'.$church->id;
        foreach ($users as $user) {
            $token = $this->token($user);
            $this->withToken($token)->getJson($base.'/community-categories')->assertOk()->assertJsonCount(7)->assertJsonPath('0.name', 'Christian Churches');
            $this->withToken($token)->getJson($base.'/communities')->assertOk()->assertJsonPath('total', 0);
            $this->withToken($token)->postJson($base.'/community-submissions', $this->payload())->assertCreated()->assertJsonPath('status', 'pending_review');
        }
        $token = $this->token($otherUsers['owner']);
        $this->withToken($token)->getJson($base.'/communities')->assertNotFound();
        $this->withToken($token)->postJson($base.'/community-submissions', $this->payload())->assertNotFound();
        $this->assertDatabaseCount('communities', 0);
        $unverified = User::factory()->unverified()->create(); $church->users()->attach($unverified->id, ['role' => 'member']);
        $this->withToken($this->token($unverified))->getJson($base.'/communities')->assertForbidden();
        app('auth')->forgetGuards(); $this->withoutHeaders(['Authorization'])->getJson($base.'/communities')->assertUnauthorized();
    }

    public function test_search_filters_details_visibility_and_saved_isolation(): void
    {
        [$church, $users] = $this->workspace(); [$other, $otherUsers] = $this->workspace();
        $one = $this->listing(); $two = $this->listing(['name' => 'Fixture Beta', 'description' => 'Fixture fellowship', 'category_id' => 2, 'country' => 'Ghana', 'location' => 'Accra', 'language' => 'French', 'platform' => 'Other', 'verification_status' => 'verified']);
        $hidden = $this->listing(['name' => 'Fixture Suspended', 'listing_status' => 'suspended']);
        $base = '/api/churches/'.$church->id; $token = $this->token($users['member']);
        $this->withToken($token)->getJson($base.'/communities')->assertOk()->assertJsonPath('total', 2);
        foreach (['q=prayer', 'category_id=1', 'country=Nigeria', 'location=bada', 'language=English', 'platform=Web', 'verification_status=unverified'] as $filter) $this->withToken($token)->getJson($base.'/communities?'.$filter)->assertOk()->assertJsonPath('total', 1);
        $this->withToken($token)->getJson($base.'/communities?category_id=1&country=Ghana')->assertJsonPath('total', 0);
        $this->withToken($token)->getJson($base.'/communities?q=%25')->assertJsonPath('total', 0);
        $this->withToken($token)->getJson($base.'/communities?verification_status=verified')->assertJsonPath('total', 1);
        $this->withToken($token)->getJson($base.'/communities/'.$hidden)->assertNotFound();
        foreach ($users as $user) { $t = $this->token($user); $this->withToken($t)->putJson($base.'/saved-communities/'.$one)->assertNoContent(); }
        $this->assertDatabaseCount('church_saved_communities', 1);
        $otherToken = $this->token($otherUsers['admin']);
        $this->withToken($otherToken)->getJson('/api/churches/'.$other->id.'/communities/'.$one)->assertJsonPath('is_saved', 0);
        $this->withToken($otherToken)->deleteJson('/api/churches/'.$other->id.'/saved-communities/'.$one)->assertNoContent();
        app('auth')->forgetGuards(); $this->withToken($token)->getJson($base.'/communities?saved=1')->assertJsonPath('total', 1);
        app('auth')->forgetGuards(); $this->withToken($otherToken)->putJson($base.'/saved-communities/'.$two)->assertNotFound();
        app('auth')->forgetGuards(); $this->withToken($token)->putJson($base.'/saved-communities/'.$hidden)->assertNotFound();
        DB::table('communities')->where('id', $one)->update(['listing_status' => 'suspended']);
        $this->withToken($token)->getJson($base.'/communities?saved=1')->assertJsonPath('total', 0);
        $this->assertDatabaseHas('church_saved_communities', ['church_id' => $church->id, 'community_id' => $one]);
        DB::table('communities')->where('id', $one)->update(['listing_status' => 'available']);
        $this->withToken($token)->getJson($base.'/communities?saved=1')->assertJsonPath('total', 1);
        $this->withToken($token)->deleteJson($base.'/saved-communities/'.$one)->assertNoContent();
        $this->withToken($token)->deleteJson($base.'/saved-communities/'.$one)->assertNoContent();
    }

    public function test_submission_validation_and_no_church_review_endpoint(): void
    {
        [$church, $users] = $this->workspace(); $base = '/api/churches/'.$church->id; $token = $this->token($users['owner']);
        $this->withToken($token)->postJson($base.'/community-submissions', array_merge($this->payload(), ['status' => 'approved']))->assertUnprocessable();
        $this->withToken($token)->postJson($base.'/community-submissions', array_merge($this->payload(), ['public_url' => 'javascript:alert(1)']))->assertUnprocessable();
        $id = $this->withToken($token)->postJson($base.'/community-submissions', $this->payload())->assertCreated()->json('id');
        $this->withToken($token)->postJson($base.'/community-submissions/'.$id.'/approve')->assertNotFound();
        $this->assertDatabaseHas('community_submissions', ['id' => $id, 'church_id' => $church->id, 'status' => 'pending_review']);
        $this->assertDatabaseCount('communities', 0);
    }

    public function test_operator_commands_fail_closed_without_a_provisioned_allowlist(): void
    {
        $this->artisan('community:review', ['action' => 'pending'])->assertExitCode(1);
    }

    public function test_operator_approval_verification_and_rejection_are_separate_and_attributed(): void
    {
        [$church, $users] = $this->workspace(); $token = $this->token($users['owner']);
        $url = '/api/churches/'.$church->id.'/community-submissions';
        $id = $this->withToken($token)->postJson($url, $this->payload())->assertCreated()->json('id');
        $this->authorizedOperator();
        $this->travelTo(\Illuminate\Support\Carbon::parse('2025-03-04 12:00:00'));
        $this->artisan('community:review', ['action' => 'approve', 'id' => $id])->expectsQuestion('Review rationale (no sensitive information)', 'Reviewed public details')->assertExitCode(0);
        $submission = DB::table('community_submissions')->where('id', $id)->first();
        $this->assertSame('approved', $submission->status);
        $this->assertDatabaseHas('communities', ['id' => $submission->published_community_id, 'listing_status' => 'available', 'verification_status' => 'unverified', 'last_reviewed_at' => '2025-03-04']);
        $this->assertDatabaseHas('community_review_events', ['submission_id' => $id, 'action' => 'approve', 'reviewed_on' => '2025-03-04']);
        $this->artisan('community:review', ['action' => 'approve', 'id' => $id])->expectsQuestion('Review rationale (no sensitive information)', 'Again')->assertExitCode(1);
        $this->artisan('community:review', ['action' => 'verify', 'id' => $submission->published_community_id])->expectsQuestion('Review rationale (no sensitive information)', 'Identity reviewed')->expectsQuestion('Evidence reference (no sensitive information)', 'Public source reference')->assertExitCode(0);
        $this->assertDatabaseHas('community_review_events', ['action' => 'verify', 'operator_identity' => '123:operator-test', 'evidence_reference' => 'Public source reference', 'reviewed_on' => now()->toDateString()]);
        $this->artisan('community:review', ['action' => 'suspend', 'id' => $submission->published_community_id])->expectsQuestion('Review rationale (no sensitive information)', 'Temporarily unavailable')->assertExitCode(0);
        $this->assertDatabaseHas('communities', ['id' => $submission->published_community_id, 'listing_status' => 'suspended', 'verification_status' => 'verified']);
        $this->artisan('community:review', ['action' => 'restore', 'id' => $submission->published_community_id])->expectsQuestion('Review rationale (no sensitive information)', 'Available again')->assertExitCode(0);
        $second = $this->withToken($token)->postJson($url, $this->payload())->assertCreated()->json('id');
        $this->artisan('community:review', ['action' => 'reject', 'id' => $second])->expectsQuestion('Review rationale (no sensitive information)', 'Insufficient public information')->assertExitCode(0);
        $this->assertDatabaseHas('community_submissions', ['id' => $second, 'status' => 'rejected', 'published_community_id' => null]);
        $this->assertDatabaseCount('communities', 1);
    }
}
