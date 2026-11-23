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
    #[Locked]
    public ?int $editingBookingId = null;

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

<div class="space-y-6">
    <div>
        <flux:heading size="xl">My Bookings</flux:heading>
        <flux:text>Your campus facility booking requests.</flux:text>
    </div>

    @if (session()->has('booking-success'))
        <flux:text role="status">
            {{ session('booking-success') }}
        </flux:text>
    @endif

    <form
        wire:submit="save"
        class="space-y-4 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700"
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

    <div class="space-y-4">
        @forelse ($this->bookings as $booking)
            <div
                wire:key="booking-{{ $booking->id }}"
                class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700"
            >
                <flux:heading>
                    {{ $booking->facility->name }}
                </flux:heading>

                <flux:text>
                    {{ $booking->start_time->format('d M Y, H:i') }}
                    to
                    {{ $booking->end_time->format('d M Y, H:i') }}
                </flux:text>

                <flux:text>
                    Purpose: {{ $booking->purpose }}
                </flux:text>

                <flux:text>
                    Status: {{ ucfirst($booking->status->value) }}
                </flux:text>
                @can('update', $booking)
                    <flux:button
                        type="button"
                        wire:click="edit({{ $booking->id }})"
                        class="mt-3"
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
                        class="mt-3"
                    >
                        Delete
                    </flux:button>
                @endcan
            </div>
        @empty
            <flux:text>
                No bookings match your search or filters.
            </flux:text>
        @endforelse
    </div>

    {{ $this->bookings->links() }}
</div>