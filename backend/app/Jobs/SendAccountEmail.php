<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\EmailDelivery;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Password;

/** Account email payloads include sensitive reset tokens and must be encrypted at rest. */
class SendAccountEmail implements ShouldQueue, ShouldBeEncrypted
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [30, 120, 300];
    public int $timeout = 30;

    public function __construct(public int $userId, public string $email, public string $kind, public ?string $resetToken = null)
    {
        $this->afterCommit();
    }

    public function handle(EmailDelivery $delivery): void
    {
        try {
            $user = User::find($this->userId);
            // Never send to a former address or send an already invalidated link.
            if (! $user || ! hash_equals($this->email, $user->email)) return;
            if ($this->kind === 'verification') {
                if ($user->hasVerifiedEmail()) return;
                $notification = new VerifyEmail();
            } elseif ($this->kind === 'reset') {
                if (! $this->resetToken || ! Password::broker()->tokenExists($user, $this->resetToken)) return;
                $notification = new ResetPassword($this->resetToken);
            } else {
                throw new \RuntimeException();
            }
            if ($delivery->attempt(fn () => $user->notify($notification))) return;
        } catch (\Throwable $e) {
            // Never propagate provider exceptions, which may contain tokens or URLs.
        }
        throw new \RuntimeException('Account email delivery failed; inspect mail service health.');
    }
}
