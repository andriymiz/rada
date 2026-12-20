<?php

namespace App\Policies;

use App\Models\EdrLegalEntity;
use App\Models\User;

class EdrLegalEntityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, EdrLegalEntity $edrLegalEntity): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, EdrLegalEntity $edrLegalEntity): bool
    {
        return false;
    }

    public function delete(User $user, EdrLegalEntity $edrLegalEntity): bool
    {
        return false;
    }
}
