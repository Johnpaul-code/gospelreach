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

    public function test_expired_and_missing_bearer_tokens_are_rejected(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('expired', ['*'], now()->subMinute())->plainTextToken;
        $this->getJson('/api/me')->assertUnauthorized();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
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
