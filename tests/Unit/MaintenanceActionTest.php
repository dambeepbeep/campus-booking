<?php

namespace Tests\Unit;

use App\Actions\Maintenance\CreateMaintenanceRequestAction;
use App\Actions\Maintenance\UpdateMaintenanceStatusAction;
use App\Enums\MaintenanceStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Facility;
use App\Models\MaintenanceRequest;
use App\Models\User;
use App\Policies\MaintenanceRequestPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

class MaintenanceActionTest extends TestCase
{
    use RefreshDatabase;

    // -- Test data helpers ------------------------------------------------------------------

    private function makeUser(UserRole $role = UserRole::User): User
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => uniqid().'-'.Str::random(8).'@campus.test',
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

    private function makeRequest(User $reportedBy, string $status = 'open'): MaintenanceRequest
    {
        return MaintenanceRequest::create([
            'facility_id' => $this->makeFacility()->id,
            'reported_by' => $reportedBy->id,
            'title' => 'A maintenance request',
            'description' => 'The AC is loud.',
            'priority' => 'medium',
            'status' => $status,
        ]);
    }

    // -- Create action -------------------------------------------------------------------------

    public function test_create_action_forces_reporter_and_sets_open_status(): void
    {
        $user = $this->makeUser();
        $facility = $this->makeFacility();

        $request = (new CreateMaintenanceRequestAction)->execute($user, [
            'facility_id' => $facility->id,
            'title' => 'The AC is loud',
            'description' => 'At night in the library.',
            'priority' => 'high',
        ]);

        // The reporter is the signed-in user; new requests always start open.
        $this->assertSame($user->id, $request->reported_by);
        $this->assertSame(MaintenanceStatus::Open, $request->status);
        $this->assertDatabaseHas('maintenance_requests', [
            'reported_by' => $user->id,
            'status' => 'open',
        ]);
    }

    // -- UpdateStatus action ---------------------------------------------------------------------

    public function test_update_status_action_changes_status_and_stamps_resolution(): void
    {
        $request = $this->makeRequest($this->makeUser(), 'open');

        (new UpdateMaintenanceStatusAction)->execute($request, 'in_progress');

        $this->assertSame(MaintenanceStatus::InProgress, $request->status);
        $this->assertNull($request->resolved_at);

        (new UpdateMaintenanceStatusAction)->execute($request, 'resolved');

        $this->assertSame(MaintenanceStatus::Resolved, $request->status);
        $this->assertNotNull($request->resolved_at);
    }

    public function test_update_status_action_rejects_invalid_statuses(): void
    {
        $request = $this->makeRequest($this->makeUser(), 'open');

        // 'pending' is not part of the enum; valid values are open, in_progress, resolved.
        $this->expectException(InvalidArgumentException::class);

        (new UpdateMaintenanceStatusAction)->execute($request, 'pending');
    }

    // -- Policy: viewAny + create (all roles) -----------------------------------------------------

    public function test_policy_view_any_and_create_allow_any_role(): void
    {
        $policy = new MaintenanceRequestPolicy;

        foreach ([UserRole::Admin, UserRole::Staff, UserRole::User] as $role) {
            $user = $this->makeUser($role);

            $this->assertTrue($policy->viewAny($user), "viewAny for role [{$role->value}]");
            $this->assertTrue($policy->create($user), "create for role [{$role->value}]");
        }
    }

    // -- Policy: view ------------------------------------------------------------------------------

    public function test_policy_view_admins_and_staff_see_all_but_users_only_their_own(): void
    {
        $policy = new MaintenanceRequestPolicy;
        $reporter = $this->makeUser();
        $request = $this->makeRequest($reporter, 'open');

        $this->assertTrue($policy->view($this->makeUser(UserRole::Admin), $request));
        $this->assertTrue($policy->view($this->makeUser(UserRole::Staff), $request));
        $this->assertFalse($policy->view($this->makeUser(UserRole::User), $request));
        // The owner always sees their own request.
        $this->assertTrue($policy->view($reporter, $request));
    }

    // -- Policy: update + delete ---------------------------------------------------------------------

    public function test_policy_update_and_delete_rules(): void
    {
        $policy = new MaintenanceRequestPolicy;
        $owner = $this->makeUser(UserRole::User);

        $open = $this->makeRequest($owner, 'open');
        $inProgress = $this->makeRequest($owner, 'in_progress');

        // Admins and staff can always edit. Delete is admin-only.
        $admin = $this->makeUser(UserRole::Admin);
        $staff = $this->makeUser(UserRole::Staff);
        foreach ([$open, $inProgress] as $request) {
            $this->assertTrue($policy->update($admin, $request), 'admin update');
            $this->assertTrue($policy->update($staff, $request), 'staff update');
            $this->assertTrue($policy->delete($admin, $request), 'admin delete');
            $this->assertFalse($policy->delete($staff, $request), 'staff cannot delete');
        }

        // Owners can edit/delete only while the request is still open.
        $this->assertTrue($policy->update($owner, $open), 'owner update while open');
        $this->assertTrue($policy->delete($owner, $open), 'owner delete while open');
        $this->assertFalse($policy->update($owner, $inProgress), 'owner update when in progress');
        $this->assertFalse($policy->delete($owner, $inProgress), 'owner delete when in progress');

        // Regular users cannot touch other people's requests.
        $otherUser = $this->makeUser();
        $this->assertFalse($policy->update($otherUser, $open), 'user update of another user\'s request');
        $this->assertFalse($policy->delete($otherUser, $open), 'user delete of another user\'s request');
    }
}
