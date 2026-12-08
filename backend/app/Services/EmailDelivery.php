<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class EmailDelivery
{
    /** Do not record exception details: provider errors can contain email links or credentials. */
    public function attempt(callable $send): bool
    {
        try {
            if (app()->environment('production') && ! $this->safeMailer(config('mail.default'))) {
                throw new \RuntimeException('Production mail transport is not configured safely.');
            }
            $send();
            return true;
        } catch (\Throwable $e) {
            Log::warning('Email delivery failed. Check mail provider configuration and delivery health.');
            return false;
        }
    }

    private function safeMailer(?string $name, array $visited = []): bool
    {
        if (! $name || in_array($name, $visited, true)) return false;
        $config = config('mail.mailers.'.$name);
        if (! is_array($config)) return false;
        $transport = $config['transport'] ?? $name;
        if (in_array($transport, ['log', 'array'], true)) return false;
        if (in_array($transport, ['failover', 'roundrobin'], true)) {
            $mailers = $config['mailers'] ?? [];
            if (! $mailers) return false;
            foreach ($mailers as $mailer) {
                if (! $this->safeMailer($mailer, [...$visited, $name])) return false;
            }
        }
        return true;
    }
}
