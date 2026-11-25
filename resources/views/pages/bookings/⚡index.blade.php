<?php

use App\Models\Booking;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use App\Actions\Bookings\CreateBookingAction;
use App\Livewire\Forms\BookingForm;
use App\Models\Facility;
use Illuminate\Validation\ValidationException;
use App\Actions\Bookings\UpdateBookingAction;
use Livewire\Attributes\Locked;
use App\Actions\Bookings\DeleteBookingAction;
use App\Actions\Bookings\ReviewBookingAction;
use App\Enums\BookingStatus;

new #[Title('My Bookings')] class extends Component
{
    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }
    use WithPagination;

    public BookingForm $form;
    public string $search = '';

    public string $statusFilter = '';
    public ?string $reviewMessage = null;
    #[Locked]
    public array $reviewSnapshots = [];
    #[Locked]
    public ?int $editingBookingId = null;

    #[Computed]
    public function pendingRequests()
    {
        Gate::authorize('review', Booking::class);

        $bookings = Booking::query()->with(['user', 'facility'])
            ->where('status', BookingStatus::Pending->value)->orderBy('start_time')->get();
        $this->reviewSnapshots = $bookings->mapWithKeys(fn ($booking) => [$booking->id => $booking->reviewFingerprint()])->all();

        return $bookings;
    }

    public function approveBooking(int $bookingId, ReviewBookingAction $action): void
    {
        $this->reviewBooking($bookingId, BookingStatus::Approved, $action);
    }

    public function rejectBooking(int $bookingId, ReviewBookingAction $action): void
    {
        $this->reviewBooking($bookingId, BookingStatus::Rejected, $action);
    }

    private function reviewBooking(int $bookingId, BookingStatus $decision, ReviewBookingAction $action): void
    {
        $updated = $action->execute(Auth::user(), $bookingId, $decision, $this->reviewSnapshots[$bookingId] ?? '');
        $this->reviewMessage = $updated ? 'Booking '.$decision->value.'.' : 'This request has changed or is no longer pending. Please review the current details.';
        unset($this->pendingRequests, $this->bookings);
    }

    #[Computed]
    public function facilities()
    {
        return Facility::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    public function edit(int $bookingId): void
    {
        $booking = Auth::user()
            ->bookings()
            ->findOrFail($bookingId);

        Gate::authorize('update', $booking);

        $this->resetValidation();

        $this->editingBookingId = $booking->id;

        $this->form->fill([
            'facility_id' => $booking->facility_id,
            'start_time' => $booking->start_time->format('Y-m-d\TH:i'),
            'end_time' => $booking->end_time->format('Y-m-d\TH:i'),
            'purpose' => $booking->purpose,
        ]);
    }

    public function cancelEditing(): void
    {
        $this->editingBookingId = null;
        $this->form->reset();
        $this->resetValidation();
    }

    public function save(
        CreateBookingAction $createAction,
        UpdateBookingAction $updateAction
    ): void {
        $booking = null;

        if ($this->editingBookingId !== null) {
            $booking = Auth::user()
                ->bookings()
                ->findOrFail($this->editingBookingId);

            Gate::authorize('update', $booking);
        } else {
            Gate::authorize('create', Booking::class);
        }

        $validated = $this->form->validateForSubmission();

        try {
            if ($booking !== null) {
                $updateAction->execute(Auth::user(), $booking, $validated);
            } else {
                $createAction->execute(Auth::user(), $validated);
            }
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError('form.'.$field, $message);
                }
            }

            return;
        }

        $message = $booking !== null
            ? 'Booking updated successfully.'
            : 'Booking submitted successfully.';

        $this->cancelEditing();
        $this->resetPage();

        unset($this->bookings);

        session()->flash('booking-success', $message);
    }

    public function delete(
        int $bookingId,
        DeleteBookingAction $action
    ): void {
        $booking = Auth::user()
            ->bookings()
            ->findOrFail($bookingId);

        Gate::authorize('delete', $booking);

        $action->execute(Auth::user(), $booking);

        if ($this->editingBookingId === $bookingId) {
            $this->cancelEditing();
        }

        $this->resetPage();

        unset($this->bookings);

        session()->flash('booking-success', 'Booking deleted successfully.');
    }

    #[Computed]
    public function bookings()
    {
        Gate::authorize('viewAny', Booking::class);

        $search = trim($this->search);

        return Booking::query()
            ->where('user_id', Auth::id())
            ->with('facility')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($matches) use ($search) {
                    $matches->where('purpose', 'like', '%'.$search.'%')
                        ->orWhereHas('facility', function ($facility) use ($search) {
                            $facility->where('name', 'like', '%'.$search.'%');
                        });
                });
            })
            ->when($this->statusFilter !== '', function ($query) {
                $query->where('status', $this->statusFilter);
            })
            ->orderByDesc('start_time')
            ->paginate(10);
    }
};
?>

