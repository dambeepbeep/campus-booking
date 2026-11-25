<?php

use App\Actions\Maintenance\CreateMaintenanceRequestAction;
use App\Actions\Maintenance\UpdateMaintenanceStatusAction;
use App\Enums\MaintenancePriority;
use App\Enums\MaintenanceStatus;
use App\Http\Requests\StoreMaintenanceRequestRequest;
use App\Models\Facility;
use App\Models\MaintenanceRequest;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

new class extends Component
{
    use Livewire\WithPagination;

    // -- List state ----------------------------------------------------------------

    public string $search = '';

    public string $statusFilter = 'all';

    // -- Create form state ---------------------------------------------------------

    public ?int $facility_id = null;

    public string $title = '';

    public string $description = '';

    public string $priority = '';

    // -- Edit modal state ------------------------------------------------------------

    public ?int $editingId = null;

    // -- Lifecycle -----------------------------------------------------------------------

    public function updated(string $name, $value = null): void
    {
        // When the search or status filter changes, restart the list on page one.
        if (in_array($name, ['search', 'statusFilter'], true)) {
            $this->resetPage();
        }
    }

    // -- List query -------------------------------------------------------------------------

    protected function queryRequests()
    {
        return MaintenanceRequest::query()
            ->with(['facility', 'reporter'])
            ->when($this->search !== '', fn ($query) => $query->where('title', 'like', "%{$this->search}%"))
            ->when($this->statusFilter !== 'all', fn ($query) => $query->where('status', $this->statusFilter))
            // Regular users only ever see their own requests; everyone else sees all.
            ->when(! $this->canViewAll(), fn ($query) => $query->where('reported_by', auth()->id()))
            ->latest('created_at');
    }

    // -- Form data helpers ----------------------------------------------------------------------

    public function facilities(): array
    {
        return Facility::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Facility $facility) => ['id' => $facility->id, 'label' => $facility->name])
            ->all();
    }

    public function statuses(): array
    {
        return MaintenanceStatus::cases();
    }

    public function priorities(): array
    {
        return MaintenancePriority::cases();
    }

    public function statusTabOptions(): array
    {
        $options = [['value' => 'all', 'label' => __('All')]];

        foreach ($this->statuses() as $status) {
            $options[] = ['value' => $status->value, 'label' => $this->statusLabel($status)];
        }

        return $options;
    }

    public function priorityOptions(): array
    {
        $options = [];

        foreach ($this->priorities() as $priority) {
            $options[] = ['value' => $priority->value, 'label' => $this->priorityLabel($priority)];
        }

        return $options;
    }

    public function statusLabel(MaintenanceStatus $status): string
    {
        return match ($status) {
            MaintenanceStatus::Open => __('Open'),
            MaintenanceStatus::InProgress => __('In progress'),
            MaintenanceStatus::Resolved => __('Resolved'),
        };
    }

    public function statusColor(MaintenanceStatus $status): string
    {
        return match ($status) {
            MaintenanceStatus::Open => 'amber',
            MaintenanceStatus::InProgress => 'amber',
            MaintenanceStatus::Resolved => 'green',
        };
    }

    public function priorityLabel(MaintenancePriority $priority): string
    {
        return match ($priority) {
            MaintenancePriority::Low => __('Low'),
            MaintenancePriority::Medium => __('Medium'),
            MaintenancePriority::High => __('High'),
        };
    }

    public function canViewAll(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->isAdmin() || $user->isStaff());
    }

    // -- Mutations: authorize -> delegate to the action -> notify ------------------------

    public function create(): void
    {
        // Gate only resolves the policy via the model argument, so the
        // model-less `create` ability is passed the target class here.
        Gate::authorize('create', [MaintenanceRequest::class]);

        $data = $this->validate((new StoreMaintenanceRequestRequest)->rules());

        (new CreateMaintenanceRequestAction)->execute(auth()->user(), $data);

        $this->reset(['title', 'description', 'facility_id', 'priority']);

        $this->dispatch('notify', message: __('Request saved.'));
    }

    public function edit(int $id): void
    {
        $maintenanceRequest = MaintenanceRequest::findOrFail($id);

        Gate::authorize('update', $maintenanceRequest);

        $this->fill([
            'facility_id' => $maintenanceRequest->facility_id,
            'title' => $maintenanceRequest->title,
            'description' => $maintenanceRequest->description,
            'priority' => $maintenanceRequest->priority->value,
        ]);

        $this->editingId = $id;
    }

    public function update(int $id): void
    {
        $maintenanceRequest = MaintenanceRequest::findOrFail($id);

        Gate::authorize('update', $maintenanceRequest);

        $data = $this->validate((new StoreMaintenanceRequestRequest)->rules());

        $maintenanceRequest->fill($data)->save();

        $this->editingId = null;

        $this->dispatch('notify', message: __('Request saved.'));
    }

    public function setStatus(int $id, string $status): void
    {
        $maintenanceRequest = MaintenanceRequest::findOrFail($id);

        Gate::authorize('update', $maintenanceRequest);

        (new UpdateMaintenanceStatusAction)->execute($maintenanceRequest, $status);

        $this->dispatch('notify', message: __('Status updated.'));
    }

    public function delete(int $id): void
    {
        $maintenanceRequest = MaintenanceRequest::findOrFail($id);

        Gate::authorize('delete', $maintenanceRequest);

        $maintenanceRequest->delete();

        $this->dispatch('notify', message: __('Request deleted.'));
    }
};

