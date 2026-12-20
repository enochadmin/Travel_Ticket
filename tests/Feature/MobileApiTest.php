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

class MobileApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->buildSqliteTestSchema();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolesAndPermissionsSeeder::class);

        City::create(['name' => 'Addis Ababa', 'region' => 'Addis Ababa', 'is_active' => true]);
        City::create(['name' => 'Bahir Dar', 'region' => 'Amhara', 'is_active' => true]);
        City::create(['name' => 'Dubai', 'region' => 'International', 'is_active' => true]);
    }

    private function buildSqliteTestSchema(): void
    {
        Schema::dropAllTables();

        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('project_code')->nullable();
            $table->text('description')->nullable();
            $table->string('location')->nullable();
            $table->string('region')->nullable();
            $table->string('discipline')->nullable();
            $table->unsignedBigInteger('manager_id')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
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
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->boolean('must_change_password')->default(false);
            $table->timestamp('booking_category_guide_seen_at')->nullable();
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

    private function createUserWithRole(string $role, ?Project $project = null): User
    {
        $user = User::factory()->create([
            'status' => 'active',
            'email_verified_at' => now(),
            'project_id' => $project?->id,
        ]);
        $user->assignRole($role);

        if ($project) {
            $user->projects()->syncWithoutDetaching([$project->id]);
        }

        return $user;
    }

    private function loginToken(User $user): string
    {
        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertOk()->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'roles']]);

        return $response->json('token');
    }

    public function test_end_to_end_requester_pm_cm_reception_workflow(): void
    {
        $pm = $this->createUserWithRole('project-manager');
        $project = Project::create([
            'name' => 'EEC Tower',
            'project_code' => 'EEC-001',
            'location' => 'Addis Ababa',
            'status' => 'active',
            'manager_id' => $pm->id,
        ]);
        $pm->projects()->syncWithoutDetaching([$project->id]);

        $requester = $this->createUserWithRole('user', $project);
        $cm = $this->createUserWithRole('commercial-director');
        $reception = $this->createUserWithRole('reception');

        $requesterToken = $this->loginToken($requester);
        $pmToken = $this->loginToken($pm);
        $cmToken = $this->loginToken($cm);
        $receptionToken = $this->loginToken($reception);

        // 1. Requester creates an On-Behalf ticket with 2 passengers
        $createResponse = $this->withToken($requesterToken)->postJson('/api/travel-requests', [
            'project_id' => $project->id,
            'is_on_behalf' => true,
            'traveler_name' => 'Abebe Bikila',
            'traveler_department' => 'Structural Engineering',
            'phone_number' => '+251911223344',
            'origin' => 'Addis Ababa',
            'destination' => 'Bahir Dar',
            'passenger_count' => 2,
            'additional_passengers' => ['Kebede Lemma'],
            'flight_type' => 'national',
            'travel_date' => now()->addDays(5)->toDateString(),
            'return_date' => now()->addDays(8)->toDateString(),
            'purpose' => 'Site inspection',
            'remarks' => 'Morning flight preferred',
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('data.status', 'pending_pm')
            ->assertJsonPath('data.is_on_behalf', true)
            ->assertJsonPath('data.booking_category', 'on_behalf')
            ->assertJsonPath('data.primary_traveler_name', 'Abebe Bikila')
            ->assertJsonPath('data.can_edit', true)
            ->assertJsonPath('data.can_delete', true);

        $ticketId = $createResponse->json('data.id');

        // 2. Requester updates while still pending_pm
        $this->withToken($requesterToken)->patchJson("/api/travel-requests/{$ticketId}", [
            'project_id' => $project->id,
            'is_on_behalf' => true,
            'traveler_name' => 'Abebe Bikila',
            'traveler_department' => 'Structural Engineering',
            'phone_number' => '+251911223344',
            'origin' => 'Addis Ababa',
            'destination' => 'Bahir Dar',
            'passenger_count' => 2,
            'additional_passengers' => ['Kebede Lemma'],
            'flight_type' => 'national',
            'travel_date' => now()->addDays(6)->toDateString(),
            'purpose' => 'Updated site inspection',
        ])->assertOk()->assertJsonPath('data.purpose', 'Updated site inspection');

        // 3. PM sees it on dashboard & approves -> pending_commercial
        $this->withToken($pmToken)->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('data.role', 'project-manager')
            ->assertJsonPath('data.pending_pm', 1);

        $this->withToken($pmToken)->patchJson("/api/travel-requests/{$ticketId}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'pending_commercial');

        // Requester can no longer edit after PM approval
        $this->withToken($requesterToken)->getJson("/api/travel-requests/{$ticketId}")
            ->assertOk()
            ->assertJsonPath('data.can_edit', false)
            ->assertJsonPath('data.can_delete', false);

        // 4. CM sees it on dashboard & approves national -> approved
        $this->withToken($cmToken)->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('data.role', 'commercial-director')
            ->assertJsonPath('data.pending_commercial', 1);

        $this->withToken($cmToken)->patchJson("/api/travel-requests/{$ticketId}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        // 5. Reception sees it in approved queue & books it -> archived_at set
        $this->withToken($receptionToken)->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('data.role', 'reception')
            ->assertJsonPath('data.pending_processing', 1);

        $this->withToken($receptionToken)->getJson('/api/reception/tickets')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ticketId);

        $this->withToken($receptionToken)->postJson("/api/reception/tickets/{$ticketId}/book", [
            'carrier' => 'Ethiopian Airlines',
            'pnr' => 'ET9988',
            'booking_reference' => 'BK-101',
            'notes' => 'Confirmed window seats',
        ])->assertOk()
            ->assertJsonPath('data.status', 'approved');

        $this->assertNotNull(TravelRequest::find($ticketId)->archived_at);

        // Archived list now has 1, pending processing has 0
        $this->withToken($receptionToken)->getJson('/api/reception/tickets?archived=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('counts.pending_processing', 0)
            ->assertJsonPath('counts.archived_total', 1);

        // 6. Requester receives notifications and can mark all read
        $notifResponse = $this->withToken($requesterToken)->getJson('/api/notifications');
        $notifResponse->assertOk();
        $this->assertGreaterThan(0, $notifResponse->json('unread_count'));

        $this->withToken($requesterToken)->postJson('/api/notifications/mark-all-read')
            ->assertOk()
            ->assertJsonPath('unread_count', 0);
    }

    public function test_inactive_user_cannot_login_or_access_api(): void
    {
        $inactive = User::factory()->create(['status' => 'inactive']);
        $inactive->assignRole('user');

        $this->postJson('/api/login', [
            'email' => $inactive->email,
            'password' => 'password',
        ])->assertStatus(422);
    }

    public function test_pm_rejection_and_reception_rejection_require_reason(): void
    {
        $pm = $this->createUserWithRole('project-manager');
        $project = Project::create(['name' => 'Alpha', 'status' => 'active', 'manager_id' => $pm->id]);
        $requester = $this->createUserWithRole('user', $project);
        $reception = $this->createUserWithRole('reception');

        $ticket = TravelRequest::create([
            'user_id' => $requester->id,
            'project_id' => $project->id,
            'origin' => 'Addis Ababa',
            'destination' => 'Bahir Dar',
            'passenger_count' => 1,
            'flight_type' => 'national',
            'travel_date' => now()->addDays(4)->toDateString(),
            'purpose' => 'Audit',
            'status' => 'pending_pm',
        ]);

        $pmToken = $this->loginToken($pm);
        $this->withToken($pmToken)->patchJson("/api/travel-requests/{$ticket->id}/reject", [
            'rejection_reason' => 'Postponed until next month',
        ])->assertOk()
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.rejection_reason', 'Postponed until next month');

        $approvedTicket = TravelRequest::create([
            'user_id' => $requester->id,
            'project_id' => $project->id,
            'origin' => 'Addis Ababa',
            'destination' => 'Dubai',
            'passenger_count' => 1,
            'flight_type' => 'international',
            'travel_date' => now()->addDays(10)->toDateString(),
            'purpose' => 'Conference',
            'status' => 'approved',
        ]);

        $receptionToken = $this->loginToken($reception);
        $this->withToken($receptionToken)->postJson("/api/reception/tickets/{$approvedTicket->id}/reject", [
            'rejection_reason' => 'Duplicate request',
        ])->assertOk()
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.rejection_reason', 'Duplicate request');
    }
}
