<?php

namespace App\Policies;

use App\Enums\MaintenanceStatus;
use App\Models\MaintenanceRequest;
use App\Models\User;

class MaintenanceRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(
        User $user,
        MaintenanceRequest $maintenanceRequest
    ): bool {
        return $user->isAdmin()
            || $user->isStaff()
            || $user->id === $maintenanceRequest->reported_by;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(
        User $user,
        MaintenanceRequest $maintenanceRequest
    ): bool {
        return $user->isAdmin()
            || $user->isStaff()
            || (
                $user->id === $maintenanceRequest->reported_by
                && $maintenanceRequest->status === MaintenanceStatus::Open
            );
    }

    public function delete(
        User $user,
        MaintenanceRequest $maintenanceRequest
    ): bool {
        return $user->isAdmin()
            || (
                $user->id === $maintenanceRequest->reported_by
                && $maintenanceRequest->status === MaintenanceStatus::Open
            );
    }

    public function restore(
        User $user,
        MaintenanceRequest $maintenanceRequest
    ): bool {
        return false;
    }

    public function forceDelete(
        User $user,
        MaintenanceRequest $maintenanceRequest
    ): bool {
        return false;
    }
}