?>

<div x-data="{ toast: null, open: false, id: null }"
     x-on:notify="toast = $event.detail?.message ?? 'Updated'; setTimeout(() => toast = null, 3000)"
     class="mx-auto max-w-6xl py-4">
    <style>[x-cloak]{display:none !important}</style>


    <!-- Toast (Alpine; Livewire 4 dispatch() is component-scoped, so it listens on the root div) -->
    <div x-show="toast" x-transition.duration.200ms.enter.start-scale-90.end-scale-100 x-transition.duration.300ms.leave
         class="fixed end-4 top-4 z-50 rounded-lg bg-zinc-900 px-4 py-3 text-sm text-white shadow" role="status">
        <p x-text="toast"></p>
    </div>

    <flux:heading size="xl">Maintenance requests</flux:heading>
    <flux:text class="mt-2">Report a problem and follow its progress.</flux:text>

    <!-- Create form -->
    <form wire:submit="create" class="mt-6 grid gap-4 rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <flux:input wire:model="title" name="title" label="Title" placeholder="What broke?" />
            <flux:select wire:model="facility_id" name="facility_id" label="Facility">
                <option value="">Choose a facility…</option>
                @foreach ($this->facilities() as $facility)
                <option value="{{ $facility['id'] }}">{{ $facility['label'] }}</option>
                @endforeach
            </flux:select>
            <flux:select wire:model="priority" name="priority" label="Priority">
                <option value="">Choose a priority…</option>
                @foreach ($this->priorityOptions() as $option)
                <option value="{{ $option['value'] }}" @if ($priority === $option['value']) selected @endif>{{ $option['label'] }}</option>
                @endforeach
            </flux:select>
        </div>
        <flux:textarea wire:model="description" name="description" label="Description" placeholder="Details…" rows="3" class="w-full" />
        <div class="flex justify-end">
            <flux:button type="submit" variant="primary">Report problem</flux:button>
        </div>
    </form>

    <!-- Filters: search + status tabs -->
    <div x-data="{ activeTab: 'all' }" class="mt-6 flex flex-wrap items-center gap-4">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Search by title…" class="w-56" />
        <div class="flex max-w-full gap-2 overflow-x-auto">
            @foreach ($this->statusTabOptions() as $option)
            <flux:button
                variant="outline"
                wire:click="$wire.set('statusFilter', '{{ $option['value'] }}')"
                x-on:click="activeTab = '{{ $option['value'] }}'"
                x-bind:class="activeTab === '{{ $option['value'] }}' ? 'font-medium text-zinc-900 bg-zinc-100' : ''"
            >{{ $option['label'] }}</flux:button>
            @endforeach
        </div>
    </div>

    <!-- List -->
    <div class="mt-4 rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
    <flux:table class="w-full min-w-[900px] [&_[data-flux-column]:first-child]:ps-6 [&_[data-flux-cell]:first-child]:ps-6 [&_[data-flux-column]:last-child]:pe-6 [&_[data-flux-cell]:last-child]:pe-6">
        <flux:table.columns>
            <flux:table.column class="w-[26%]">Report</flux:table.column>
            <flux:table.column>Status</flux:table.column>
            <flux:table.column>Priority</flux:table.column>
            <flux:table.column>Facility</flux:table.column>
            <flux:table.column>Reporter</flux:table.column>
            <flux:table.column>Reported</flux:table.column>
            <flux:table.column align="end" class="w-24">Actions</flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($this->queryRequests()->paginate(10) as $request)
            <flux:table.row :key="$request->id">
                <flux:table.cell variant="strong" class="whitespace-normal break-words">{{ $request->title }}</flux:table.cell>
                <flux:table.cell>
                    <flux:badge :color="$this->statusColor($request->status)">{{ $this->statusLabel($request->status) }}</flux:badge>
                </flux:table.cell>
                <flux:table.cell>{{ $this->priorityLabel($request->priority) }}</flux:table.cell>
                <flux:table.cell>{{ $request->facility->name }}</flux:table.cell>
                <flux:table.cell>{{ $request->reporter->name }}</flux:table.cell>
                <flux:table.cell>{{ $request->created_at->format('M j, Y') }}</flux:table.cell>
                <flux:table.cell align="end">
                    <flux:dropdown position="bottom" align="end">
                        <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal" aria-label="Actions for {{ $request->title }}" />
                        <flux:menu>
                            @can('update', $request)
                                <flux:menu.item icon="pencil-square" x-on:click="$wire.edit({{ $request->id }})">Edit report</flux:menu.item>
                            @endcan
                            @if ($this->canViewAll())
                                <flux:menu.separator />
                                @foreach ($this->statuses() as $status)
                                    @if ($request->status !== $status)
                                        <flux:menu.item x-on:click="$wire.setStatus({{ $request->id }}, '{{ $status->value }}')">Mark {{ $this->statusLabel($status) }}</flux:menu.item>
                                    @endif
                                @endforeach
                            @endif
                            @can('delete', $request)
                                <flux:menu.separator />
                                <flux:menu.item icon="trash" x-on:click="open = true; id = {{ $request->id }}">Delete report</flux:menu.item>
                            @endcan
                        </flux:menu>
                    </flux:dropdown>
                </flux:table.cell>
            </flux:table.row>
            @empty
            <flux:table.row>
                <flux:table.cell colspan="7">No maintenance requests match your filters.</flux:table.cell>
            </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
    </div>

    {{ $this->queryRequests()->paginate(10)->links() }}

    <!-- Edit modal -->
    <div x-cloak x-show="$wire.editingId">
        <div @click.stop="">
            <h2 class="mb-4 text-lg font-medium">Edit maintenance request</h2>
            <flux:input wire:model="title" name="title" label="Title" placeholder="What broke?" />
            <flux:textarea wire:model="description" name="description" label="Description" placeholder="Details…" />
            <flux:select wire:model="facility_id" name="facility_id" label="Facility">
                <option value="">Choose a facility…</option>
                @foreach ($this->facilities() as $facility)
                <option value="{{ $facility['id'] }}">{{ $facility['label'] }}</option>
                @endforeach
            </flux:select>
            <flux:select wire:model="priority" name="priority" label="Priority">
                @foreach ($this->priorityOptions() as $option)
                <option value="{{ $option['value'] }}" @if ($priority === $option['value']) selected @endif>{{ $option['label'] }}</option>
                @endforeach
            </flux:select>
            <div class="mt-6 flex justify-end gap-2">
                <flux:button x-on:click="$wire.set('editingId', null)">Cancel</flux:button>
                <flux:button variant="primary" x-on:click="$wire.update($wire.editingId)">Save changes</flux:button>
            </div>
        </div>
    </div>

    <!-- Delete confirmation modal (Alpine; overlays the whole page) -->
    <div x-cloak
         x-show="open"
         x-transition.duration.200ms.enter.start-scale-90.end-scale-100 x-transition.duration.300ms.leave
         x-on:keydown.escape.window="open = false"
         x-on:click.outside="open = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm"
         role="dialog">
        <div @click.stop="" class="rounded-xl bg-white p-6 dark:bg-zinc-800">
            <h2 class="mb-4 text-lg font-medium">Delete maintenance request?</h2>
            <p class="mb-6">This action cannot be undone.</p>
            <div class="flex justify-end gap-2">
                <flux:button x-on:click="open = false">Cancel</flux:button>
                <flux:button variant="danger" x-on:click="$wire.delete(id); open = false">Delete</flux:button>
            </div>
        </div>
    </div>
</div>
