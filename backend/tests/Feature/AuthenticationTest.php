<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_an_owner_and_isolated_workspace(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Grace', 'email' => 'grace@example.com', 'password' => 'password123',
            'password_confirmation' => 'password123', 'church_name' => 'Grace Church', 'country' => 'Nigeria', 'terms' => true,
        ])->assertCreated()->assertJsonPath('churches.0.name', 'Grace Church')->assertJsonPath('churches.0.pivot.role', 'owner');
        $this->assertDatabaseHas('church_user', ['role' => 'owner']);
        $this->withToken($response->json('token'))->getJson('/api/me')->assertOk()->assertJsonCount(1, 'churches');
    }

    public function test_validation_and_authentication(): void
    {
        $this->postJson('/api/register', [])->assertUnprocessable()->assertJsonValidationErrors(['name', 'email', 'password', 'church_name', 'country', 'terms']);
        $user = User::factory()->create(['password' => 'password123']);
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong'])->assertUnprocessable();
        $token = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password123'])->assertOk()->json('token');
        $this->withToken($token)->postJson('/api/logout')->assertNoContent();
        [$id] = explode('|', $token, 2);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $id]);
        // Laravel caches guards between requests within a single feature test.
        app('auth')->forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_users_only_see_their_own_churches(): void
    {
        $first = $this->postJson('/api/register', ['name'=>'A', 'email'=>'a@example.com', 'password'=>'password123', 'password_confirmation'=>'password123', 'church_name'=>'A Church', 'country'=>'Nigeria', 'terms'=>true])->assertCreated();
        $this->postJson('/api/register', ['name'=>'B', 'email'=>'b@example.com', 'password'=>'password123', 'password_confirmation'=>'password123', 'church_name'=>'B Church', 'country'=>'Nigeria', 'terms'=>true])->assertCreated();
        $this->withToken($first->json('token'))->getJson('/api/me')->assertOk()->assertJsonCount(1, 'churches')->assertJsonMissing(['name'=>'B Church']);
    }
}
