<?php

namespace App\Policies;

use App\Models\Law;
use App\Models\User;

class LawPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Law $law): bool
    {
        return $user->isAdmin();
    }
}
