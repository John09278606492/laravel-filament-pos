<?php

namespace App\Policies;

use App\Models\User;
use App\Models\MemberMarkupSetting;
use Illuminate\Auth\Access\HandlesAuthorization;

class MemberMarkupSettingPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function view(User $user, MemberMarkupSetting $memberMarkupSetting): bool
    {
        return $user->hasRole('admin');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function update(User $user, MemberMarkupSetting $memberMarkupSetting): bool
    {
        return $user->hasRole('admin');
    }

    public function delete(User $user, MemberMarkupSetting $memberMarkupSetting): bool
    {
        return $user->hasRole('admin');
    }
} 