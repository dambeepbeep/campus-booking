<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Facility;
use App\Models\MaintenanceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class MaintenanceTest extends TestCase
{
    use RefreshDatabase;

    // -- Test data helpers ------------------------------------------------------------------

    private function makeUser(UserRole $role = UserRole::User): User
    {
        // Rows are created with explicit values: fakerphp/faker is missing
        // in this environment, so `fake()` is undefined and the factories
        // would break. (Repair by running `composer install`.)
        $user = User::create([
            'name' => 'Test User',
            'email' => Str::uuid()->toString().'@campus.test',
            'password' => 'password',
        ]);
        // `role` is not in User's fillable list, so assign it after creating.
        $user->role = $role;
        $user->save();

        return $user;
    }

    private function makeFacility(): Facility
    {
        $suffix = Str::random(8);
        $category = Category::create(['name' => 'Test Category '.$suffix]);

        return Facility::create([
            'category_id' => $category->id,
            'name' => 'Test Facility '.$suffix,
            'location' => 'Test Hall '.$suffix,
            'capacity' => 20,
            'is_active' => true,
        ]);
    }

    private function makeRequest(User $reportedBy, string $status = 'open', array $overrides = []): MaintenanceRequest
    {
        return MaintenanceRequest::create([
            'facility_id' => $this->makeFacility()->id,
            'reported_by' => $reportedBy->id,
            'title' => 'A maintenance request',
            'description' => 'The AC is loud.',
            'priority' => 'medium',
            'status' => $status,
            ...$overrides,
        ]);
    }

    // -- Feature: reporting ------------------------------------------------------------------

    public function test_authenticated_user_can_create_a_maintenance_request(): void
    {
        $user = $this->makeUser();
        $facility = $this->makeFacility();

        Livewire::actingAs($user)
            ->test('pages::maintenance.index')
            ->set('facility_id', $facility->id)
            ->set('title', 'Broken AC')
            ->set('description', 'The AC in the library is loud at night.')
            ->set('priority', 'high')
            ->call('create');

        $this->assertDatabaseHas('maintenance_requests', [
            'reported_by' => $user->id,
            'title' => 'Broken AC',
            'status' => 'open',
        ]);
    }

    public function test_create_without_required_fields_yields_validation_errors(): void
    {
        $user = $this->makeUser();

        Livewire::actingAs($user)
            ->test('pages::maintenance.index')
            ->call('create')
            ->assertHasErrors(['title', 'description', 'priority', 'facility_id']);
    }

    // -- Feature: visibility -------------------------------------------------------------------

    public function test_user_sees_only_their_own_requests(): void
    {
        $user = $this->makeUser(UserRole::User);
        $this->makeRequest($user, 'open', ['title' => 'My stuck printer']);
        $this->makeRequest($this->makeUser(), 'open', ['title' => 'Stranger issue']);

        Livewire::actingAs($user)
            ->test('pages::maintenance.index')
            ->assertSee('My stuck printer')
            ->assertDontSee('Stranger issue');
    }

    public function test_admin_and_staff_see_all_requests(): void
    {
        $this->makeRequest($this->makeUser(), 'open', ['title' => 'Stranger issue']);

        Livewire::actingAs($this->makeUser(UserRole::Admin))
            ->test('pages::maintenance.index')
            ->assertSee('Stranger issue');

        Livewire::actingAs($this->makeUser(UserRole::Staff))
            ->test('pages::maintenance.index')
            ->assertSee('Stranger issue');
    }

    public function test_guest_can_view_the_maintenance_page(): void
    {
        // Reality check: the /maintenance route has no `auth` middleware,
        // so guests can load the page (with an empty list until rows exist).
        Livewire::test('pages::maintenance.index')->assertOk();
    }

    // -- Feature: filters -----------------------------------------------------------------------

    public function test_search_filters_by_title(): void
    {
        $this->makeRequest($this->makeUser(), 'open', ['title' => 'Server room AC replacement']);
        $this->makeRequest($this->makeUser(), 'open', ['title' => 'Kitchen microwave broken']);

        Livewire::actingAs($this->makeUser(UserRole::Admin))
            ->test('pages::maintenance.index')
            ->set('search', 'Server room')
            ->assertSee('Server room AC replacement')
            ->assertDontSee('Kitchen microwave broken');
    }

    public function test_status_filter_limits_rows(): void
    {
        $this->makeRequest($this->makeUser(), 'open', ['title' => 'Stuck door opener']);
        $this->makeRequest($this->makeUser(), 'resolved', ['title' => 'Already fixed door']);

        Livewire::actingAs($this->makeUser(UserRole::Admin))
            ->test('pages::maintenance.index')
            ->set('statusFilter', 'resolved')
            ->assertSee('Already fixed door')
            ->assertDontSee('Stuck door opener');
    }

    // -- Feature: authorization -------------------------------------------------------------------

    public function test_user_cannot_delete_another_users_request(): void
    {
        $user = $this->makeUser(UserRole::User);
        $request = $this->makeRequest($this->makeUser(), 'open', ['title' => 'Not mine']);

        Livewire::actingAs($user)
            ->test('pages::maintenance.index')
            ->call('delete', $request->id)
            // Gate::authorize('delete') denies with 403.
            ->assertForbidden();

        // The denied attempt must leave the request in place.
        $this->assertDatabaseHas('maintenance_requests', ['id' => $request->id]);
    }

    public function test_owner_can_delete_own_open_request(): void
    {
        $user = $this->makeUser(UserRole::User);
        $request = $this->makeRequest($user, 'open', ['title' => 'My request']);

        Livewire::actingAs($user)
            ->test('pages::maintenance.index')
            ->call('delete', $request->id);

        $this->assertDatabaseMissing('maintenance_requests', ['id' => $request->id]);
    }

    public function test_admin_can_delete_any_request(): void
    {
        $admin = $this->makeUser(UserRole::Admin);
        $request = $this->makeRequest($this->makeUser(), 'open', ['title' => 'Someone else\'s request']);

        Livewire::actingAs($admin)
            ->test('pages::maintenance.index')
            ->call('delete', $request->id);

        $this->assertDatabaseMissing('maintenance_requests', ['id' => $request->id]);
    }
}
