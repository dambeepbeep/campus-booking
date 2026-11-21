<?php

namespace App\Actions\Maintenance;

use App\Enums\MaintenanceStatus;
use App\Models\MaintenanceRequest;
use InvalidArgumentException;

class UpdateMaintenanceStatusAction
{
    /**
     * Change the status of a maintenance request.
     *
     * Only statuses defined by the MaintenanceStatus enum are
     * accepted: anything else throws, it cannot be smuggled into the
     * database. Resolving a request stamps `resolved_at`; reopening it
     * clears the timestamp again.
     */
    public function execute(MaintenanceRequest $maintenanceRequest, string $status): MaintenanceRequest
    {
        $enumStatus = MaintenanceStatus::tryFrom($status);

        if ($enumStatus === null) {
            $valid = implode(', ', array_map(
                fn (MaintenanceStatus $s) => $s->value,
                MaintenanceStatus::cases(),
            ));

            throw new InvalidArgumentException("Invalid maintenance status [{$status}]. Valid statuses: [{$valid}].");
        }

        $maintenanceRequest->status = $enumStatus;
        $maintenanceRequest->resolved_at = $enumStatus === MaintenanceStatus::Resolved ? now() : null;
        $maintenanceRequest->save();

        return $maintenanceRequest;
    }
}
