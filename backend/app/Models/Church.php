<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Church extends Model
{
    protected $fillable = ['name', 'country', 'description', 'location', 'website', 'logo_path', 'onboarding_completed_at'];

    protected function casts(): array
    {
        return ['onboarding_completed_at' => 'datetime'];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }
}
