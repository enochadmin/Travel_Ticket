<?php

namespace App\Http\Controllers\Api;

use App\Models\Project;
use App\Models\User;
use App\Models\UserRegistration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class MobileAdminUserController extends MobileApiController
{
    public function meta(Request $request): JsonResponse
    {
        $admin = $this->authenticatedAdmin($request);
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        return response()->json($this->metaPayload());
    }

    public function index(Request $request): JsonResponse
    {
        $admin = $this->authenticatedAdmin($request);
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $query = User::with(['roles', 'project', 'managedProject']);

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->boolean('unassigned')) {
            $query->whereNull('project_id');
        }

        $role = trim((string) $request->input('role', ''));
        if ($role !== '') {
            $query->whereHas('roles', fn ($q) => $q->where('name', $role));
        }

        $status = trim((string) $request->input('status', ''));
        if (in_array($status, ['active', 'inactive'], true)) {
            $query->where('status', $status);
        }

        $users = $query->orderBy('name')->get()
            ->map(fn (User $user) => $this->serializeAdminUser($user, $admin->id))
            ->values();

        return response()->json([
            'data' => $users->all(),
            'meta' => array_merge($this->metaPayload(), [
                'total' => $users->count(),
            ]),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $admin = $this->authenticatedAdmin($request);
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'string', 'exists:roles,name'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'password' => ['nullable', 'string', 'min:8'],
            'job_title' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ]);

        $projectId = isset($validated['project_id']) ? (int) $validated['project_id'] : null;
        $this->guardProjectManagerAssignment($validated['role'], $projectId);

        $hasCustomPassword = ! empty($validated['password']);

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'password' => $hasCustomPassword ? $validated['password'] : 'password',
            'project_id' => $projectId,
            'must_change_password' => ! $hasCustomPassword,
            'job_title' => $validated['job_title'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'status' => $validated['status'] ?? 'active',
        ]);

        $user->assignRole($validated['role']);
        $this->syncProjectAndManager($user, $validated['role'], $projectId);

        $freshUser = $user->fresh(['roles', 'project', 'managedProject']);

        return response()->json([
            'message' => 'User created successfully.',
            'data' => $this->serializeAdminUser($freshUser, $admin->id),
        ], 201);
    }

    public function show(Request $request, User $user): JsonResponse
    {
        $admin = $this->authenticatedAdmin($request);
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $requestedProjectName = UserRegistration::where('user_id', $user->id)->value('project_name');

        return response()->json([
            'data' => array_merge($this->serializeAdminUser($user, $admin->id), [
                'requested_project_name' => $requestedProjectName,
            ]),
        ]);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $admin = $this->authenticatedAdmin($request);
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['required', 'string', 'exists:roles,name'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'job_title' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ]);

        $projectId = array_key_exists('project_id', $validated)
            ? ($validated['project_id'] !== null ? (int) $validated['project_id'] : null)
            : ($user->project_id ? (int) $user->project_id : null);

        $this->guardProjectManagerAssignment($validated['role'], $projectId, $user);

        $wasPm = $user->hasRole('project-manager');

        $payload = [
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'project_id' => $projectId,
        ];

        if (array_key_exists('job_title', $validated)) {
            $payload['job_title'] = $validated['job_title'];
        }

        if (array_key_exists('phone', $validated)) {
            $payload['phone'] = $validated['phone'];
        }

        if (array_key_exists('status', $validated)) {
            $payload['status'] = $validated['status'];
        }

        if (! empty($validated['password'])) {
            $payload['password'] = $validated['password'];
            $payload['must_change_password'] = false;
        }

        $user->update($payload);
        $user->syncRoles([$validated['role']]);
        $this->syncProjectAndManager($user, $validated['role'], $projectId, $wasPm);

        $freshUser = $user->fresh(['roles', 'project', 'managedProject']);

        return response()->json([
            'message' => 'User updated successfully.',
            'data' => $this->serializeAdminUser($freshUser, $admin->id),
        ]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        $admin = $this->authenticatedAdmin($request);
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        if ((int) $user->id === (int) $admin->id) {
            return response()->json(['message' => 'You cannot delete your own account.'], 422);
        }

        Project::where('manager_id', $user->id)->update(['manager_id' => null]);
        $user->delete();

        return response()->json(['message' => 'User deleted successfully.']);
    }

    private function metaPayload(): array
    {
        return [
            'roles' => Role::orderBy('name')->pluck('name')->values()->all(),
            'projects' => Project::with(['manager.roles'])
                ->orderBy('name')
                ->get()
                ->map(fn (Project $project) => array_merge($this->serializeProject($project), [
                    'manager' => $project->manager ? $this->serializeUserSummary($project->manager) : null,
                ]))
                ->values()
                ->all(),
        ];
    }

    private function guardProjectManagerAssignment(string $role, ?int $projectId, ?User $editingUser = null): void
    {
        if ($role !== 'project-manager' || ! $projectId) {
            return;
        }

        $project = Project::find($projectId);
        if ($project && $project->manager_id && (! $editingUser || (int) $project->manager_id !== (int) $editingUser->id)) {
            throw ValidationException::withMessages([
                'project_id' => 'There is a Project manager already assigned.',
            ]);
        }
    }

    private function syncProjectAndManager(User $user, string $role, ?int $projectId, bool $wasPm = false): void
    {
        $user->syncPrimaryProjectMembership($projectId);

        if ($role === 'project-manager') {
            Project::where('manager_id', $user->id)
                ->when($projectId, fn ($q) => $q->where('id', '!=', $projectId))
                ->update(['manager_id' => null]);

            if ($projectId) {
                Project::whereKey($projectId)
                    ->whereNull('manager_id')
                    ->update(['manager_id' => $user->id]);
            }

            return;
        }

        if ($wasPm && ! in_array($role, ['commercial-director', 'head-office-manager'], true)) {
            Project::where('manager_id', $user->id)->update(['manager_id' => null]);
        }
    }
}
