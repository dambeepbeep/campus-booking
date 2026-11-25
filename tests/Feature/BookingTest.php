<?php

use App\Models\Booking;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('redirects guests to login', function () {
    $this->get(route('bookings.index'))
        ->assertRedirect(route('login'));
});

it('requires booking details before saving', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::bookings.index')
        ->call('save')
        ->assertHasErrors([
            'form.facility_id' => 'required',
            'form.start_time' => 'required',
            'form.end_time' => 'required',
            'form.purpose' => 'required',
        ]);

    $this->assertDatabaseCount('bookings', 0);
});

it('creates a pending booking for the logged-in user', function () {
    $user = User::factory()->create();
    $facility = Facility::factory()->create();

    $start = now()->addDay()->setTime(10, 0);
    $end = $start->copy()->addHour();

    Livewire::actingAs($user)
        ->test('pages::bookings.index')
        ->set('form.facility_id', $facility->id)
        ->set('form.start_time', $start->format('Y-m-d\TH:i'))
        ->set('form.end_time', $end->format('Y-m-d\TH:i'))
        ->set('form.purpose', 'Group study session')
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseCount('bookings', 1);

    $this->assertDatabaseHas('bookings', [
        'user_id' => $user->id,
        'facility_id' => $facility->id,
        'start_time' => $start->toDateTimeString(),
        'end_time' => $end->toDateTimeString(),
        'purpose' => 'Group study session',
        'status' => 'pending',
    ]);
});
it('rejects an overlapping booking', function () {
    $user = User::factory()->create();
    $facility = Facility::factory()->create();

    $start = now()->addDay()->setTime(10, 0);
    $end = $start->copy()->addHours(2);

    Booking::factory()->create([
        'user_id' => $user->id,
        'facility_id' => $facility->id,
        'start_time' => $start,
        'end_time' => $end,
        'status' => 'pending',
    ]);

    Livewire::actingAs($user)
        ->test('pages::bookings.index')
        ->set('form.facility_id', $facility->id)
        ->set('form.start_time', $start->copy()->addHour()->format('Y-m-d\TH:i'))
        ->set('form.end_time', $end->copy()->addHour()->format('Y-m-d\TH:i'))
        ->set('form.purpose', 'Overlapping session')
        ->call('save')
        ->assertHasErrors(['form.start_time']);

    $this->assertDatabaseCount('bookings', 1);
});

it('shows only the logged-in users bookings', function () {
    $user = User::factory()->create();

    Booking::factory()->create([
        'user_id' => $user->id,
        'purpose' => 'My private study session',
    ]);

    Booking::factory()->create([
        'user_id' => User::factory()->create()->id,
        'purpose' => 'Another users private session',
    ]);

    Livewire::actingAs($user)
        ->test('pages::bookings.index')
        ->assertSee('My private study session')
        ->assertDontSee('Another users private session');
});

it('shows a student pending booking to staff and admins for review', function () {
    $student = User::factory()->create();
    $facility = Facility::factory()->create();
    $start = now()->addDay()->setTime(10, 0);

    Livewire::actingAs($student)
        ->test('pages::bookings.index')
        ->set('form.facility_id', $facility->id)
        ->set('form.start_time', $start->format('Y-m-d\TH:i'))
        ->set('form.end_time', $start->copy()->addHour()->format('Y-m-d\TH:i'))
        ->set('form.purpose', 'Student booking for review')
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('bookings', ['user_id' => $student->id, 'status' => 'pending']);

    foreach ([User::factory()->staff()->create(), User::factory()->admin()->create()] as $reviewer) {
        Livewire::actingAs($reviewer)
            ->test('pages::bookings.index')
            ->assertSee('Student booking for review');
    }
});

it('blocks access to another users booking', function (string $method) {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $booking = Booking::factory()->create([
        'user_id' => $otherUser->id,
        'purpose' => 'Protected booking',
    ]);

    Livewire::actingAs($user)
        ->test('pages::bookings.index')
        ->call($method, $booking->id)
        ->assertStatus(404);

    $this->assertDatabaseHas('bookings', [
        'id' => $booking->id,
        'user_id' => $otherUser->id,
        'purpose' => 'Protected booking',
    ]);
})->with(['edit', 'delete']);

it('updates an owned pending booking without duplicating it', function () {
    $user = User::factory()->create();

    $booking = Booking::factory()->create([
        'user_id' => $user->id,
        'status' => 'pending',
        'purpose' => 'Original purpose',
    ]);

    Livewire::actingAs($user)
        ->test('pages::bookings.index')
        ->call('edit', $booking->id)
        ->assertSet('editingBookingId', $booking->id)
        ->set('form.purpose', 'Updated purpose')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('editingBookingId', null);

    $this->assertDatabaseCount('bookings', 1);

    $this->assertDatabaseHas('bookings', [
        'id' => $booking->id,
        'user_id' => $user->id,
        'purpose' => 'Updated purpose',
        'status' => 'pending',
    ]);
});

it('deletes an owned pending booking', function () {
    $user = User::factory()->create();

    $booking = Booking::factory()->create([
        'user_id' => $user->id,
        'status' => 'pending',
    ]);

    Livewire::actingAs($user)
        ->test('pages::bookings.index')
        ->call('delete', $booking->id)
        ->assertHasNoErrors();

    $this->assertDatabaseMissing('bookings', [
        'id' => $booking->id,
    ]);
});

it('rejects an end time before the start time', function () {
    $user = User::factory()->create();
    $facility = Facility::factory()->create();

    $start = now()->addDay()->setTime(10, 0);
    $end = $start->copy()->subHour();

    Livewire::actingAs($user)
        ->test('pages::bookings.index')
        ->set('form.facility_id', $facility->id)
        ->set('form.start_time', $start->format('Y-m-d\TH:i'))
        ->set('form.end_time', $end->format('Y-m-d\TH:i'))
        ->set('form.purpose', 'Invalid time session')
        ->call('save')
        ->assertHasErrors(['form.end_time' => 'after']);

    $this->assertDatabaseCount('bookings', 0);
});
