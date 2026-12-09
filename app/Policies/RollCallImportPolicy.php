<?php

namespace App\Policies;

use App\Enums\RollCallImportStatus;
use App\Models\RollCallImport;
use App\Models\User;

class RollCallImportPolicy
{
    public function view(User $user, RollCallImport $rollCallImport): bool
    {
        return $rollCallImport->status === RollCallImportStatus::Completed;
    }

    public function update(User $user, RollCallImport $rollCallImport): bool
    {
        return $rollCallImport->status === RollCallImportStatus::AwaitingReview;
    }

    public function delete(User $user, RollCallImport $rollCallImport): bool
    {
        return true;
    }

    public function deleteAny(User $user): bool
    {
        return true;
    }
}
