<?php

namespace App\Policies;

use App\Enums\PostStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Editor & Super Admin: semua konten, termasuk menerbitkan.
 * Kontributor: hanya miliknya sendiri, dan hanya selama belum terbit.
 */
abstract class ReviewablePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Model $model): bool
    {
        return $this->publish($user) || $model->author_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Model $model): bool
    {
        if ($this->publish($user)) {
            return true;
        }

        return $model->author_id === $user->id && $model->status !== PostStatus::Published;
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->update($user, $model);
    }

    public function publish(User $user, ?Model $model = null): bool
    {
        return $user->can('manage-content');
    }
}
