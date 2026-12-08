<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContentPost extends Model
{
    use SoftDeletes;
    protected $fillable = ['title', 'caption', 'category_id', 'format', 'status'];
    public function author() { return $this->belongsTo(User::class, 'author_id'); }
    public function category() { return $this->belongsTo(ContentCategory::class, 'category_id'); }
    public function media() { return $this->hasMany(MediaAsset::class)->where('pending_delete', false); }
    public function allMedia() { return $this->hasMany(MediaAsset::class); }
    public function tags() { return $this->belongsToMany(ContentTag::class, 'content_post_tag'); }
}
