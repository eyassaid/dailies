<?php

namespace App\Policies\Diary;

use App\Models\DiaryEntry;
use App\Models\User;

class DiaryEntryPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, DiaryEntry $entry): bool
    {
        return $user->id === $entry->user_id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, DiaryEntry $entry): bool
    {
        return $user->id === $entry->user_id;
    }

    public function delete(User $user, DiaryEntry $entry): bool
    {
        return $user->id === $entry->user_id;
    }
}
