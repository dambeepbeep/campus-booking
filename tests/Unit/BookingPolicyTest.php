<?php

use App\Models\Booking;
use App\Models\User;
use App\Policies\BookingPolicy;
use Tests\TestCase;

uses(TestCase::class);

it('allows the owner to edit and delete a future pending booking', function () {
    $user = (new User)->forceFill(['id' => 1]);

    $booking = new Booking([
        'user_id' => 1,
        'status' => 'pending',
        'start_time' => now()->addDay(),
    ]);

    $policy = new BookingPolicy;

    expect($policy->update($user, $booking))->toBeTrue();
    expect($policy->delete($user, $booking))->toBeTrue();
});

it('denies editing and deletion by another user', function () {
    $user = (new User)->forceFill(['id' => 2]);

    $booking = new Booking([
        'user_id' => 1,
        'status' => 'pending',
        'start_time' => now()->addDay(),
    ]);

    $policy = new BookingPolicy;

    expect($policy->update($user, $booking))->toBeFalse();
    expect($policy->delete($user, $booking))->toBeFalse();
});

it('denies changes to non-pending bookings', function (string $status) {
    $user = (new User)->forceFill(['id' => 1]);

    $booking = new Booking([
        'user_id' => 1,
        'status' => $status,
        'start_time' => now()->addDay(),
    ]);

    $policy = new BookingPolicy;

    expect($policy->update($user, $booking))->toBeFalse();
    expect($policy->delete($user, $booking))->toBeFalse();
})->with(['approved', 'rejected', 'cancelled']);

it('denies changes after a booking has started', function () {
    $user = (new User)->forceFill(['id' => 1]);

    $booking = new Booking([
        'user_id' => 1,
        'status' => 'pending',
        'start_time' => now()->subHour(),
    ]);

    $policy = new BookingPolicy;

    expect($policy->update($user, $booking))->toBeFalse();
    expect($policy->delete($user, $booking))->toBeFalse();
});
