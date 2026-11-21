<?php

namespace App\Policies;

use App\Enums\MaintenanceStatus;
use App\Models\MaintenanceRequest;
use App\Models\User;

class MaintenanceRequestPolicy
{
    /**
     * Can any authenticated user view the maintenance request list?
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Can the user view a single request? Admins and staff see
     * everything; regular users see only their own requests (the list
     * query scopes accordingly).
     */
    public function view(User $user, MaintenanceRequest $maintenanceRequest): bool
    {
        return $user->isAdmin() || $user->isStaff() || $this->isOwner($user, $maintenanceRequest);
    }

    /**
     * Anyone signed in can report a new maintenance problem.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Editing is allowed for admins and staff, and for the owner of a
     * request that is still open. Once work has started, only staff/admins.
     */
    public function update(User $user, MaintenanceRequest $maintenanceRequest): bool
    {
        return $user->isAdmin() || $user->isStaff()
            || ($this->isOwner($user, $maintenanceRequest) && $maintenanceRequest->status === MaintenanceStatus::Open);
    }

    /**
     * Deleting follows the same rule as editing: only while the
     * request is still open.
     */
    public function delete(User $user, MaintenanceRequest $maintenanceRequest): bool
    {
        return $user->isAdmin()
            || ($this->isOwner($user, $maintenanceRequest) && $maintenanceRequest->status === MaintenanceStatus::Open);
    }

    /**
     * The owner of a request is the user whose account it was
     * reported under (the `reported_by` column).
     */
    private function isOwner(User $user, MaintenanceRequest $maintenanceRequest): bool
    {
        return $user->id === $maintenanceRequest->reported_by;
    }
}
