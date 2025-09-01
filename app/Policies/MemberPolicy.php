<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Member;
use Illuminate\Auth\Access\HandlesAuthorization;

class MemberPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function view(User $user, Member $member): bool
    {
        return $user->hasRole('admin');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function update(User $user, Member $member): bool
    {
        return $user->hasRole('admin');
    }

    public function delete(User $user, Member $member): bool
    {
        return $user->hasRole('admin');
    }

    // Allow both admin and cashier to view member list in select fields
    public function viewOptions(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'cashier']);
    }
} 