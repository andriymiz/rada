<?php

namespace App\Policies;

use App\Models\LegalBaseAct;
use App\Models\User;

class LegalBaseActPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, LegalBaseAct $legalBaseAct): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, LegalBaseAct $legalBaseAct): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, LegalBaseAct $legalBaseAct): bool
    {
        return $user->isAdmin();
    }
}
