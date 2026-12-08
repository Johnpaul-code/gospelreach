<?php

namespace Tests\Feature;

use App\Models\Church;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_sends_verification_and_signed_link_is_required(): void
    {
        Notification::fake();
        $response = $this->postJson('/api/register', ['name'=>'Grace', 'email'=>'Grace@example.com', 'password'=>'password123', 'password_confirmation'=>'password123', 'church_name'=>'Grace Church', 'country'=>'Nigeria', 'terms'=>true])->assertCreated();
        $user = User::where('email', 'grace@example.com')->firstOrFail();
        $url = null;
        Notification::assertSentTo($user, VerifyEmail::class, function ($notification) use ($user, &$url) {
            $url = $notification->toMail($user)->actionUrl;
            return true;
        });
        $church = $user->churches()->firstOrFail();
        $this->withToken($response->json('token'))->getJson('/api/churches/'.$church->id)->assertForbidden();
        $this->get($url.'&tampered=1')->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
        $expired = URL::temporarySignedRoute('verification.verify', now()->subMinute(), ['id'=>$user->id, 'hash'=>sha1($user->email)]);
        $this->get($expired)->assertForbidden();
        $this->get($url)->assertRedirect(config('app.frontend_url').'/email-verified');
        $this->assertNotNull($user->fresh()->email_verified_at);
        app('auth')->forgetGuards();
        $this->withToken($response->json('token'))->getJson('/api/churches/'.$church->id)->assertOk();
    }

    public function test_resend_and_recovery_do_not_disclose_unknown_accounts_and_reset_revokes_tokens(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create(['email'=>'user@example.com', 'password'=>'password123']);
        $accessToken = $user->createToken('web')->plainTextToken;
        $this->withToken($accessToken)->postJson('/api/email/verification-notification')->assertOk();
        Notification::assertSentTo($user, VerifyEmail::class);
        app('auth')->forgetGuards();
        $known = $this->postJson('/api/forgot-password', ['email'=>$user->email])->assertOk()->json('message');
        $this->postJson('/api/forgot-password', ['email'=>'missing@example.com'])->assertOk()->assertJsonPath('message', $known);
        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user, &$token) {
            $token = $notification->token;
            return str_starts_with($notification->toMail($user)->actionUrl, config('app.frontend_url').'/reset-password?');
        });
        $this->postJson('/api/reset-password', ['email'=>$user->email, 'token'=>'invalid', 'password'=>'newpassword123', 'password_confirmation'=>'newpassword123'])->assertUnprocessable();
        $this->postJson('/api/reset-password', ['email'=>$user->email, 'token'=>$token, 'password'=>'newpassword123', 'password_confirmation'=>'newpassword123'])->assertOk();
        $this->assertTrue(Hash::check('newpassword123', $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count());
        $this->postJson('/api/reset-password', ['email'=>$user->email, 'token'=>$token, 'password'=>'anotherpassword', 'password_confirmation'=>'anotherpassword'])->assertUnprocessable();
        app('auth')->forgetGuards();
        $this->withToken($accessToken)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_profile_changes_require_password_reverify_email_and_revoke_tokens(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email'=>'before@example.com', 'password'=>'password123']);
        $token = $user->createToken('web')->plainTextToken;
        $this->withToken($token)->patchJson('/api/profile', ['name'=>'New name', 'current_password'=>'incorrect'])->assertUnprocessable();
        $this->assertNotSame('New name', $user->fresh()->name);
        $this->withToken($token)->patchJson('/api/profile', ['name'=>'New name', 'current_password'=>'password123'])->assertOk()->assertJsonPath('user.name', 'New name');
        $this->withToken($token)->patchJson('/api/profile', ['email'=>'after@example.com', 'current_password'=>'password123'])->assertOk()->assertJsonPath('reauthenticate', true);
        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertSame(0, $user->tokens()->count());
        Notification::assertSentTo($user, VerifyEmail::class);
        app('auth')->forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_password_change_revokes_every_token_and_requires_confirmation(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $first = $user->createToken('one')->plainTextToken;
        $user->createToken('two');
        $this->withToken($first)->patchJson('/api/profile', ['current_password'=>'password123', 'password'=>'newpassword123', 'password_confirmation'=>'mismatch'])->assertUnprocessable();
        $this->assertSame(2, $user->tokens()->count());
        $this->withToken($first)->patchJson('/api/profile', ['current_password'=>'password123', 'password'=>'newpassword123', 'password_confirmation'=>'newpassword123'])->assertOk()->assertJsonPath('reauthenticate', true);
        $this->assertTrue(Hash::check('newpassword123', $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_profile_password_change_invalidates_old_reset_link(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $resetToken = Password::broker()->createToken($user);
        $accessToken = $user->createToken('test')->plainTextToken;
        $this->withToken($accessToken)->patchJson('/api/profile', ['current_password' => 'password123', 'password' => 'newpassword123', 'password_confirmation' => 'newpassword123'])->assertOk();
        $this->postJson('/api/reset-password', ['email' => $user->email, 'token' => $resetToken, 'password' => 'anotherpassword', 'password_confirmation' => 'anotherpassword'])->assertUnprocessable();
        $this->assertTrue(Hash::check('newpassword123', $user->fresh()->password));
    }

    public function test_registration_reports_failed_delivery_without_losing_the_account(): void
    {
        $delivery = \Mockery::mock(\App\Services\EmailDelivery::class);
        $delivery->shouldReceive('attempt')->once()->andReturn(false);
        $this->app->instance(\App\Services\EmailDelivery::class, $delivery);
        $this->postJson('/api/register', ['name'=>'Grace', 'email'=>'fail@example.com', 'password'=>'password123', 'password_confirmation'=>'password123', 'church_name'=>'Grace Church', 'country'=>'Nigeria', 'terms'=>true])->assertCreated()->assertJsonPath('verification_email_queued', false);
        $this->assertDatabaseHas('users', ['email'=>'fail@example.com']);
    }

    public function test_production_log_mailer_is_rejected_without_sending(): void
    {
        $this->app['env'] = 'production';
        config(['mail.default' => 'log']);
        $called = false;
        $result = app(\App\Services\EmailDelivery::class)->attempt(function () use (&$called) { $called = true; });
        $this->assertFalse($result);
        $this->assertFalse($called);
    }

    public function test_delivery_exception_details_are_not_logged(): void
    {
        \Illuminate\Support\Facades\Log::shouldReceive('warning')->once()
            ->with('Email delivery failed. Check mail provider configuration and delivery health.');
        $result = app(\App\Services\EmailDelivery::class)->attempt(function () {
            throw new \RuntimeException('sensitive-link-and-credentials');
        });
        $this->assertFalse($result);
    }

    public function test_production_failover_cannot_include_log_mailer(): void
    {
        $this->app['env'] = 'production';
        config(['mail.default' => 'failover']);
        $called = false;
        $result = app(\App\Services\EmailDelivery::class)->attempt(function () use (&$called) { $called = true; });
        $this->assertFalse($result);
        $this->assertFalse($called);
    }

    public function test_church_access_is_scoped_by_membership_and_role(): void
    {
        $first = User::factory()->create(); $second = User::factory()->create();
        $a = Church::create(['name'=>'First', 'country'=>'Nigeria']);
        $b = Church::create(['name'=>'Second', 'country'=>'Ghana']);
        $a->users()->attach($first->id, ['role'=>'owner']);
        $b->users()->attach($second->id, ['role'=>'owner']);
        $a->users()->attach($second->id, ['role'=>'viewer']);
        $firstToken = $first->createToken('test')->plainTextToken;
        $this->withToken($firstToken)->getJson('/api/churches/'.$b->id)->assertNotFound();
        $this->withToken($firstToken)->patchJson('/api/churches/'.$b->id, ['name'=>'Stolen'])->assertNotFound();
        $this->assertDatabaseHas('churches', ['id'=>$b->id, 'name'=>'Second']);
        $this->withToken($firstToken)->patchJson('/api/churches/'.$a->id, ['name'=>'Updated'])->assertOk();
        app('auth')->forgetGuards();
        $secondToken = $second->createToken('test')->plainTextToken;
        $this->withToken($secondToken)->getJson('/api/churches/'.$a->id)->assertOk();
        $this->withToken($secondToken)->patchJson('/api/churches/'.$a->id, ['name'=>'Forbidden'])->assertForbidden();
        $this->assertDatabaseHas('churches', ['id'=>$a->id, 'name'=>'Updated']);
        $this->assertSame(2, $second->churches()->count());
        $this->assertSame(2, $a->users()->count());
    }
}
