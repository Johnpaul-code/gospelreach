<?php
namespace App\Policies;
use App\Models\ContentPost;
use App\Models\User;

class ContentPostPolicy
{
    public function edit(User $user, ContentPost $post, string $role): bool
    {
        return in_array($role, ['owner', 'admin'], true) || ($role === 'member' && $post->author_id === $user->id && $post->status === 'draft');
    }
    public function duplicate(User $user, ContentPost $post, string $role): bool
    {
        return in_array($role, ['owner', 'admin'], true) || ($role === 'member' && $post->author_id === $user->id);
    }
    public function manage(string $role): bool { return in_array($role, ['owner', 'admin'], true); }
}
