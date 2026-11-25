<?php

use App\Models\MaintenanceRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('adds readable maintenance examples without duplicates or overwriting existing reports', function () {
    $this->seed();

    expect(MaintenanceRequest::count())->toBe(3);
    $this->assertDatabaseHas('maintenance_requests', ['title' => 'Projector will not turn on', 'status' => 'open']);
    $this->assertDatabaseHas('maintenance_requests', ['title' => 'Air conditioner is not cooling', 'status' => 'in_progress']);
    $this->assertDatabaseHas('maintenance_requests', ['title' => 'Loose door handle', 'status' => 'resolved']);

    $report = MaintenanceRequest::where('title', 'Projector will not turn on')->firstOrFail();
    $report->update(['description' => 'Updated by a user']);
    $this->seed();

    expect(MaintenanceRequest::count())->toBe(3);
    expect($report->fresh()->description)->toBe('Updated by a user');
});
