<?php

use App\Enums\MaintenanceStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Facility;
use App\Models\MaintenanceRequest;
use App\Models\User;
use App\Policies\CategoryPolicy;
use App\Policies\FacilityPolicy;
use App\Policies\MaintenanceRequestPolicy;
use Tests\TestCase;

uses(TestCase::class);

it('allows admins to manage facilities and categories', function () {
    $admin = (new User)->forceFill([
        'id' => 1,
        'role' => UserRole::Admin,
    ]);

    $facilityPolicy = new FacilityPolicy;
    $categoryPolicy = new CategoryPolicy;

    expect($facilityPolicy->create($admin))->toBeTrue();
    expect($facilityPolicy->update($admin, new Facility))->toBeTrue();
    expect($facilityPolicy->delete($admin, new Facility))->toBeTrue();

    expect($categoryPolicy->create($admin))->toBeTrue();
    expect($categoryPolicy->update($admin, new Category))->toBeTrue();
    expect($categoryPolicy->delete($admin, new Category))->toBeTrue();
});

it('does not allow students to manage facilities or categories', function () {
    $student = (new User)->forceFill([
        'id' => 1,
        'role' => UserRole::User,
    ]);

    $facilityPolicy = new FacilityPolicy;
    $categoryPolicy = new CategoryPolicy;

    expect($facilityPolicy->create($student))->toBeFalse();
    expect($facilityPolicy->update($student, new Facility))->toBeFalse();
    expect($facilityPolicy->delete($student, new Facility))->toBeFalse();

    expect($categoryPolicy->create($student))->toBeFalse();
    expect($categoryPolicy->update($student, new Category))->toBeFalse();
    expect($categoryPolicy->delete($student, new Category))->toBeFalse();
});

it('allows students to create maintenance reports', function () {
    $student = (new User)->forceFill([
        'id' => 1,
        'role' => UserRole::User,
    ]);

    $policy = new MaintenanceRequestPolicy;

    expect($policy->create($student))->toBeTrue();
});

it('allows staff to update maintenance reports', function () {
    $staff = (new User)->forceFill([
        'id' => 1,
        'role' => UserRole::Staff,
    ]);

    $request = new MaintenanceRequest([
        'reported_by' => 99,
        'status' => MaintenanceStatus::Open,
    ]);

    $policy = new MaintenanceRequestPolicy;

    expect($policy->update($staff, $request))->toBeTrue();
});

it('allows the reporter to update an open maintenance report', function () {
    $student = (new User)->forceFill([
        'id' => 1,
        'role' => UserRole::User,
    ]);

    $request = new MaintenanceRequest([
        'reported_by' => 1,
        'status' => MaintenanceStatus::Open,
    ]);

    $policy = new MaintenanceRequestPolicy;

    expect($policy->update($student, $request))->toBeTrue();
});

it('does not allow another student to update someone else maintenance report', function () {
    $student = (new User)->forceFill([
        'id' => 2,
        'role' => UserRole::User,
    ]);

    $request = new MaintenanceRequest([
        'reported_by' => 1,
        'status' => MaintenanceStatus::Open,
    ]);

    $policy = new MaintenanceRequestPolicy;

    expect($policy->view($student, $request))->toBeFalse();
    expect($policy->update($student, $request))->toBeFalse();
    expect($policy->delete($student, $request))->toBeFalse();
});

it('does not allow students to edit resolved maintenance reports', function () {
    $student = (new User)->forceFill([
        'id' => 1,
        'role' => UserRole::User,
    ]);

    $request = new MaintenanceRequest([
        'reported_by' => 1,
        'status' => MaintenanceStatus::Resolved,
    ]);

    $policy = new MaintenanceRequestPolicy;

    expect($policy->update($student, $request))->toBeFalse();
    expect($policy->delete($student, $request))->toBeFalse();
});
