<?php

use App\Actions\Bookings\CreateBookingAction;
use App\Actions\Bookings\DeleteBookingAction;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('assigns booking ownership and status on the server', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $facility = Facility::factory()->create();

    $start = now()->addDay();

    $booking = (new CreateBookingAction)->execute($user, [
        'facility_id' => $facility->id,
        'start_time' => $start->toDateTimeString(),
        'end_time' => $start->copy()->addHour()->toDateTimeString(),
        'purpose' => 'Study session',

        // Attempts to override server-controlled values:
        'user_id' => $otherUser->id,
        'status' => 'approved',
    ]);

    expect($booking->user_id)->toBe($user->id);
    expect($booking->status)->toBe(BookingStatus::Pending);
});

it('allows a booking immediately after another booking ends', function () {
    $user = User::factory()->create();
    $facility = Facility::factory()->create();

    $start = now()->addDay()->setTime(10, 0);
    $end = $start->copy()->addHour();

    Booking::factory()->create([
        'user_id' => $user->id,
        'facility_id' => $facility->id,
        'start_time' => $start,
        'end_time' => $end,
        'status' => 'approved',
    ]);

    $booking = (new CreateBookingAction)->execute($user, [
        'facility_id' => $facility->id,
        'start_time' => $end->toDateTimeString(),
        'end_time' => $end->copy()->addHour()->toDateTimeString(),
        'purpose' => 'Following session',
    ]);

    expect($booking->exists)->toBeTrue();

    $this->assertDatabaseCount('bookings', 2);
});

it('blocks unauthorized deletion through the action itself', function () {
    $user = User::factory()->create();

    $booking = Booking::factory()->create([
        'user_id' => User::factory()->create()->id,
        'status' => 'pending',
    ]);

    expect(
        fn () => (new DeleteBookingAction)->execute($user, $booking)
    )->toThrow(AuthorizationException::class);

    $this->assertDatabaseHas('bookings', [
        'id' => $booking->id,
    ]);
});
