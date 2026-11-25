<?php

use App\Actions\Bookings\ReviewBookingAction;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows staff and admins to decide pending bookings', function (string $role, BookingStatus $decision) {
    $reviewer = User::factory()->{$role}()->create();
    $booking = Booking::factory()->create(['status' => BookingStatus::Pending]);
    expect(app(ReviewBookingAction::class)->execute($reviewer, $booking->id, $decision, $booking->reviewFingerprint()))->toBeTrue();
    expect($booking->fresh()->status)->toBe($decision);
    expect($booking->fresh()->reviewed_by)->toBe($reviewer->id);
})->with(['staff', 'admin'])->with([BookingStatus::Approved, BookingStatus::Rejected]);

it('denies students from deciding bookings', function () {
    $booking = Booking::factory()->create(['status' => BookingStatus::Pending]);
    try {
        app(ReviewBookingAction::class)->execute(User::factory()->create(), $booking->id, BookingStatus::Approved, $booking->reviewFingerprint());
        $this->fail('Expected authorization failure');
    } catch (AuthorizationException $e) {
        expect($booking->fresh()->status)->toBe(BookingStatus::Pending);
    }
});

it('preserves the first decision and handles missing bookings', function () {
    $first = User::factory()->staff()->create();
    $second = User::factory()->admin()->create();
    $booking = Booking::factory()->create(['status' => BookingStatus::Pending]);
    $action = app(ReviewBookingAction::class);
    expect($action->execute($first, $booking->id, BookingStatus::Approved, $booking->reviewFingerprint()))->toBeTrue();
    expect($action->execute($second, $booking->id, BookingStatus::Rejected, $booking->reviewFingerprint()))->toBeFalse();
    expect($action->execute($second, 999999, BookingStatus::Rejected, ''))->toBeFalse();
    expect($booking->fresh()->status)->toBe(BookingStatus::Approved);
    expect($booking->fresh()->reviewed_by)->toBe($first->id);
});

it('rejects invalid decisions without changing bookings', function () {
    $booking = Booking::factory()->create(['status' => BookingStatus::Pending]);
    try {
        app(ReviewBookingAction::class)->execute(User::factory()->admin()->create(), $booking->id, BookingStatus::Cancelled, $booking->reviewFingerprint());
        $this->fail('Expected invalid decision');
    } catch (InvalidArgumentException $e) {
        expect($booking->fresh()->status)->toBe(BookingStatus::Pending);
    }
});

it('shows pending requests to reviewers and applies their decisions', function (string $role, string $method, string $status) {
    $student = User::factory()->create(['name' => 'Booking Student']);
    $reviewer = User::factory()->{$role}()->create();
    $facility = Facility::factory()->create(['name' => 'Review Room']);
    $start = now()->addDay()->setTime(10, 0);
    Livewire\Livewire::actingAs($student)->test('pages::bookings.index')
        ->set('form.facility_id', $facility->id)
        ->set('form.start_time', $start->format('Y-m-d\TH:i'))
        ->set('form.end_time', $start->copy()->addHour()->format('Y-m-d\TH:i'))
        ->set('form.purpose', 'Review my booking')->call('save')->assertHasNoErrors();
    $booking = Booking::where('user_id', $student->id)->firstOrFail();
    Livewire\Livewire::actingAs($reviewer)->test('pages::bookings.index')
        ->assertSee('Booking Student')->assertSee('Review Room')->assertSee('Review my booking')
        ->assertSee($start->format('d M Y, H:i'))
        ->call($method, $booking->id)->assertHasNoErrors()->assertDontSee('Review my booking');
    $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => $status, 'reviewed_by' => $reviewer->id]);
    Livewire\Livewire::actingAs($student)->test('pages::bookings.index')->assertSee(ucfirst($status));
})->with(['staff', 'admin'])->with([['approveBooking', 'approved'], ['rejectBooking', 'rejected']]);

it('prevents students from viewing and reviewing another booking', function () {
    $student = User::factory()->create();
    $booking = Booking::factory()->create(['purpose' => 'Other private request', 'status' => BookingStatus::Pending]);
    Livewire\Livewire::actingAs($student)->test('pages::bookings.index')->assertDontSee('Other private request')
        ->call('approveBooking', $booking->id)->assertForbidden();
    expect($booking->fresh()->status)->toBe(BookingStatus::Pending);
});

it('shows a message when a request was already decided or is missing', function () {
    $reviewer = User::factory()->staff()->create();
    $booking = Booking::factory()->create(['status' => BookingStatus::Approved]);
    Livewire\Livewire::actingAs($reviewer)->test('pages::bookings.index')
        ->call('rejectBooking', $booking->id)->assertSee('This request has changed or is no longer pending.')
        ->call('approveBooking', 999999)->assertSee('This request has changed or is no longer pending.');
    expect($booking->fresh()->status)->toBe(BookingStatus::Approved);
});

it('does not approve a booking changed after the reviewer opened it', function () {
    $reviewer = User::factory()->staff()->create();
    $booking = Booking::factory()->create(['status' => BookingStatus::Pending, 'purpose' => 'Original purpose']);
    $page = Livewire\Livewire::actingAs($reviewer)->test('pages::bookings.index')->assertSee('Original purpose');
    $booking->update(['purpose' => 'Changed purpose']);
    $page->call('approveBooking', $booking->id)->assertSee('This request has changed');
    expect($booking->fresh()->status)->toBe(BookingStatus::Pending);
});
