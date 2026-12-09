<?php

namespace App\Policies;

use App\Models\TerritorialUnit;
use App\Models\User;

class TerritorialUnitPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, TerritorialUnit $territorialUnit): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, TerritorialUnit $territorialUnit): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, TerritorialUnit $territorialUnit): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, TerritorialUnit $territorialUnit): bool
    {
        return $user->isAdmin();
    }

    public function forceDelete(User $user, TerritorialUnit $territorialUnit): bool
    {
        return $user->isAdmin();
    }
}
