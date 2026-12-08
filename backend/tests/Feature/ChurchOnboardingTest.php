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

    public function test_validation_does_not_complete_onboarding(): void
    {
        $owner = User::factory()->create();
        $church = $this->workspace($owner);
        $token = $owner->createToken('test')->plainTextToken;
        $this->withToken($token)->postJson('/api/churches/'.$church->id.'/onboarding', ['name' => '', 'country' => '', 'website' => 'not-a-url'])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'country', 'website']);
        $this->withToken($token)->postJson('/api/churches/'.$church->id.'/onboarding', ['name' => 'Test', 'country' => 'Nigeria', 'logo' => UploadedFile::fake()->createWithContent('not-image.png', 'not an image')])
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
        $this->withToken($outsider->createToken('test2')->plainTextToken)->get('/api/churches/'.$church->id.'/logo')->assertNotFound();
    }
}
