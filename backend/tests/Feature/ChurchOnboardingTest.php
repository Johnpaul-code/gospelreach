<?php

namespace Tests\Feature;

use App\Models\Church;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChurchOnboardingTest extends TestCase
{
    use RefreshDatabase;

    private function workspace(User $user, string $role = 'owner'): Church
    {
        $church = Church::create(['name' => 'Original Church', 'country' => 'Nigeria']);
        $church->users()->attach($user->id, ['role' => $role]);
        return $church;
    }

    public function test_verified_owner_can_complete_onboarding_and_retrieve_private_logo(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $church = $this->workspace($owner);
        $token = $owner->createToken('test')->plainTextToken;
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lWQAAAAASUVORK5CYII=');
        $response = $this->withToken($token)->postJson('/api/churches/'.$church->id.'/onboarding', [
            'name' => 'New Church', 'country' => 'Ghana', 'description' => 'A local ministry',
            'location' => 'Accra', 'website' => 'https://example.org',
            'logo' => UploadedFile::fake()->createWithContent('logo.png', $png),
        ])->assertOk()->assertJsonPath('name', 'New Church')->assertJsonPath('country', 'Ghana')
          ->assertJsonPath('location', 'Accra')->assertJsonPath('website', 'https://example.org');
        $this->assertNotNull($response->json('onboarding_completed_at'));
        $this->assertDatabaseHas('churches', ['id' => $church->id, 'name' => 'New Church', 'country' => 'Ghana', 'description' => 'A local ministry']);
        $this->assertNotNull($church->fresh()->onboarding_completed_at);
        Storage::disk('local')->assertExists($church->fresh()->logo_path);
        $this->withToken($token)->get('/api/churches/'.$church->id.'/logo')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->withToken($token)->getJson('/api/me')->assertOk()->assertJsonPath('churches.0.location', 'Accra')->assertJsonPath('churches.0.onboarding_completed_at', $response->json('onboarding_completed_at'));
    }

    public function test_verified_admin_can_submit_and_persist_church_profile(): void
    {
        $owner = User::factory()->create();
        $church = $this->workspace($owner);
        $admin = User::factory()->create();
        $church->users()->attach($admin->id, ['role' => 'admin']);
        $token = $admin->createToken('admin-test')->plainTextToken;
        $this->withToken($token)->postJson('/api/churches/'.$church->id.'/onboarding', [
            'name' => 'Admin Church', 'country' => 'Ghana', 'description' => 'Admin profile',
            'location' => 'Accra', 'website' => 'https://example.org',
        ])->assertOk()->assertJsonPath('name', 'Admin Church')->assertJsonPath('location', 'Accra');
        $this->assertDatabaseHas('churches', ['id' => $church->id, 'name' => 'Admin Church', 'country' => 'Ghana', 'description' => 'Admin profile']);
        $this->assertNotNull($church->fresh()->onboarding_completed_at);
    }

    public function test_unverified_account_responses_hide_workspace_until_email_is_verified(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'verification-gate@example.test', 'password' => 'dummy-test-password']);
        $church = $this->workspace($user);
        $church->update(['description' => 'Private description', 'location' => 'Private city', 'website' => 'https://example.org']);
        $login = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'dummy-test-password'])
            ->assertOk()->assertJsonCount(0, 'churches')->assertJsonMissing(['name' => 'Original Church']);
        $token = $login->json('token');
        $this->withToken($token)->getJson('/api/me')->assertOk()->assertJsonCount(0, 'churches')
            ->assertJsonMissing(['description' => 'Private description'])->assertJsonMissing(['location' => 'Private city']);
        $this->withToken($token)->patchJson('/api/profile', ['name' => 'Updated owner', 'current_password' => 'dummy-test-password'])
            ->assertOk()->assertJsonCount(0, 'churches')->assertJsonMissing(['name' => 'Original Church']);
        $this->withToken($token)->getJson('/api/churches/'.$church->id)->assertForbidden();
        $this->withToken($token)->getJson('/api/churches/'.$church->id.'/logo')->assertForbidden();
        $this->withToken($token)->postJson('/api/churches/'.$church->id.'/onboarding', ['name' => 'Altered', 'country' => 'Nigeria'])->assertForbidden();
        $user->markEmailAsVerified();
        app('auth')->forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertOk()->assertJsonCount(1, 'churches')
            ->assertJsonPath('churches.0.name', 'Original Church')->assertJsonPath('churches.0.description', 'Private description');
        $this->withToken($token)->getJson('/api/churches/'.$church->id)->assertOk();
    }

    public function test_validation_does_not_complete_onboarding(): void
    {
        $owner = User::factory()->create();
        $church = $this->workspace($owner);
        $token = $owner->createToken('test')->plainTextToken;
        $this->withToken($token)->postJson('/api/churches/'.$church->id.'/onboarding', ['name' => '', 'country' => '', 'website' => 'not-a-url'])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'country', 'website']);
        $this->withToken($token)->postJson('/api/churches/'.$church->id.'/onboarding', ['name' => 'Test', 'country' => 'Nigeria', 'logo' => UploadedFile::fake()->create('not-image.txt', 1, 'text/plain')])
            ->assertUnprocessable()->assertJsonValidationErrors(['logo']);
        $this->assertNull($church->fresh()->onboarding_completed_at);
        $this->assertSame('Original Church', $church->fresh()->name);
    }

    public function test_membership_role_and_verification_are_enforced(): void
    {
        $owner = User::factory()->create();
        $church = $this->workspace($owner);
        $member = User::factory()->create();
        $church->users()->attach($member->id, ['role' => 'member']);
        $outsider = User::factory()->create();
        $unverified = User::factory()->unverified()->create();
        $church->users()->attach($unverified->id, ['role' => 'owner']);
        $payload = ['name' => 'Change', 'country' => 'Nigeria'];
        $this->postJson('/api/churches/'.$church->id.'/onboarding', $payload)->assertUnauthorized();
        foreach ([[$member, 403], [$outsider, 404], [$unverified, 403]] as [$user, $status]) {
            app('auth')->forgetGuards();
            $this->withToken($user->createToken('test')->plainTextToken)->postJson('/api/churches/'.$church->id.'/onboarding', $payload)->assertStatus($status);
        }
        $this->assertNull($church->fresh()->onboarding_completed_at);
        app('auth')->forgetGuards();
        $outsiderToken = $outsider->createToken('test2')->plainTextToken;
        $this->withToken($outsiderToken)->get('/api/churches/'.$church->id.'/logo')->assertNotFound();
        $this->withToken($outsiderToken)->getJson('/api/churches/'.$church->id)->assertNotFound();
        $this->withToken($outsiderToken)->getJson('/api/me')->assertOk()->assertJsonCount(0, 'churches');
    }
}
