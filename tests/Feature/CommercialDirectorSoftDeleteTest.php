<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Project;
use App\Models\TravelRequest;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CommercialDirectorSoftDeleteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->buildSqliteTestSchema();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolesAndPermissionsSeeder::class);

        City::create(['name' => 'Addis Ababa', 'region' => 'Addis Ababa', 'is_active' => true]);
        City::create(['name' => 'Bahir Dar', 'region' => 'Amhara', 'is_active' => true]);
    }

    private function buildSqliteTestSchema(): void
    {
        Schema::dropAllTables();

        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('project_code')->nullable();
            $table->string('discipline')->nullable();
            $table->unsignedBigInteger('manager_id')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('job_title')->nullable();
            $table->string('status')->default('active');
            $table->string('phone')->nullable();
            $table->string('avatar_path')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamp('mobile_last_activity_at')->nullable();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->boolean('must_change_password')->default(false);
            $table->timestamp('booking_category_guide_seen_at')->nullable();
            $table->timestamp('cm_cleanup_guide_seen_at')->nullable();
            $table->unsignedBigInteger('project_id')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('project_user', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamps();
        });

        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('region')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('travel_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->boolean('is_on_behalf')->default(false);
            $table->string('booking_category', 20)->nullable();
            $table->string('traveler_name')->nullable();
            $table->string('traveler_department')->nullable();
            $table->string('phone_number', 30)->nullable();
            $table->unsignedBigInteger('project_id');
            $table->string('origin')->nullable();
            $table->string('destination');
            $table->unsignedInteger('passenger_count')->default(1);
            $table->json('additional_passengers')->nullable();
            $table->string('flight_type')->default('national');
            $table->date('travel_date');
            $table->date('return_date')->nullable();
            $table->string('purpose');
            $table->string('status')->default('pending_pm');
            $table->unsignedBigInteger('pm_id')->nullable();
            $table->timestamp('pm_approved_at')->nullable();
            $table->unsignedBigInteger('hod_id')->nullable();
            $table->timestamp('hod_approved_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->unsignedBigInteger('archived_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->softDeletes();
            $table->text('remarks')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
        });

        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['permission_id', 'model_id', 'model_type']);
        });

        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['role_id', 'model_id', 'model_type']);
        });

        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
            $table->primary(['permission_id', 'role_id']);
        });
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create([
            'status' => 'active',
            'email_verified_at' => now(),
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_commercial_director_can_filter_outdated_requests_soft_delete_and_restore(): void
    {
        $cm = $this->userWithRole('commercial-director');
        $requester = $this->userWithRole('user');
        $project = Project::create(['name' => 'Gibe Dam', 'status' => 'active']);

        $oldRequester = $this->userWithRole('user');
        $oldRequester->update(['name' => 'Stale Traveler']);
        $freshRequester = $this->userWithRole('user');
        $freshRequester->update(['name' => 'Fresh Traveler']);
        $bookedRequester = $this->userWithRole('user');
        $bookedRequester->update(['name' => 'Booked Traveler']);

        $oldTicket = TravelRequest::create([
            'user_id' => $oldRequester->id,
            'project_id' => $project->id,
            'origin' => 'Addis Ababa',
            'destination' => 'Bahir Dar',
            'passenger_count' => 1,
            'flight_type' => 'national',
            'travel_date' => now()->subDays(5)->toDateString(),
            'purpose' => 'Stale site trip',
            'status' => 'pending_commercial',
        ]);
        $oldTicket->forceFill(['created_at' => now()->subDays(20), 'updated_at' => now()->subDays(20)])->saveQuietly();

        $freshTicket = TravelRequest::create([
            'user_id' => $freshRequester->id,
            'project_id' => $project->id,
            'origin' => 'Addis Ababa',
            'destination' => 'Bahir Dar',
            'passenger_count' => 1,
            'flight_type' => 'national',
            'travel_date' => now()->addDays(5)->toDateString(),
            'purpose' => 'Upcoming trip',
            'status' => 'pending_commercial',
        ]);

        $archivedTicket = TravelRequest::create([
            'user_id' => $bookedRequester->id,
            'project_id' => $project->id,
            'origin' => 'Addis Ababa',
            'destination' => 'Bahir Dar',
            'passenger_count' => 1,
            'flight_type' => 'national',
            'travel_date' => now()->subDays(30)->toDateString(),
            'purpose' => 'Already booked trip',
            'status' => 'approved',
            'archived_at' => now()->subDays(25),
        ]);
        $archivedTicket->forceFill(['created_at' => now()->subDays(35)])->saveQuietly();

        // Popup initially shows for CM, then disappears once dismissed.
        $this->actingAs($cm)
            ->get(route('travel-requests.index'))
            ->assertOk()
            ->assertSee('You can now remove Old (unprocessed) requests', false)
            ->assertSee('Deleted requests');

        $this->actingAs($cm)
            ->postJson(route('travel-requests.cm-guide-seen'))
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->actingAs($cm)
            ->get(route('travel-requests.index'))
            ->assertOk()
            ->assertDontSee('You can now remove Old (unprocessed) requests', false);

        // Outdated filter only shows old unprocessed tickets (excludes fresh & archived).
        $this->actingAs($cm)
            ->get(route('travel-requests.index', ['view' => 'all', 'outdated' => 10]))
            ->assertOk()
            ->assertSee('Stale Traveler')
            ->assertDontSee('Fresh Traveler')
            ->assertDontSee('Booked Traveler');

        // CM cannot soft-delete an already archived ticket.
        $this->actingAs($cm)
            ->delete(route('travel-requests.destroy', $archivedTicket))
            ->assertForbidden();

        // CM soft-deletes the old unprocessed ticket.
        $this->actingAs($cm)
            ->delete(route('travel-requests.destroy', $oldTicket))
            ->assertRedirect();

        $this->assertSoftDeleted('travel_requests', [
            'id' => $oldTicket->id,
            'deleted_by' => $cm->id,
        ]);

        // Deleted requests tab shows the removed ticket.
        $this->actingAs($cm)
            ->get(route('travel-requests.index', ['view' => 'deleted']))
            ->assertOk()
            ->assertSee('Stale Traveler')
            ->assertSee('Restore');

        // Non-CM user cannot restore or bulk-destroy.
        $this->actingAs($requester)
            ->post(route('travel-requests.restore', $oldTicket->id))
            ->assertForbidden();

        // CM restores the ticket.
        $this->actingAs($cm)
            ->post(route('travel-requests.restore', $oldTicket->id))
            ->assertRedirect();

        $this->assertNotSoftDeleted('travel_requests', ['id' => $oldTicket->id]);

        // CM bulk-deletes the old ticket and permanently deletes it from Deleted requests.
        $this->actingAs($cm)
            ->post(route('travel-requests.bulk-destroy'), ['ticket_ids' => [$oldTicket->id]])
            ->assertRedirect();

        $this->assertSoftDeleted('travel_requests', ['id' => $oldTicket->id]);

        $this->actingAs($cm)
            ->delete(route('travel-requests.force-delete', $oldTicket->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('travel_requests', ['id' => $oldTicket->id]);
    }
}
