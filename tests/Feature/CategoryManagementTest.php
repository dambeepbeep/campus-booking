<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_create_update_and_delete_an_empty_category(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->get('/categories')
            ->assertOk()
            ->assertSee('Categories');

        Livewire::actingAs($admin)
            ->test('pages::categories.index')
            ->call('openCreateModal')
            ->set('form.name', 'Science Labs')
            ->set('form.description', 'Chemistry and Physics laboratories')
            ->call('save')
            ->assertHasNoErrors();

        $category = Category::where('name', 'Science Labs')->firstOrFail();

        Livewire::actingAs($admin)
            ->test('pages::categories.index')
            ->call('openEditModal', $category->id)
            ->set('form.name', 'Applied Science Labs')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Applied Science Labs', $category->fresh()->name);

        Livewire::actingAs($admin)
            ->test('pages::categories.index')
            ->call('delete', $category->id);

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_category_with_assigned_facilities_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $category = Category::create(['name' => 'Lecture Halls', 'description' => null]);

        Facility::create([
            'category_id' => $category->id,
            'name' => 'DKG 1',
            'location' => 'Academic Block',
            'capacity' => 150,
            'is_active' => true,
        ]);

        Livewire::actingAs($admin)
            ->test('pages::categories.index')
            ->call('delete', $category->id)
            ->assertSet('errorMessage', 'Cannot delete a category that still has assigned facilities.');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_non_admin_user_can_view_categories_but_cannot_create_or_delete_them(): void
    {
        $staff = User::factory()->create(['role' => UserRole::Staff]);
        $category = Category::create(['name' => 'Meeting Rooms', 'description' => null]);

        $this->actingAs($staff)
            ->get('/categories')
            ->assertOk()
            ->assertDontSee('Add Category');

        Livewire::actingAs($staff)
            ->test('pages::categories.index')
            ->call('openCreateModal')
            ->assertForbidden();

        Livewire::actingAs($staff)
            ->test('pages::categories.index')
            ->call('delete', $category->id)
            ->assertForbidden();
    }
}
