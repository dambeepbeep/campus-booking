<?php

namespace App\Actions\Maintenance;

use App\Enums\MaintenanceStatus;
use App\Models\MaintenanceRequest;
use App\Models\User;

class CreateMaintenanceRequestAction
{
    /**
     * Create a new maintenance request.
     *
     * The owner (`reported_by`) and the initial status are forced
     * server-side so that clients cannot spoof them through the
     * payload: the reporter is the signed-in user, and a new request
     * always starts out open.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(User $user, array $data): MaintenanceRequest
    {
        $data['reported_by'] = $user->id;
        $data['status'] = MaintenanceStatus::Open;

        return MaintenanceRequest::create($data);
    }
}
