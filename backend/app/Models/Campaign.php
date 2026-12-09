<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Campaign extends Model
{
    public function content() { return $this->belongsTo(ContentPost::class, 'content_post_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function church() { return $this->belongsTo(Church::class); }
}
