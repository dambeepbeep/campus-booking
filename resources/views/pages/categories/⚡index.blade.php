<?php

use App\Actions\Categories\CreateCategory;
use App\Actions\Categories\DeleteCategory;
use App\Actions\Categories\UpdateCategory;
use App\Livewire\Forms\CategoryForm;
use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Categories')] class extends Component
{
    public CategoryForm $form;

    public string $search = '';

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
        return Category::query()
            ->withCount('facilities')
            ->when($this->search !== '', function ($query) {
                $query->where(function ($subQuery) {
                    $subQuery->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('description', 'like', '%'.$this->search.'%');
                });
            })
            ->orderBy('name')
            ->get();
    }

    public function openCreateModal(): void
    {
        $this->authorize('create', Category::class);

        $this->resetMessages();
        $this->form->reset();
        $this->form->category = null;
        $this->isEditing = false;
        $this->showModal = true;
    }

    public function openEditModal(int $categoryId): void
    {
        $category = Category::findOrFail($categoryId);
        $this->authorize('update', $category);

        $this->resetMessages();
        $this->form->reset();
        $this->form->setCategory($category);
        $this->isEditing = true;
        $this->showModal = true;
    }

    public function save(CreateCategory $createCategory, UpdateCategory $updateCategory): void
    {
        $this->resetMessages();

        if ($this->isEditing && $this->form->category) {
            $this->authorize('update', $this->form->category);
            $validated = $this->form->validate();
            $updateCategory->handle($this->form->category, $validated);
            $this->statusMessage = 'Category updated successfully.';
        } else {
            $this->authorize('create', Category::class);
            $validated = $this->form->validate();
            $createCategory->handle($validated);
            $this->statusMessage = 'Category created successfully.';
        }

        $this->showModal = false;
        $this->form->reset();
        unset($this->categories);
    }

    public function delete(int $categoryId, DeleteCategory $deleteCategory): void
    {
        $this->resetMessages();

        $category = Category::findOrFail($categoryId);
        $this->authorize('delete', $category);

        try {
            $deleteCategory->handle($category);
            $this->statusMessage = 'Category deleted successfully.';
            unset($this->categories);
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
            <flux:heading size="xl">Categories</flux:heading>
            <flux:text class="mt-1">Manage campus facility categories and classifications.</flux:text>
        </div>

        @can('create', \App\Models\Category::class)
            <flux:button variant="primary" icon="plus" wire:click="openCreateModal">
                Add Category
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

    <div class="max-w-sm">
        <flux:input
            wire:model.live.debounce.300ms="search"
            icon="magnifying-glass"
            placeholder="Search categories..."
        />
    </div>

    <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-800/60">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Name</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Description</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Facilities</th>
                        @if (auth()->user()?->isAdmin())
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($this->categories as $category)
                        <tr wire:key="category-{{ $category->id }}" class="hover:bg-zinc-50/70 dark:hover:bg-zinc-800/40">
                            <td class="whitespace-nowrap px-4 py-3 text-sm font-medium text-zinc-900 dark:text-zinc-100">
                                {{ $category->name }}
                            </td>
                            <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-300">
                                {{ $category->description ?: '—' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-sm">
                                <flux:badge size="sm" color="zinc">
                                    {{ $category->facilities_count }} {{ Str::plural('facility', $category->facilities_count) }}
                                </flux:badge>
                            </td>
                            @if (auth()->user()?->isAdmin())
                                <td class="whitespace-nowrap px-4 py-3 text-right text-sm">
                                    <flux:dropdown position="bottom" align="end">
                                        <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" aria-label="Actions for {{ $category->name }}" />
                                        <flux:menu>
                                        @can('update', $category)
                                            <flux:menu.item icon="pencil-square" wire:click="openEditModal({{ $category->id }})">
                                                Edit
                                            </flux:menu.item>
                                        @endcan

                                        @can('delete', $category)
                                            <flux:menu.item
                                                icon="trash"
                                                wire:click="delete({{ $category->id }})"
                                                wire:confirm="Are you sure you want to delete this category?"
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
                            <td colspan="4" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
                                No categories found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <flux:modal wire:model="showModal" class="md:w-md">
        <form wire:submit="save" class="space-y-4">
            <div>
                <flux:heading size="lg">
                    {{ $isEditing ? 'Edit Category' : 'Add New Category' }}
                </flux:heading>
                <flux:text class="mt-1">
                    {{ $isEditing ? 'Update the details for this category.' : 'Create a new category to group campus facilities.' }}
                </flux:text>
            </div>

            <flux:input
                wire:model="form.name"
                label="Category Name"
                placeholder="e.g., Lecture Halls, Sports Courts"
                required
            />

            <flux:textarea
                wire:model="form.description"
                label="Description"
                placeholder="Optional summary of facilities in this category..."
                rows="3"
            />

            <div class="flex justify-end gap-2 pt-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showModal', false)">
                    Cancel
                </flux:button>
                <flux:button type="submit" variant="primary">
                    {{ $isEditing ? 'Save Changes' : 'Create Category' }}
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>