<div class="mx-auto max-w-6xl space-y-6 py-4">
    <div>
        <flux:heading size="xl">My bookings</flux:heading>
        <flux:text class="mt-2">Book a campus facility and keep track of your requests.</flux:text>
    </div>

    @can('review', \App\Models\Booking::class)
        <section class="space-y-4 rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:heading size="lg">Pending requests</flux:heading>
            @if ($reviewMessage)
                <flux:text role="status">{{ $reviewMessage }}</flux:text>
            @endif
            @forelse ($this->pendingRequests as $request)
                <article wire:key="review-{{ $request->id }}" class="flex flex-col gap-4 border-t border-zinc-100 py-4 sm:flex-row sm:items-start sm:justify-between dark:border-zinc-800">
                    <div class="space-y-1">
                        <flux:heading>{{ $request->facility?->name ?? 'Facility unavailable' }}</flux:heading>
                        <flux:text>Requested by {{ $request->user?->name ?? 'User unavailable' }}</flux:text>
                        <flux:text>{{ $request->start_time->format('d M Y, H:i') }} – {{ $request->end_time->format('d M Y, H:i') }} UTC</flux:text>
                        <flux:text class="break-words">{{ $request->purpose }}</flux:text>
                    </div>
                    <div class="flex gap-2">
                        <flux:button size="sm" variant="primary" wire:click="approveBooking({{ $request->id }})" wire:loading.attr="disabled" wire:target="approveBooking,rejectBooking">Approve</flux:button>
                        <flux:button size="sm" variant="danger" wire:click="rejectBooking({{ $request->id }})" wire:loading.attr="disabled" wire:target="approveBooking,rejectBooking">Reject</flux:button>
                    </div>
                </article>
            @empty
                <flux:text>No pending requests.</flux:text>
            @endforelse
        </section>
    @endcan

    @if (session()->has('booking-success'))
        <flux:text role="status">
            {{ session('booking-success') }}
        </flux:text>
    @endif

    <form
        wire:submit="save"
        class="space-y-4 rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900"
    >
        <flux:heading size="lg">
            {{ $editingBookingId !== null ? 'Edit Booking' : 'Create Booking' }}
        </flux:heading>

        <flux:select
            wire:model="form.facility_id"
            label="Facility"
        >
            <option value="">Choose a facility</option>

            @foreach ($this->facilities as $facility)
                <option value="{{ $facility->id }}">
                    {{ $facility->name }}
                </option>
            @endforeach
        </flux:select>

        <div class="grid gap-4 sm:grid-cols-2">
            <flux:input
                wire:model="form.start_time"
                type="datetime-local"
                label="Start time (UTC)"
            />

            <flux:input
                wire:model="form.end_time"
                type="datetime-local"
                label="End time (UTC)"
            />
        </div>

        <flux:textarea
            wire:model="form.purpose"
            label="Purpose"
            placeholder="What will you use the facility for?"
            maxlength="255"
            rows="3"
        />

        <flux:button
            type="submit"
            variant="primary"
            wire:loading.attr="disabled"
            wire:target="save"
        >
            {{ $editingBookingId !== null ? 'Save Changes' : 'Submit Booking' }}
        </flux:button>

        @if ($editingBookingId !== null)
            <flux:button
                type="button"
                wire:click="cancelEditing"
            >
                Cancel Editing
            </flux:button>
        @endif
    </form>

    <div class="grid gap-4 sm:grid-cols-2">
        <flux:input
            wire:model.live.debounce.300ms="search"
            label="Search bookings"
            placeholder="Search facility or purpose"
            type="search"
        />

        <flux:select
            wire:model.live="statusFilter"
            label="Status"
        >
            <option value="">All statuses</option>
            <option value="pending">Pending</option>
            <option value="approved">Approved</option>
            <option value="rejected">Rejected</option>
            <option value="cancelled">Cancelled</option>
        </flux:select>
    </div>

    <div>
        <flux:heading size="lg" class="mb-4">Your bookings</flux:heading>
        <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        @forelse ($this->bookings as $booking)
            <article
                wire:key="booking-{{ $booking->id }}"
                class="flex flex-col gap-4 border-b border-zinc-100 p-5 last:border-b-0 sm:flex-row sm:items-start sm:justify-between dark:border-zinc-800"
            >
                <div class="min-w-0 space-y-2">
                    <div class="flex flex-wrap items-center gap-3">
                        <flux:heading>{{ $booking->facility->name }}</flux:heading>
                        <flux:badge size="sm" :color="match ($booking->status->value) { 'approved' => 'green', 'pending' => 'amber', 'rejected' => 'red', default => 'zinc' }">{{ ucfirst($booking->status->value) }}</flux:badge>
                    </div>
                    <flux:text>{{ $booking->start_time->format('d M Y, H:i') }} – {{ $booking->end_time->format('d M Y, H:i') }} UTC</flux:text>
                    <flux:text class="break-words">{{ $booking->purpose }}</flux:text>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                @can('update', $booking)
                    <flux:button
                        type="button"
                        wire:click="edit({{ $booking->id }})"
                        size="sm"
                    >
                        Edit
                    </flux:button>
                @endcan

                @can('delete', $booking)
                    <flux:button
                        type="button"
                        variant="danger"
                        wire:click="delete({{ $booking->id }})"
                        wire:confirm="Delete this booking? This cannot be undone."
                        wire:loading.attr="disabled"
                        wire:target="delete"
                        size="sm"
                    >
                        Delete
                    </flux:button>
                @endcan
                </div>
            </article>
        @empty
            <div class="p-6"><flux:text>No bookings match your search or filters. Try changing your search or create a booking above.</flux:text></div>
        @endforelse
        </div>
    </div>

    {{ $this->bookings->links() }}
</div>
