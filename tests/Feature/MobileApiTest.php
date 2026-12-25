<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\ImpersonationLog;
use App\Models\Project;
use App\Models\TravelRequest;
use App\Models\User;
use App\Models\UserRegistration;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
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

        Schema::create('user_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('project_name');
            $table->unsignedBigInteger('project_id')->nullable();
            $table->string('role');
            $table->string('password')->nullable();
            $table->string('status')->default('pending');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity');
        });

        Schema::create('impersonation_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id')->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('action');
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamps();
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

    public function test_non_admin_cannot_access_admin_api_endpoints(): void
    {
        $requester = $this->createUserWithRole('user');
        $otherUser = $this->createUserWithRole('user');
        $token = $this->loginToken($requester);

        $this->withToken($token)->getJson('/api/admin/users/meta')->assertForbidden();
        $this->withToken($token)->getJson('/api/admin/users')->assertForbidden();
        $this->withToken($token)->postJson('/api/admin/users', [])->assertForbidden();
        $this->withToken($token)->getJson('/api/admin/registrations')->assertForbidden();
        $this->withToken($token)->getJson('/api/admin/sessions')->assertForbidden();
        $this->withToken($token)->getJson('/api/admin/impersonation/logs')->assertForbidden();
        $this->withToken($token)->postJson("/api/admin/impersonation/{$otherUser->id}/start")->assertForbidden();
    }

    public function test_admin_user_crud_and_project_manager_uniqueness_guard(): void
    {
        $admin = $this->createUserWithRole('admin');
        $project = Project::create(['name' => 'Gibe Hydro', 'status' => 'active']);
        $adminToken = $this->loginToken($admin);

        $this->withToken($adminToken)->getJson('/api/admin/users/meta')
            ->assertOk()
            ->assertJsonStructure(['roles', 'projects']);

        $pmResponse = $this->withToken($adminToken)->postJson('/api/admin/users', [
            'name' => 'PM One',
            'email' => 'pm.one@eec.test',
            'role' => 'project-manager',
            'project_id' => $project->id,
        ]);

        $pmResponse->assertCreated()
            ->assertJsonPath('data.roles.0', 'project-manager')
            ->assertJsonPath('data.must_change_password', true)
            ->assertJsonPath('data.project_id', $project->id);

        $pmId = $pmResponse->json('data.id');
        $this->assertSame($pmId, Project::find($project->id)->manager_id);

        $this->withToken($adminToken)->postJson('/api/admin/users', [
            'name' => 'PM Two',
            'email' => 'pm.two@eec.test',
            'role' => 'project-manager',
            'project_id' => $project->id,
        ])->assertStatus(422)->assertJsonValidationErrors(['project_id']);

        $staffResponse = $this->withToken($adminToken)->postJson('/api/admin/users', [
            'name' => 'Staff Member',
            'email' => 'staff.member@eec.test',
            'role' => 'user',
            'password' => 'StrongPass123',
        ]);

        $staffResponse->assertCreated()
            ->assertJsonPath('data.must_change_password', false);

        $staffId = $staffResponse->json('data.id');

        $this->withToken($adminToken)->getJson('/api/admin/users?search=Staff')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $staffId);

        $this->withToken($adminToken)->getJson('/api/admin/users?unassigned=1')
            ->assertOk()
            ->assertJsonFragment(['id' => $staffId]);

        $this->withToken($adminToken)->getJson("/api/admin/users/{$staffId}")
            ->assertOk()
            ->assertJsonPath('data.email', 'staff.member@eec.test');

        $this->withToken($adminToken)->patchJson("/api/admin/users/{$staffId}", [
            'name' => 'Staff Updated',
            'email' => 'staff.updated@eec.test',
            'role' => 'reception',
            'project_id' => $project->id,
            'status' => 'inactive',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Staff Updated')
            ->assertJsonPath('data.roles.0', 'reception')
            ->assertJsonPath('data.status', 'inactive');

        $this->withToken($adminToken)->deleteJson("/api/admin/users/{$admin->id}")
            ->assertStatus(422);

        $this->withToken($adminToken)->deleteJson("/api/admin/users/{$staffId}")
            ->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $staffId]);
    }

    public function test_admin_can_approve_approve_with_project_and_reject_registrations(): void
    {
        $admin = $this->createUserWithRole('admin');
        $adminToken = $this->loginToken($admin);
        $project = Project::create(['name' => 'Dire Dawa Depot', 'status' => 'active']);

        $regApprove = UserRegistration::create([
            'name' => 'Selam Tesfaye',
            'email' => 'selam@eec.test',
            'project_name' => $project->name,
            'project_id' => $project->id,
            'role' => 'user',
            'password' => 'ChosenPass99!',
            'status' => 'pending',
        ]);

        $regCustomProject = UserRegistration::create([
            'name' => 'Dawit Bekele',
            'email' => 'dawit@eec.test',
            'project_name' => 'Hawassa Bridge Expansion',
            'project_id' => null,
            'role' => 'project-manager',
            'status' => 'pending',
        ]);

        $regReject = UserRegistration::create([
            'name' => 'Reject Candidate',
            'email' => 'reject@eec.test',
            'project_name' => 'Unknown',
            'role' => 'user',
            'status' => 'pending',
        ]);

        $this->withToken($adminToken)->getJson('/api/admin/registrations')
            ->assertOk()
            ->assertJsonPath('counts.pending', 3)
            ->assertJsonCount(3, 'data');

        $this->withToken($adminToken)->postJson("/api/admin/registrations/{$regApprove->id}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('user.email', 'selam@eec.test');

        $this->postJson('/api/login', [
            'email' => 'selam@eec.test',
            'password' => 'ChosenPass99!',
        ])->assertOk()->assertJsonPath('user.email', 'selam@eec.test');

        $this->withToken($adminToken)->postJson("/api/admin/registrations/{$regCustomProject->id}/approve-with-project")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.project.name', 'Hawassa Bridge Expansion');

        $createdProject = Project::where('name', 'Hawassa Bridge Expansion')->first();
        $this->assertNotNull($createdProject);
        $this->assertNotNull($createdProject->manager_id);

        $this->withToken($adminToken)->postJson("/api/admin/registrations/{$regReject->id}/reject")
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected');

        $this->withToken($adminToken)->postJson("/api/admin/registrations/{$regReject->id}/approve")
            ->assertStatus(422);
    }

    public function test_admin_can_list_and_terminate_sessions(): void
    {
        config(['session.driver' => 'database', 'session.lifetime' => 120]);

        $admin = $this->createUserWithRole('admin');
        $staff = $this->createUserWithRole('user');
        $adminToken = $this->loginToken($admin);

        DB::table('sessions')->insert([
            [
                'id' => 'sess-active-1',
                'user_id' => $staff->id,
                'ip_address' => '10.0.0.15',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/126.0.0.0 Safari/537.36',
                'payload' => base64_encode(serialize([])),
                'last_activity' => now()->subMinute()->getTimestamp(),
            ],
            [
                'id' => 'sess-idle-2',
                'user_id' => null,
                'ip_address' => '10.0.0.22',
                'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Safari/604.1',
                'payload' => base64_encode(serialize(['login_web_59ba36addc2b2f9401580f014c7f58ea4e30989d' => $admin->id])),
                'last_activity' => now()->subMinutes(15)->getTimestamp(),
            ],
            [
                'id' => 'sess-expired-3',
                'user_id' => $staff->id,
                'ip_address' => '10.0.0.99',
                'user_agent' => 'Mozilla/5.0 (Linux) Firefox/120.0',
                'payload' => base64_encode(serialize([])),
                'last_activity' => now()->subMinutes(180)->getTimestamp(),
            ],
        ]);

        $this->withToken($adminToken)->getJson('/api/admin/sessions')
            ->assertOk()
            ->assertJsonPath('uses_database', true)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', 'sess-active-1')
            ->assertJsonPath('data.0.status', 'Active')
            ->assertJsonPath('data.0.browser', 'Chrome on Windows')
            ->assertJsonPath('data.0.user.id', $staff->id)
            ->assertJsonPath('data.1.id', 'sess-idle-2')
            ->assertJsonPath('data.1.status', 'Idle')
            ->assertJsonPath('data.1.user.id', $admin->id);

        $this->withToken($adminToken)->deleteJson('/api/admin/sessions/sess-active-1')
            ->assertOk()
            ->assertJsonPath('terminated_count', 1);

        $this->withToken($adminToken)->postJson('/api/admin/sessions/bulk-destroy', [
            'session_ids' => ['sess-idle-2'],
        ])->assertOk()->assertJsonPath('terminated_count', 1);

        $this->withToken($adminToken)->getJson('/api/admin/sessions')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_admin_open_as_impersonation_is_read_only_and_auditable(): void
    {
        $admin = $this->createUserWithRole('admin');
        $otherAdmin = $this->createUserWithRole('admin');
        $project = Project::create(['name' => 'Modjo Hub', 'status' => 'active']);
        $requester = $this->createUserWithRole('user', $project);
        $inactive = User::factory()->create(['status' => 'inactive', 'project_id' => $project->id]);
        $inactive->assignRole('user');

        TravelRequest::create([
            'user_id' => $requester->id,
            'project_id' => $project->id,
            'origin' => 'Addis Ababa',
            'destination' => 'Bahir Dar',
            'passenger_count' => 1,
            'flight_type' => 'national',
            'travel_date' => now()->addDays(5)->toDateString(),
            'purpose' => 'Site visit',
            'status' => 'pending_pm',
        ]);

        $adminToken = $this->loginToken($admin);

        $this->withToken($adminToken)->postJson("/api/admin/impersonation/{$admin->id}/start")->assertForbidden();
        $this->withToken($adminToken)->postJson("/api/admin/impersonation/{$otherAdmin->id}/start")->assertForbidden();
        $this->withToken($adminToken)->postJson("/api/admin/impersonation/{$inactive->id}/start")->assertForbidden();

        $startResponse = $this->withToken($adminToken)->postJson("/api/admin/impersonation/{$requester->id}/start");
        $startResponse->assertOk()
            ->assertJsonPath('user.id', $requester->id)
            ->assertJsonPath('user.impersonating', true)
            ->assertJsonPath('user.impersonator.id', $admin->id);

        $impToken = $startResponse->json('token');

        $this->withToken($impToken)->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.id', $requester->id)
            ->assertJsonPath('user.impersonating', true)
            ->assertJsonPath('user.impersonator.email', $admin->email);

        $this->withToken($impToken)->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('data.role', 'user');

        $this->withToken($impToken)->getJson('/api/travel-requests')
            ->assertOk()
            ->assertJsonPath('data.0.can_edit', false)
            ->assertJsonPath('data.0.can_delete', false);

        $this->withToken($impToken)->postJson('/api/travel-requests', [
            'project_id' => $project->id,
            'destination' => 'Dubai',
            'flight_type' => 'international',
            'travel_date' => now()->addDays(7)->toDateString(),
            'purpose' => 'Blocked write test',
        ])->assertForbidden();

        $this->withToken($impToken)->getJson('/api/admin/users')->assertForbidden();

        $exitResponse = $this->withToken($impToken)->postJson('/api/admin/impersonation/exit');
        $exitResponse->assertOk()
            ->assertJsonPath('user.id', $admin->id)
            ->assertJsonPath('user.impersonating', false);

        $restoredAdminToken = $exitResponse->json('token');

        $this->withToken($restoredAdminToken)->getJson('/api/admin/impersonation/logs')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->withToken($restoredAdminToken)->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('data.role', 'admin')
            ->assertJsonStructure(['data' => ['pending_registrations', 'active_sessions', 'latest_users']]);

        $this->assertSame(2, ImpersonationLog::count());
    }

    public function test_app_version_endpoint_returns_configured_metadata(): void
    {
        config([
            'travel.mobile_app.android_version' => '1.1.0',
            'travel.mobile_app.android_build' => 5,
            'travel.mobile_app.ios_version' => '1.0.4',
            'travel.mobile_app.ios_build' => 4,
            'travel.mobile_app.force_update' => true,
            'travel.mobile_app.release_notes' => 'Added Admin workspace.',
        ]);

        $this->getJson('/api/app-version?platform=android')
            ->assertOk()
            ->assertJsonPath('platform', 'android')
            ->assertJsonPath('version', '1.1.0')
            ->assertJsonPath('build', 5)
            ->assertJsonPath('force_update', true)
            ->assertJsonPath('release_notes', 'Added Admin workspace.')
            ->assertJsonStructure([
                'download_url',
                'android' => ['version', 'build', 'available', 'download_url'],
                'ios' => ['version', 'build', 'available', 'download_url'],
            ]);

        $this->getJson('/api/app-version?platform=ios')
            ->assertOk()
            ->assertJsonPath('platform', 'ios')
            ->assertJsonPath('version', '1.0.4')
            ->assertJsonPath('build', 4)
            ->assertJsonPath('inactivity_timeout_seconds', 120);
    }

    public function test_mobile_token_expires_after_two_minutes_of_inactivity(): void
    {
        $requester = $this->createUserWithRole('user');
        $loginResponse = $this->postJson('/api/login', [
            'email' => $requester->email,
            'password' => 'password',
        ])->assertOk()->assertJsonPath('inactivity_timeout_seconds', 120);

        $token = $loginResponse->json('token');

        // Active request within 2 minutes succeeds and refreshes sliding timer.
        $this->travel(1)->minutes();
        $this->withToken($token)->getJson('/api/dashboard')->assertOk();

        // After 3 minutes without activity, token is rejected with 401 inactivity timeout.
        $this->travel(3)->minutes();
        $this->withToken($token)->getJson('/api/dashboard')
            ->assertStatus(401)
            ->assertJsonPath('reason', 'inactivity_timeout');
    }
}
