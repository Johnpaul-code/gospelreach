<?php

namespace Tests\Feature;

use App\Jobs\SendAccountEmail;
use App\Models\User;
use App\Services\EmailDelivery;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class QueueAndAuthHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_job_payload_is_encrypted_and_stale_tokens_are_not_sent(): void
    {
        Notification::fake();
        config(['queue.default' => 'database']);
        $user = User::factory()->create(['email' => 'queue-test@example.com']);
        $token = Password::broker()->createToken($user);
        $user->sendPasswordResetNotification($token);
        $payload = DB::table('jobs')->value('payload');
        $this->assertNotNull($payload);
        $this->assertStringNotContainsString($token, $payload);
        $this->assertStringNotContainsString($user->email, $payload);
        $command = json_decode($payload, true, flags: JSON_THROW_ON_ERROR)['data']['command'];
        $this->assertStringContainsString($token, Crypt::decrypt($command));
        Password::broker()->deleteToken($user);
        (new SendAccountEmail($user->id, $user->email, 'reset', $token))->handle(app(EmailDelivery::class));
        Notification::assertNotSentTo($user, ResetPassword::class);
    }

    public function test_delivery_failure_throws_only_a_sanitized_exception(): void
    {
        $user = User::factory()->unverified()->create();
        $delivery = \Mockery::mock(EmailDelivery::class);
        $delivery->shouldReceive('attempt')->once()->andReturn(false);
        $job = new SendAccountEmail($user->id, $user->email, 'verification');
        $this->assertSame(3, $job->tries);
        $this->assertSame([30, 120, 300], $job->backoff);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Account email delivery failed; inspect mail service health.');
        $job->handle($delivery);
    }

    public function test_failed_encrypted_job_is_recorded_safely_and_can_be_retried(): void
    {
        config(['queue.default' => 'database', 'queue.failed.driver' => 'database-uuids']);
        $user = User::factory()->unverified()->create(['email' => 'failed-mail@example.com']);
        $delivery = \Mockery::mock(EmailDelivery::class);
        $delivery->shouldReceive('attempt')->once()->andReturn(false);
        $this->app->instance(EmailDelivery::class, $delivery);
        $job = new SendAccountEmail($user->id, $user->email, 'verification');
        $job->tries = 1;
        dispatch($job);
        $this->artisan('queue:work', ['--once' => true, '--tries' => 1, '--sleep' => 0]);
        $failed = DB::table('failed_jobs')->first();
        $this->assertNotNull($failed);
        $this->assertStringNotContainsString($user->email, $failed->payload);
        $this->assertStringNotContainsString($user->email, $failed->exception);
        $this->assertStringContainsString('Account email delivery failed', $failed->exception);
        $this->artisan('queue:retry', ['id' => [$failed->uuid]])->assertSuccessful();
        $this->assertDatabaseCount('failed_jobs', 0);
        $this->assertDatabaseCount('jobs', 1);
    }

    public function test_production_rejects_sync_account_mail_queue(): void
    {
        $user = User::factory()->unverified()->create();
        $this->app['env'] = 'production';
        config(['queue.default' => 'sync']);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Production account mail requires a persistent queue.');
        $user->sendEmailVerificationNotification();
    }

    public function test_expired_and_missing_bearer_tokens_are_rejected(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('expired', ['*'], now()->subMinute())->plainTextToken;
        $this->getJson('/api/me')->assertUnauthorized();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_cookie_or_csrf_headers_cannot_authenticate_bearer_only_api(): void
    {
        // Current API does not enable Sanctum's stateful SPA middleware. This is
        // not a test of cookie-based CSRF protection, which is not implemented.
        $this->withHeaders(['Origin' => 'https://attacker.example.test', 'X-XSRF-TOKEN' => 'forged'])
            ->withCookie('laravel_session', 'forged-session')
            ->postJson('/api/logout')->assertUnauthorized();
    }

    public function test_bearer_token_is_stored_as_hash_not_plaintext(): void
    {
        $user = User::factory()->create();
        $plain = $user->createToken('test')->plainTextToken;
        [$id, $secret] = explode('|', $plain, 2);
        $stored = DB::table('personal_access_tokens')->where('id', $id)->value('token');
        $this->assertNotSame($secret, $stored);
        $this->assertSame(hash('sha256', $secret), $stored);
    }

    public function test_trusted_origin_is_explicit_and_untrusted_origin_is_not_allowed(): void
    {
        config(['cors.allowed_origins' => ['https://frontend.example.test']]);
        $this->call('OPTIONS', '/api/me', server: ['HTTP_ORIGIN'=>'https://frontend.example.test', 'HTTP_ACCESS_CONTROL_REQUEST_METHOD'=>'GET'])
            ->assertHeader('Access-Control-Allow-Origin', 'https://frontend.example.test');
    }

    public function test_untrusted_origin_cannot_use_cors(): void
    {
        config(['cors.allowed_origins' => ['https://frontend.example.test']]);
        $response = $this->call('OPTIONS', '/api/me', server: ['HTTP_ORIGIN'=>'https://attacker.example.test', 'HTTP_ACCESS_CONTROL_REQUEST_METHOD'=>'GET']);
        // Some CORS implementations return the sole configured origin even to other origins.
        // Browsers deny that response because it does not match the requesting origin.
        $this->assertNotSame('https://attacker.example.test', $response->headers->get('Access-Control-Allow-Origin'));
        $this->assertNotSame('*', $response->headers->get('Access-Control-Allow-Origin'));
        $this->assertNotSame('true', $response->headers->get('Access-Control-Allow-Credentials'));
    }

    public function test_public_recovery_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/forgot-password', ['email'=>'missing@example.com'])->assertOk();
        }
        $this->postJson('/api/forgot-password', ['email'=>'missing@example.com'])->assertTooManyRequests();
    }
}
