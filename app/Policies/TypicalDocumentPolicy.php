<?php

namespace App\Policies;

use App\Models\TypicalDocument;
use App\Models\User;

class TypicalDocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, TypicalDocument $typicalDocument): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, TypicalDocument $typicalDocument): bool
    {
        return false;
    }

    public function delete(User $user, TypicalDocument $typicalDocument): bool
    {
        return false;
    }
}
