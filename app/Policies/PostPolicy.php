<?php

namespace App\Policies;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\User;

/**
 * Editor & Super Admin: semua tulisan, termasuk menerbitkan.
 * Kontributor: hanya tulisan sendiri, dan hanya selama belum terbit.
 */
class PostPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Post $post): bool
    {
        return $this->publish($user) || $post->author_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Post $post): bool
    {
        if ($this->publish($user)) {
            return true;
        }

        return $post->author_id === $user->id && $post->status !== PostStatus::Published;
    }

    public function delete(User $user, Post $post): bool
    {
        return $this->update($user, $post);
    }

    public function publish(User $user, ?Post $post = null): bool
    {
        return $user->can('manage-content');
    }
}
