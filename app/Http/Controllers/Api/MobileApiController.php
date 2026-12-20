<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\TravelRequest;
use App\Models\User;
use App\Notifications\TicketStatusUpdated;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

abstract class MobileApiController extends Controller
{
    protected function authenticatedUser(Request $request): User|JsonResponse
    {
        $header = (string) $request->bearerToken();
        $decoded = base64_decode($header, true);

        if (! $decoded || ! str_contains($decoded, '|')) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        [$userId, $signature] = explode('|', $decoded, 2);
        $user = User::with(['roles', 'permissions', 'project'])->find($userId);

        if (! $user || ! hash_equals($this->signatureFor($user), $signature)) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if ($user->status === 'inactive') {
            return response()->json(['message' => 'Your account is inactive. Please contact an administrator.'], 403);
        }

        Auth::setUser($user);

        return $user;
    }

    protected function tokenFor(User $user): string
    {
        return base64_encode($user->id . '|' . $this->signatureFor($user));
    }

    protected function serializeUser(User $user): array
    {
        $user->loadMissing(['roles', 'permissions']);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'job_title' => $user->job_title,
            'status' => $user->status ?? 'active',
            'project_id' => $user->project_id,
            'initials' => $user->initials(),
            'avatar_url' => $user->avatarUrl(),
            'roles' => $user->roles->pluck('name')->values()->all(),
            'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
        ];
    }

    protected function serializeUserSummary(?User $user): ?array
    {
        if (! $user) {
            return null;
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'job_title' => $user->job_title,
            'initials' => $user->initials(),
        ];
    }

    protected function serializeProject(Project $project): array
    {
        return [
            'id' => $project->id,
            'name' => $project->name,
            'project_code' => $project->project_code,
            'location' => $project->location,
            'region' => $project->region,
            'discipline' => $project->discipline,
            'status' => $project->status,
            'manager_is_commercial_director' => $project->managerIsCommercialDirector(),
        ];
    }

    protected function serializeTravelRequest(TravelRequest $travelRequest, ?User $viewer = null): array
    {
        $travelRequest->loadMissing(['user.roles', 'project.manager.roles', 'pm', 'hod', 'archivedBy']);

        $viewer ??= Auth::user();
        $flags = $viewer ? $this->actionFlags($viewer, $travelRequest) : [
            'can_edit' => false,
            'can_delete' => false,
            'can_approve' => false,
            'can_reject' => false,
        ];

        return [
            'id' => $travelRequest->id,
            'origin' => $travelRequest->origin,
            'destination' => $travelRequest->destination,
            'passenger_count' => (int) $travelRequest->passenger_count,
            'additional_passengers' => $travelRequest->additionalPassengerNames(),
            'all_passenger_names' => $travelRequest->allPassengerNames(),
            'primary_traveler_name' => $travelRequest->primaryTravelerName(),
            'flight_type' => $travelRequest->flight_type ?? 'national',
            'travel_date' => $this->serializeDate($travelRequest->travel_date),
            'return_date' => $this->serializeDate($travelRequest->return_date),
            'purpose' => $travelRequest->purpose,
            'remarks' => $travelRequest->remarks,
            'status' => $travelRequest->status,
            'rejection_reason' => $travelRequest->rejection_reason,
            'is_on_behalf' => (bool) $travelRequest->is_on_behalf,
            'booking_category' => $travelRequest->booking_category,
            'booking_category_label' => $travelRequest->bookingCategoryLabel(),
            'traveler_name' => $travelRequest->traveler_name,
            'traveler_department' => $travelRequest->traveler_department,
            'phone_number' => $travelRequest->phone_number,
            'pm_approved_at' => $this->serializeDateTime($travelRequest->pm_approved_at),
            'hod_approved_at' => $this->serializeDateTime($travelRequest->hod_approved_at),
            'archived_at' => $this->serializeDateTime($travelRequest->archived_at),
            'created_at' => $this->serializeDateTime($travelRequest->created_at),
            'project' => $travelRequest->project ? $this->serializeProject($travelRequest->project) : null,
            'user' => $travelRequest->user ? $this->serializeUser($travelRequest->user) : null,
            'pm' => $this->serializeUserSummary($travelRequest->pm),
            'hod' => $this->serializeUserSummary($travelRequest->hod),
            'archived_by' => $this->serializeUserSummary($travelRequest->archivedBy),
            ...$flags,
        ];
    }

    /**
     * @return array{can_edit: bool, can_delete: bool, can_approve: bool, can_reject: bool}
     */
    protected function actionFlags(User $user, TravelRequest $travelRequest): array
    {
        $isOwner = (int) $travelRequest->user_id === (int) $user->id;
        $isFirstStage = $this->isInFirstApprovalStage($travelRequest, $user);

        $canEdit = ! $user->hasRole('reception')
            && $isOwner
            && $isFirstStage
            && $user->can('edit own ticket');

        $canDelete = ! $user->hasRole('reception')
            && $isOwner
            && $isFirstStage
            && $user->can('delete own ticket');

        $canApprove = false;
        $canReject = false;

        if ($user->hasRole('reception')) {
            $canReject = $travelRequest->status === 'approved';
        } else {
            $pmProjectIds = $user->hasAnyRole(['project-manager', 'head-office-manager'])
                ? $user->approverProjectIds()
                : collect();

            if ($user->hasAnyRole(['project-manager', 'head-office-manager'])
                && $travelRequest->status === 'pending_pm'
                && $pmProjectIds->contains((int) $travelRequest->project_id)) {
                $canApprove = true;
                $canReject = true;
            } elseif ($user->hasAnyRole(['commercial-director', 'admin'])
                && in_array($travelRequest->status, ['pending_commercial', 'pending_hod'], true)) {
                $canApprove = true;
                $canReject = true;
            } elseif ($user->hasRole('ceo') && $travelRequest->status === 'pending_ceo') {
                $canApprove = true;
                $canReject = true;
            }
        }

        return [
            'can_edit' => $canEdit,
            'can_delete' => $canDelete,
            'can_approve' => $canApprove,
            'can_reject' => $canReject,
        ];
    }

    protected function isInFirstApprovalStage(TravelRequest $travelRequest, User $owner): bool
    {
        if ($travelRequest->status === 'pending_pm') {
            return true;
        }

        if ($travelRequest->status === 'pending_commercial') {
            return $owner->hasAnyRole(['project-manager', 'head-office-manager'])
                || (bool) $travelRequest->project?->managerIsCommercialDirector();
        }

        return false;
    }

    protected function resolveCachedPhone(User $user): ?string
    {
        $cached = Cache::get('user_last_phone_' . $user->id);
        if (filled($cached)) {
            return (string) $cached;
        }

        $lastUsed = TravelRequest::where('user_id', $user->id)
            ->whereNotNull('phone_number')
            ->latest('id')
            ->value('phone_number');

        if (filled($lastUsed)) {
            Cache::put('user_last_phone_' . $user->id, $lastUsed, now()->addDays(90));
            return (string) $lastUsed;
        }

        return filled($user->phone) ? (string) $user->phone : null;
    }

    protected function notifyCommercialDirectors(TravelRequest $travelRequest, string $message, string $type): void
    {
        $directors = User::role('commercial-director')->get();

        foreach ($directors as $director) {
            $director->notify(new TicketStatusUpdated($travelRequest, $message, $type));
        }

        if ($directors->isEmpty()) {
            $fallbackEmail = config('travel.commercial_director_email');
            if ($fallbackEmail) {
                Notification::route('mail', $fallbackEmail)
                    ->notify(new TicketStatusUpdated($travelRequest, $message, $type));
            }
        }
    }

    protected function notifyProjectManager(TravelRequest $travelRequest, string $message, string $type): void
    {
        $pm = $travelRequest->project?->resolveManager();

        if ($pm) {
            $pm->notify(new TicketStatusUpdated($travelRequest, $message, $type));
        }
    }

    protected function serializeDate(mixed $value): ?string
    {
        if (! $value) {
            return null;
        }

        return method_exists($value, 'format') ? $value->format('Y-m-d') : (string) $value;
    }

    protected function serializeDateTime(mixed $value): ?string
    {
        if (! $value) {
            return null;
        }

        return method_exists($value, 'toIso8601String') ? $value->toIso8601String() : (string) $value;
    }

    private function signatureFor(User $user): string
    {
        return hash_hmac(
            'sha256',
            $user->id . '|' . $user->password,
            (string) config('app.key')
        );
    }
}
