<?php

use App\Actions\Facilities\CreateFacility;
use App\Actions\Facilities\DeleteFacility;
use App\Actions\Facilities\ToggleFacilityStatus;
use App\Actions\Facilities\UpdateFacility;
use App\Livewire\Forms\FacilityForm;
use App\Models\Category;
use App\Models\Facility;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Facilities')] class extends Component
{
    public FacilityForm $form;

    public string $search = '';

    public string $categoryFilter = '';

    public string $statusFilter = '';

    public bool $showModal = false;

    public bool $isEditing = false;

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    /**
     * @return Collection<int, Category>
     */
    #[Computed]
    public function categories(): Collection
    {
        return Category::query()->orderBy('name')->get();
    }

    /**
     * @return Collection<int, Facility>
     */
    #[Computed]
    public function facilities(): Collection
    {
        return Facility::query()
            ->with('category')
            ->when($this->search !== '', function ($query) {
                $query->where(function ($subQuery) {
                    $subQuery->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('location', 'like', '%'.$this->search.'%')
                        ->orWhere('description', 'like', '%'.$this->search.'%');
                });
            })
            ->when($this->categoryFilter !== '', function ($query) {
                $query->where('category_id', (int) $this->categoryFilter);
            })
            ->when($this->statusFilter !== '', function ($query) {
                $query->where('is_active', $this->statusFilter === 'active');
            })
            ->orderBy('name')
            ->get();
    }

    public function openCreateModal(): void
    {
        $this->authorize('create', Facility::class);

        $this->resetMessages();
        $this->form->reset();
        $this->form->facility = null;
        $this->form->is_active = true;
        $this->form->capacity = 1;
        $this->isEditing = false;
        $this->showModal = true;
    }

    public function openEditModal(int $facilityId): void
    {
        $facility = Facility::findOrFail($facilityId);
        $this->authorize('update', $facility);

        $this->resetMessages();
        $this->form->reset();
        $this->form->setFacility($facility);
        $this->isEditing = true;
        $this->showModal = true;
    }

    public function save(CreateFacility $createFacility, UpdateFacility $updateFacility): void
    {
        $this->resetMessages();

        if ($this->isEditing && $this->form->facility) {
            $this->authorize('update', $this->form->facility);
            $validated = $this->form->validate();
            $updateFacility->handle($this->form->facility, $validated);
            $this->statusMessage = 'Facility updated successfully.';
        } else {
            $this->authorize('create', Facility::class);
            $validated = $this->form->validate();
            $createFacility->handle($validated);
            $this->statusMessage = 'Facility created successfully.';
        }

        $this->showModal = false;
        $this->form->reset();
        unset($this->facilities);
    }

    public function toggleStatus(int $facilityId, ToggleFacilityStatus $toggleFacilityStatus): void
    {
        $this->resetMessages();

        $facility = Facility::findOrFail($facilityId);
        $this->authorize('toggleStatus', $facility);

        $updated = $toggleFacilityStatus->handle($facility);
        $this->statusMessage = $updated->is_active
            ? "Facility '{$updated->name}' is now active."
            : "Facility '{$updated->name}' has been deactivated.";

        unset($this->facilities);
    }

    public function delete(int $facilityId, DeleteFacility $deleteFacility): void
    {
        $this->resetMessages();

        $facility = Facility::findOrFail($facilityId);
        $this->authorize('delete', $facility);

        try {
            $deleteFacility->handle($facility);
            $this->statusMessage = 'Facility deleted successfully.';
            unset($this->facilities);
        } catch (\RuntimeException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    private function resetMessages(): void
    {
        $this->statusMessage = null;
        $this->errorMessage = null;
    }
};
?>

<div class="mx-auto max-w-6xl space-y-6 py-4">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <flux:heading size="xl">Facilities</flux:heading>
            <flux:text class="mt-1">Browse and manage campus rooms, labs, halls, and sports venues.</flux:text>
        </div>

        @can('create', \App\Models\Facility::class)
            <flux:button variant="primary" icon="plus" wire:click="openCreateModal">
                Add Facility
            </flux:button>
        @endcan
    </div>

    @if ($statusMessage)
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
            {{ $statusMessage }}
        </div>
    @endif

    @if ($errorMessage)
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-800 dark:bg-red-950/50 dark:text-red-300">
            {{ $errorMessage }}
        </div>
    @endif

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <flux:input
            wire:model.live.debounce.300ms="search"
            icon="magnifying-glass"
            placeholder="Search name or location..."
        />

        <flux:select wire:model.live="categoryFilter">
            <option value="">All Categories</option>
            @foreach ($this->categories as $category)
                <option value="{{ $category->id }}">{{ $category->name }}</option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="statusFilter">
            <option value="">All Statuses</option>
            <option value="active">Active Only</option>
            <option value="inactive">Inactive Only</option>
        </flux:select>
    </div>

    <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-800/60">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Facility</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Category</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Location</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Capacity</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Status</th>
                        @if (auth()->user()?->isAdmin())
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($this->facilities as $facility)
                        <tr wire:key="facility-{{ $facility->id }}" class="hover:bg-zinc-50/70 dark:hover:bg-zinc-800/40">
                            <td class="px-4 py-3 text-sm">
                                <div class="font-medium text-zinc-900 dark:text-zinc-100">{{ $facility->name }}</div>
                                @if ($facility->description)
                                    <div class="line-clamp-1 text-xs text-zinc-500 dark:text-zinc-400">{{ $facility->description }}</div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-sm text-zinc-600 dark:text-zinc-300">
                                {{ $facility->category?->name ?? 'Uncategorized' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-sm text-zinc-600 dark:text-zinc-300">
                                {{ $facility->location }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-sm text-zinc-600 dark:text-zinc-300">
                                {{ $facility->capacity }} pax
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-sm">
                                @if ($facility->is_active)
                                    <flux:badge size="sm" color="green">Active</flux:badge>
                                @else
                                    <flux:badge size="sm" color="red">Inactive</flux:badge>
                                @endif
                            </td>
                            @if (auth()->user()?->isAdmin())
                                <td class="whitespace-nowrap px-4 py-3 text-right text-sm">
                                    <flux:dropdown position="bottom" align="end">
                                        <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" aria-label="Actions for {{ $facility->name }}" />
                                        <flux:menu>
                                        @can('toggleStatus', $facility)
                                            <flux:menu.item wire:click="toggleStatus({{ $facility->id }})">
                                                {{ $facility->is_active ? 'Deactivate' : 'Activate' }}
                                            </flux:menu.item>
                                        @endcan

                                        @can('update', $facility)
                                            <flux:menu.item icon="pencil-square" wire:click="openEditModal({{ $facility->id }})">
                                                Edit
                                            </flux:menu.item>
                                        @endcan

                                        @can('delete', $facility)
                                            <flux:menu.item
                                                icon="trash"
                                                wire:click="delete({{ $facility->id }})"
                                                wire:confirm="Are you sure you want to delete this facility?"
                                            >
                                                Delete
                                            </flux:menu.item>
                                        @endcan
                                        </flux:menu>
                                    </flux:dropdown>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
                                No facilities found matching your filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <flux:modal wire:model="showModal" class="md:w-lg">
        <form wire:submit="save" class="space-y-4">
            <div>
                <flux:heading size="lg">
                    {{ $isEditing ? 'Edit Facility' : 'Add New Facility' }}
                </flux:heading>
                <flux:text class="mt-1">
                    {{ $isEditing ? 'Modify the details and availability of this facility.' : 'Register a new bookable facility on campus.' }}
                </flux:text>
            </div>

            <flux:select wire:model="form.category_id" label="Category" required>
                <option value="">Select a category...</option>
                @foreach ($this->categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </flux:select>

            <flux:input
                wire:model="form.name"
                label="Facility Name"
                placeholder="e.g., Main Auditorium, Computer Lab 2"
                required
            />

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <flux:input
                    wire:model="form.location"
                    label="Location"
                    placeholder="e.g., Block A, Level 2"
                    required
                />

                <flux:input
                    wire:model="form.capacity"
                    type="number"
                    min="1"
                    label="Capacity (pax)"
                    required
                />
            </div>

            <flux:textarea
                wire:model="form.description"
                label="Description"
                placeholder="Equipment available, room rules, or notes..."
                rows="3"
            />

            <flux:checkbox
                wire:model="form.is_active"
                label="Active (available for bookings)"
            />

            <div class="flex justify-end gap-2 pt-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showModal', false)">
                    Cancel
                </flux:button>
                <flux:button type="submit" variant="primary">
                    {{ $isEditing ? 'Save Changes' : 'Create Facility' }}
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>
