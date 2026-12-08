<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Jobs\SendAccountEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public function churches(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Church::class)->withPivot('role')->withTimestamps();
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->ensureAccountMailIsQueued();
        SendAccountEmail::dispatch($this->id, $this->email, 'verification');
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->ensureAccountMailIsQueued();
        SendAccountEmail::dispatch($this->id, $this->email, 'reset', $token);
    }

    private function ensureAccountMailIsQueued(): void
    {
        if (app()->environment('production') && config('queue.default') === 'sync') {
            throw new \RuntimeException('Production account mail requires a persistent queue.');
        }
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
