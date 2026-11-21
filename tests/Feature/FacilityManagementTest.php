<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FacilityManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_toggle_status_and_delete_a_facility(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $category = Category::create(['name' => 'Sports Venues', 'description' => null]);

        $this->actingAs($admin)
            ->get('/facilities')
            ->assertOk()
            ->assertSee('Facilities');

        Livewire::actingAs($admin)
            ->test('pages::facilities.index')
            ->call('openCreateModal')
            ->set('form.category_id', $category->id)
            ->set('form.name', 'Indoor Badminton Court')
            ->set('form.location', 'Sports Complex')
            ->set('form.capacity', 20)
            ->set('form.description', '4 courts available')
            ->set('form.is_active', true)
            ->call('save')
            ->assertHasNoErrors();

        $facility = Facility::where('name', 'Indoor Badminton Court')->firstOrFail();
        $this->assertTrue($facility->is_active);

        Livewire::actingAs($admin)
            ->test('pages::facilities.index')
            ->call('toggleStatus', $facility->id);

        $this->assertFalse($facility->fresh()->is_active);

        Livewire::actingAs($admin)
            ->test('pages::facilities.index')
            ->call('openEditModal', $facility->id)
            ->set('form.capacity', 24)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(24, $facility->fresh()->capacity);

        Livewire::actingAs($admin)
            ->test('pages::facilities.index')
            ->call('delete', $facility->id);

        $this->assertDatabaseMissing('facilities', ['id' => $facility->id]);
    }

    public function test_facilities_can_be_filtered_by_search_category_and_active_status(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $labs = Category::create(['name' => 'Computer Labs', 'description' => null]);
        $halls = Category::create(['name' => 'Halls', 'description' => null]);

        Facility::create([
            'category_id' => $labs->id,
            'name' => 'Mac Lab 1',
            'location' => 'Building C',
            'capacity' => 30,
            'is_active' => true,
        ]);

        Facility::create([
            'category_id' => $halls->id,
            'name' => 'Dewan Utama',
            'location' => 'Main Building',
            'capacity' => 500,
            'is_active' => false,
        ]);

        Livewire::actingAs($admin)
            ->test('pages::facilities.index')
            ->set('categoryFilter', (string) $labs->id)
            ->set('statusFilter', 'active')
            ->assertSee('Mac Lab 1')
            ->assertDontSee('Dewan Utama');
    }

    public function test_non_admin_user_cannot_create_toggle_or_delete_facilities(): void
    {
        $staff = User::factory()->create(['role' => UserRole::Staff]);
        $category = Category::create(['name' => 'Studios', 'description' => null]);
        $facility = Facility::create([
            'category_id' => $category->id,
            'name' => 'Audio Studio',
            'location' => 'Media Block',
            'capacity' => 10,
            'is_active' => true,
        ]);

        $this->actingAs($staff)
            ->get('/facilities')
            ->assertOk()
            ->assertDontSee('Add Facility');

        Livewire::actingAs($staff)
            ->test('pages::facilities.index')
            ->call('openCreateModal')
            ->assertForbidden();

        Livewire::actingAs($staff)
            ->test('pages::facilities.index')
            ->call('toggleStatus', $facility->id)
            ->assertForbidden();

        Livewire::actingAs($staff)
            ->test('pages::facilities.index')
            ->call('delete', $facility->id)
            ->assertForbidden();
    }
}
