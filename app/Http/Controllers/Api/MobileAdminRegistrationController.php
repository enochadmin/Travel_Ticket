<?php

namespace App\Http\Controllers\Api;

use App\Models\Project;
use App\Models\User;
use App\Models\UserRegistration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MobileAdminRegistrationController extends MobileApiController
{
    public function index(Request $request): JsonResponse
    {
        $admin = $this->authenticatedAdmin($request);
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $status = trim((string) $request->input('status', 'pending'));
        if ($status === '') {
            $status = 'pending';
        }

        $query = UserRegistration::with(['user', 'project.manager.roles', 'approver'])->latest();

        if ($status !== 'all' && in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $status);
        }

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('project_name', 'like', "%{$search}%");
            });
        }

        $registrations = $query->get()
            ->map(fn (UserRegistration $registration) => $this->serializeRegistration($registration))
            ->values();

        return response()->json([
            'data' => $registrations->all(),
            'counts' => [
                'pending' => UserRegistration::where('status', 'pending')->count(),
                'approved' => UserRegistration::where('status', 'approved')->count(),
                'rejected' => UserRegistration::where('status', 'rejected')->count(),
            ],
        ]);
    }

    public function approve(Request $request, UserRegistration $userRegistration): JsonResponse
    {
        $admin = $this->authenticatedAdmin($request);
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        if ($error = $this->ensureApprovable($userRegistration)) {
            return $error;
        }

        $project = $userRegistration->project_id ? Project::find($userRegistration->project_id) : null;
        if ($error = $this->ensureProjectManagerAvailable($userRegistration->role, $project)) {
            return $error;
        }

        $user = DB::transaction(function () use ($admin, $userRegistration, $project) {
            $created = $this->createUserFromRegistration($userRegistration, $project);

            $userRegistration->update([
                'status' => 'approved',
                'user_id' => $created->id,
                'approved_by' => $admin->id,
                'approved_at' => now(),
            ]);

            return $created;
        });

        $freshRegistration = $userRegistration->fresh(['user', 'project.manager.roles', 'approver']);

        return response()->json([
            'message' => "Registration for {$userRegistration->name} approved.",
            'data' => $this->serializeRegistration($freshRegistration),
            'user' => $this->serializeAdminUser($user->fresh(['roles', 'project', 'managedProject']), $admin->id),
        ]);
    }

    public function approveWithProject(Request $request, UserRegistration $userRegistration): JsonResponse
    {
        $admin = $this->authenticatedAdmin($request);
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        if ($error = $this->ensureApprovable($userRegistration)) {
            return $error;
        }

        $validated = $request->validate([
            'project_name' => ['nullable', 'string', 'max:255'],
        ]);

        $projectName = trim((string) ($validated['project_name'] ?? $userRegistration->project_name));
        if ($projectName === '') {
            return response()->json(['message' => 'Project name cannot be empty.'], 422);
        }

        $existingProject = Project::whereRaw('LOWER(name) = ?', [strtolower($projectName)])->first();
        if ($error = $this->ensureProjectManagerAvailable($userRegistration->role, $existingProject)) {
            return $error;
        }

        [$user, $createdProject] = DB::transaction(function () use ($admin, $userRegistration, $existingProject, $projectName) {
            $project = $existingProject ?? Project::create([
                'name' => $projectName,
                'status' => 'active',
            ]);

            $created = $this->createUserFromRegistration($userRegistration, $project);

            $userRegistration->update([
                'project_id' => $project->id,
                'project_name' => $project->name,
                'status' => 'approved',
                'user_id' => $created->id,
                'approved_by' => $admin->id,
                'approved_at' => now(),
            ]);

            return [$created, $existingProject === null];
        });

        $freshRegistration = $userRegistration->fresh(['user', 'project.manager.roles', 'approver']);

        return response()->json([
            'message' => $createdProject
                ? "Created project \"{$freshRegistration->project_name}\" and approved {$userRegistration->name}."
                : "Matched project \"{$freshRegistration->project_name}\" and approved {$userRegistration->name}.",
            'data' => $this->serializeRegistration($freshRegistration),
            'user' => $this->serializeAdminUser($user->fresh(['roles', 'project', 'managedProject']), $admin->id),
        ]);
    }

    public function reject(Request $request, UserRegistration $userRegistration): JsonResponse
    {
        $admin = $this->authenticatedAdmin($request);
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        if (! $userRegistration->isPending()) {
            return response()->json(['message' => 'This registration request has already been processed.'], 422);
        }

        $userRegistration->update([
            'status' => 'rejected',
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ]);

        return response()->json([
            'message' => "Registration for {$userRegistration->name} rejected.",
            'data' => $this->serializeRegistration($userRegistration->fresh(['user', 'project.manager.roles', 'approver'])),
        ]);
    }

    private function ensureApprovable(UserRegistration $userRegistration): ?JsonResponse
    {
        if (! $userRegistration->isPending()) {
            return response()->json(['message' => 'This registration request has already been processed.'], 422);
        }

        if (User::where('email', strtolower($userRegistration->email))->exists()) {
            return response()->json(['message' => 'A user with this email address already exists.'], 422);
        }

        return null;
    }

    private function ensureProjectManagerAvailable(string $role, ?Project $project): ?JsonResponse
    {
        if ($role === 'project-manager' && $project && $project->manager_id) {
            return response()->json([
                'message' => 'There is a Project manager already assigned to this project.',
            ], 422);
        }

        return null;
    }

    private function createUserFromRegistration(UserRegistration $userRegistration, ?Project $project): User
    {
        $projectId = $project?->id ?? $userRegistration->project_id;
        $hasPassword = $userRegistration->hasPassword();

        $user = User::create([
            'name' => $userRegistration->name,
            'email' => strtolower($userRegistration->email),
            'password' => $hasPassword ? 'placeholder-password' : 'password',
            'project_id' => $projectId,
            'must_change_password' => ! $hasPassword,
            'email_verified_at' => now(),
            'status' => 'active',
        ]);

        if ($hasPassword) {
            // Preserve the already-hashed password from user_registrations without double-hashing.
            DB::table('users')
                ->where('id', $user->id)
                ->update(['password' => $userRegistration->getRawOriginal('password')]);
        }

        $user->assignRole($userRegistration->role);
        $user->syncPrimaryProjectMembership($projectId);

        if ($userRegistration->role === 'project-manager' && $projectId) {
            Project::whereKey($projectId)
                ->whereNull('manager_id')
                ->update(['manager_id' => $user->id]);
        }

        return $user;
    }

    private function serializeRegistration(UserRegistration $registration): array
    {
        return [
            'id' => $registration->id,
            'name' => $registration->name,
            'email' => $registration->email,
            'project_name' => $registration->project_name,
            'project_id' => $registration->project_id,
            'role' => $registration->role,
            'role_label' => $registration->roleLabel(),
            'status' => $registration->status,
            'uses_custom_project' => $registration->usesCustomProject(),
            'has_password' => $registration->hasPassword(),
            'user' => $this->serializeUserSummary($registration->user),
            'project' => $registration->project ? $this->serializeProject($registration->project) : null,
            'approver' => $this->serializeUserSummary($registration->approver),
            'approved_at' => $this->serializeDateTime($registration->approved_at),
            'created_at' => $this->serializeDateTime($registration->created_at),
        ];
    }
}
