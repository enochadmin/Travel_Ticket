<?php

namespace App\Http\Controllers\Api;

use App\Models\City;
use App\Models\Project;
use App\Models\TravelRequest;
use App\Models\User;
use App\Notifications\TicketStatusUpdated;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class MobileTravelRequestController extends MobileApiController
{
    public function projects(Request $request): JsonResponse
    {
        $user = $this->authenticatedUser($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        if ($user->hasAnyRole(['admin', 'ceo', 'head-office-director', 'commercial-director', 'reception'])) {
            $projects = Project::with('manager.roles')->orderBy('name')->get();
        } else {
            $projectIds = $user->memberProjectIds()
                ->merge($user->approverProjectIds())
                ->unique()
                ->filter()
                ->values();
            $projects = $projectIds->isEmpty()
                ? collect()
                : Project::with('manager.roles')->whereIn('id', $projectIds)->orderBy('name')->get();
        }

        return response()->json([
            'data' => $projects->map(fn (Project $project) => $this->serializeProject($project))->values(),
        ]);
    }

    public function cities(Request $request): JsonResponse
    {
        $user = $this->authenticatedUser($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        $cities = City::active()->ordered()->get(['name', 'region']);

        return response()->json(['data' => $cities]);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $this->authenticatedUser($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        if ($user->hasRole('reception')) {
            return response()->json(['message' => 'Use reception endpoints for approved tickets.'], 403);
        }

        $query = TravelRequest::with(['user.roles', 'project.manager.roles', 'pm', 'hod', 'archivedBy']);
        $viewType = $request->query('view');

        if ($user->hasAnyRole(['admin', 'ceo', 'head-office-director', 'commercial-director'])) {
            if ($user->hasRole('commercial-director') && $viewType === 'personal') {
                $query->where('user_id', $user->id);
            } elseif ($user->hasRole('commercial-director') && $viewType === 'approved') {
                $query->whereIn('status', ['pending_commercial', 'pending_hod']);
            } elseif ($user->hasRole('ceo') && $viewType === 'personal') {
                $query->where('user_id', $user->id);
            } elseif ($user->hasRole('ceo') && $viewType === 'queue') {
                $query->where('status', 'pending_ceo');
            }
        } elseif ($user->hasAnyRole(['project-manager', 'head-office-manager'])) {
            if ($viewType === 'personal') {
                $query->where('user_id', $user->id);
            } else {
                $pmProjectIds = $user->approverProjectIds();
                $query->whereIn('project_id', $pmProjectIds->isEmpty() ? [-1] : $pmProjectIds);
            }
        } else {
            $query->where('user_id', $user->id);
        }

        if ($status = $request->query('status')) {
            if ($status === 'pending') {
                $query->whereIn('status', [
                    'pending_pm',
                    'pending_commercial',
                    'pending_hod',
                    'pending_ceo',
                ]);
            } elseif ($status === 'pending_commercial') {
                $query->whereIn('status', ['pending_commercial', 'pending_hod']);
            } else {
                $query->where('status', $status);
            }
        }

        if ($projectId = $request->query('project_id')) {
            $query->where('project_id', $projectId);
        }

        if ($flightType = $request->query('flight_type')) {
            $query->where('flight_type', $flightType);
        }

        if ($bookingCategory = $request->query('booking_category')) {
            if (in_array($bookingCategory, [TravelRequest::CATEGORY_FOR_SELF, TravelRequest::CATEGORY_ON_BEHALF], true)) {
                $query->where('booking_category', $bookingCategory);
            }
        }

        $keyword = trim((string) $request->query('keyword', ''));
        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('destination', 'like', '%' . $keyword . '%')
                    ->orWhere('origin', 'like', '%' . $keyword . '%')
                    ->orWhere('purpose', 'like', '%' . $keyword . '%')
                    ->orWhere('remarks', 'like', '%' . $keyword . '%')
                    ->orWhere('traveler_name', 'like', '%' . $keyword . '%')
                    ->orWhere('traveler_department', 'like', '%' . $keyword . '%')
                    ->orWhere('phone_number', 'like', '%' . $keyword . '%')
                    ->orWhereHas('user', function ($u) use ($keyword) {
                        $u->where('name', 'like', '%' . $keyword . '%')
                            ->orWhere('email', 'like', '%' . $keyword . '%');
                    })
                    ->orWhereHas('project', function ($p) use ($keyword) {
                        $p->where('name', 'like', '%' . $keyword . '%')
                            ->orWhere('project_code', 'like', '%' . $keyword . '%');
                    });
            });
        }

        $requests = $query->latest()->take(100)->get();

        return response()->json([
            'data' => $requests->map(fn (TravelRequest $travelRequest) => $this->serializeTravelRequest($travelRequest, $user))->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->authenticatedUser($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        if ($user->hasRole('reception')) {
            return response()->json(['message' => 'Reception users cannot create travel requests.'], 403);
        }

        $validated = $this->validateTravelRequest($request);

        $isPrivileged = $user->hasAnyRole(['admin', 'head-office-director', 'commercial-director', 'ceo']);

        if (! $isPrivileged) {
            $allowedProjectIds = $user->memberProjectIds();

            if ($allowedProjectIds->isEmpty() || ! $allowedProjectIds->contains((int) $validated['project_id'])) {
                return response()->json([
                    'message' => 'You can only request travel for a project you are a member of.',
                ], 403);
            }
        }

        $isOnBehalf = (bool) ($validated['is_on_behalf'] ?? false);

        $travelRequest = new TravelRequest($validated);
        $travelRequest->user_id = $user->id;
        $travelRequest->is_on_behalf = $isOnBehalf;
        $travelRequest->booking_category = $isOnBehalf
            ? TravelRequest::CATEGORY_ON_BEHALF
            : TravelRequest::CATEGORY_FOR_SELF;
        $travelRequest->traveler_name = $isOnBehalf ? ($validated['traveler_name'] ?? null) : null;
        $travelRequest->traveler_department = $isOnBehalf ? ($validated['traveler_department'] ?? null) : null;
        $travelRequest->phone_number = $validated['phone_number'] ?? null;

        if (! $user->hasSeenBookingCategoryGuide()) {
            $user->forceFill(['booking_category_guide_seen_at' => now()])->save();
        }

        if (filled($travelRequest->phone_number)) {
            Cache::put('user_last_phone_' . $user->id, $travelRequest->phone_number, now()->addDays(90));
        }

        $travelRequest->load('project.manager.roles');

        $travelRequest->status = $user->hasRole('ceo')
            ? 'approved'
            : (($user->hasAnyRole(['project-manager', 'head-office-manager']) || $travelRequest->project?->managerIsCommercialDirector())
                ? 'pending_commercial'
                : 'pending_pm');
        $travelRequest->save();
        $travelRequest->load(['user.roles', 'project.manager.roles', 'pm', 'hod', 'archivedBy']);

        $this->sendCreatedNotifications($travelRequest, $user);

        return response()->json([
            'message' => 'Travel request submitted successfully.',
            'data' => $this->serializeTravelRequest($travelRequest, $user),
        ], 201);
    }

    public function show(Request $request, TravelRequest $travelRequest): JsonResponse
    {
        $user = $this->authenticatedUser($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        if (! $this->canView($user, $travelRequest)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $travelRequest->load(['user.roles', 'project.manager.roles', 'pm', 'hod', 'archivedBy']);

        return response()->json([
            'data' => $this->serializeTravelRequest($travelRequest, $user),
        ]);
    }

    public function update(Request $request, TravelRequest $travelRequest): JsonResponse
    {
        $user = $this->authenticatedUser($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        if ($user->hasRole('reception')) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $travelRequest->loadMissing(['user.roles', 'project.manager.roles']);

        if ((int) $travelRequest->user_id !== (int) $user->id || ! $this->isInFirstApprovalStage($travelRequest, $user)) {
            return response()->json(['message' => 'Cannot edit this request at this stage.'], 403);
        }

        if (! $user->can('edit own ticket')) {
            return response()->json(['message' => 'You do not have permission to edit requests.'], 403);
        }

        $isPrivileged = $user->hasAnyRole(['admin', 'head-office-director', 'commercial-director', 'ceo']);
        $allowedProjectIds = $isPrivileged ? Project::pluck('id') : $user->memberProjectIds();

        $validated = $this->validateTravelRequest($request, includeProject: false);
        $validated['project_id'] = $request->validate([
            'project_id' => ['required', 'exists:projects,id', Rule::in($allowedProjectIds->all())],
        ])['project_id'];

        $isOnBehalf = (bool) ($validated['is_on_behalf'] ?? false);
        $validated['is_on_behalf'] = $isOnBehalf;
        $validated['booking_category'] = $isOnBehalf
            ? TravelRequest::CATEGORY_ON_BEHALF
            : TravelRequest::CATEGORY_FOR_SELF;
        $validated['traveler_name'] = $isOnBehalf ? ($validated['traveler_name'] ?? null) : null;
        $validated['traveler_department'] = $isOnBehalf ? ($validated['traveler_department'] ?? null) : null;

        $oldStatus = $travelRequest->status;
        $travelRequest->update($validated);

        if (filled($validated['phone_number'] ?? null)) {
            Cache::put('user_last_phone_' . $user->id, $validated['phone_number'], now()->addDays(90));
        }

        $travelRequest->load('project.manager.roles');

        $newStatus = ($user->hasAnyRole(['project-manager', 'head-office-manager']) || $travelRequest->project?->managerIsCommercialDirector())
            ? 'pending_commercial'
            : 'pending_pm';

        if ($newStatus !== $oldStatus) {
            $travelRequest->update(['status' => $newStatus]);

            if ($newStatus === 'pending_commercial') {
                $this->notifyCommercialDirectors(
                    $travelRequest,
                    $user->name . ' updated ticket for ' . $travelRequest->destination . ' — it now awaits your approval.',
                    'warning'
                );
            } else {
                $this->notifyProjectManager(
                    $travelRequest,
                    $user->name . ' updated ticket for ' . $travelRequest->destination . ' awaiting your approval.',
                    'warning'
                );
            }
        }

        return response()->json([
            'message' => 'Travel request updated successfully.',
            'data' => $this->serializeTravelRequest($travelRequest->fresh(['user.roles', 'project.manager.roles', 'pm', 'hod', 'archivedBy']), $user),
        ]);
    }

    public function destroy(Request $request, TravelRequest $travelRequest): JsonResponse
    {
        $user = $this->authenticatedUser($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        if ($user->hasRole('reception')) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        if ((int) $travelRequest->user_id !== (int) $user->id) {
            return response()->json(['message' => 'You can only delete your own requests.'], 403);
        }

        if (! $user->can('delete own ticket')) {
            return response()->json(['message' => 'You do not have permission to delete requests.'], 403);
        }

        $travelRequest->loadMissing('project.manager.roles');

        if (! $this->isInFirstApprovalStage($travelRequest, $user)) {
            return response()->json(['message' => 'You can only delete a ticket that is still pending review (before approval).'], 403);
        }

        $travelRequest->delete();

        return response()->json(['message' => 'Travel request deleted successfully.']);
    }

    public function approve(Request $request, TravelRequest $travelRequest): JsonResponse
    {
        $user = $this->authenticatedUser($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        if ($user->hasRole('reception')) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $pmProjectIds = $user->hasAnyRole(['project-manager', 'head-office-manager'])
            ? $user->approverProjectIds()
            : collect();

        if ($user->hasAnyRole(['project-manager', 'head-office-manager'])
            && $travelRequest->status === 'pending_pm'
            && $pmProjectIds->contains((int) $travelRequest->project_id)) {
            $travelRequest->update([
                'status' => 'pending_commercial',
                'pm_id' => $user->id,
                'pm_approved_at' => now(),
            ]);

            if ($travelRequest->user) {
                $travelRequest->user->notify(new TicketStatusUpdated($travelRequest, 'Your ticket for ' . $travelRequest->destination . ' was approved by your PM and sent to the Director.', 'info'));
            }

            $this->notifyCommercialDirectors(
                $travelRequest,
                'New ticket for ' . $travelRequest->destination . ' was approved by PM and awaits your approval.',
                'warning'
            );

            return response()->json([
                'message' => 'Approved by PM, forwarded to Commercial Director.',
                'data' => $this->serializeTravelRequest($travelRequest->fresh(['user.roles', 'project.manager.roles', 'pm', 'hod', 'archivedBy']), $user),
            ]);
        }

        if ($user->hasAnyRole(['commercial-director', 'admin']) && in_array($travelRequest->status, ['pending_commercial', 'pending_hod'], true)) {
            $nextStatus = $travelRequest->flight_type === 'international' ? 'pending_ceo' : 'approved';

            $travelRequest->update([
                'status' => $nextStatus,
                'hod_id' => $user->id,
                'hod_approved_at' => now(),
            ]);

            if ($nextStatus === 'pending_ceo') {
                foreach (User::role('ceo')->get() as $ceo) {
                    $ceo->notify(new TicketStatusUpdated($travelRequest, 'International ticket for ' . $travelRequest->destination . ' needs CEO approval.', 'warning'));
                }

                return response()->json([
                    'message' => 'Approved by Commercial Director. Forwarded to CEO.',
                    'data' => $this->serializeTravelRequest($travelRequest->fresh(['user.roles', 'project.manager.roles', 'pm', 'hod', 'archivedBy']), $user),
                ]);
            }

            if ($travelRequest->user) {
                $travelRequest->user->notify(new TicketStatusUpdated($travelRequest, 'Your ticket for ' . $travelRequest->destination . ' has been FINALLY APPROVED.', 'success'));
            }

            foreach (User::role('reception')->get() as $reception) {
                $reception->notify(new TicketStatusUpdated($travelRequest, 'A ticket for ' . $travelRequest->destination . ' has been approved and is ready for processing.', 'info'));
            }

            return response()->json([
                'message' => 'Approved by Commercial Director. Request is fully approved.',
                'data' => $this->serializeTravelRequest($travelRequest->fresh(['user.roles', 'project.manager.roles', 'pm', 'hod', 'archivedBy']), $user),
            ]);
        }

        if ($user->hasRole('ceo') && $travelRequest->status === 'pending_ceo') {
            $travelRequest->update(['status' => 'approved']);

            if ($travelRequest->user) {
                $travelRequest->user->notify(new TicketStatusUpdated($travelRequest, 'Your international ticket for ' . $travelRequest->destination . ' has been APPROVED by the CEO.', 'success'));
            }

            foreach (User::role('reception')->get() as $reception) {
                $reception->notify(new TicketStatusUpdated($travelRequest, 'An international ticket for ' . $travelRequest->destination . ' has been approved and is ready for processing.', 'info'));
            }

            return response()->json([
                'message' => 'Approved by CEO. Request is fully approved.',
                'data' => $this->serializeTravelRequest($travelRequest->fresh(['user.roles', 'project.manager.roles', 'pm', 'hod', 'archivedBy']), $user),
            ]);
        }

        return response()->json(['message' => 'Unauthorized action or invalid status.'], 403);
    }

    public function reject(Request $request, TravelRequest $travelRequest): JsonResponse
    {
        $user = $this->authenticatedUser($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        if ($user->hasRole('reception')) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $reason = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ])['rejection_reason'];

        $pmProjectIds = $user->hasAnyRole(['project-manager', 'head-office-manager'])
            ? $user->approverProjectIds()
            : collect();

        if ($user->hasAnyRole(['project-manager', 'head-office-manager'])
            && $travelRequest->status === 'pending_pm'
            && $pmProjectIds->contains((int) $travelRequest->project_id)) {
            $travelRequest->update([
                'status' => 'rejected',
                'pm_id' => $user->id,
                'rejection_reason' => $reason,
            ]);

            if ($travelRequest->user) {
                $travelRequest->user->notify(new TicketStatusUpdated($travelRequest, 'Your ticket for ' . $travelRequest->destination . ' was REJECTED by your PM. Reason: ' . $reason, 'error'));
            }

            return response()->json([
                'message' => 'Request rejected by PM.',
                'data' => $this->serializeTravelRequest($travelRequest->fresh(['user.roles', 'project.manager.roles', 'pm', 'hod', 'archivedBy']), $user),
            ]);
        }

        if ($user->hasAnyRole(['commercial-director', 'admin']) && in_array($travelRequest->status, ['pending_commercial', 'pending_hod'], true)) {
            $travelRequest->update([
                'status' => 'rejected',
                'hod_id' => $user->id,
                'rejection_reason' => $reason,
            ]);

            if ($travelRequest->user) {
                $travelRequest->user->notify(new TicketStatusUpdated($travelRequest, 'Your ticket for ' . $travelRequest->destination . ' was REJECTED by the Director. Reason: ' . $reason, 'error'));
            }

            return response()->json([
                'message' => 'Request rejected by Commercial Director.',
                'data' => $this->serializeTravelRequest($travelRequest->fresh(['user.roles', 'project.manager.roles', 'pm', 'hod', 'archivedBy']), $user),
            ]);
        }

        if ($user->hasRole('ceo') && $travelRequest->status === 'pending_ceo') {
            $travelRequest->update([
                'status' => 'rejected',
                'rejection_reason' => $reason,
            ]);

            if ($travelRequest->user) {
                $travelRequest->user->notify(new TicketStatusUpdated($travelRequest, 'Your international ticket for ' . $travelRequest->destination . ' was REJECTED by the CEO. Reason: ' . $reason, 'error'));
            }

            return response()->json([
                'message' => 'Request rejected by CEO.',
                'data' => $this->serializeTravelRequest($travelRequest->fresh(['user.roles', 'project.manager.roles', 'pm', 'hod', 'archivedBy']), $user),
            ]);
        }

        return response()->json(['message' => 'Unauthorized action or invalid status.'], 403);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateTravelRequest(Request $request, bool $includeProject = true): array
    {
        $rules = [
            'is_on_behalf' => ['sometimes', 'boolean'],
            'traveler_name' => ['required_if:is_on_behalf,1,true', 'nullable', 'string', 'max:255'],
            'traveler_department' => ['nullable', 'string', 'max:255'],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'destination' => ['required', 'string', 'max:255', Rule::exists('cities', 'name')->where('is_active', true)],
            'origin' => ['required', 'string', 'max:255', Rule::exists('cities', 'name')->where('is_active', true)],
            'passenger_count' => ['required', 'integer', 'min:1', 'max:50'],
            'flight_type' => ['required', Rule::in(['national', 'international'])],
            'travel_date' => ['required', 'date'],
            'return_date' => ['nullable', 'date', 'after_or_equal:travel_date'],
            'purpose' => ['required', 'string'],
            'remarks' => ['nullable', 'string'],
        ];

        if ($includeProject) {
            $rules['project_id'] = ['required', 'exists:projects,id'];
        }

        $validated = $request->validate($rules);

        $additionalCount = max(0, (int) $validated['passenger_count'] - 1);
        if ($additionalCount > 0) {
            $request->validate([
                'additional_passengers' => ['required', 'array', 'size:' . $additionalCount],
                'additional_passengers.*' => ['required', 'string', 'max:255'],
            ]);
            $validated['additional_passengers'] = array_values(
                array_map('trim', $request->input('additional_passengers', []))
            );
        } else {
            $validated['additional_passengers'] = null;
        }

        return $validated;
    }

    private function canView(User $user, TravelRequest $travelRequest): bool
    {
        if ($user->hasRole('reception')) {
            return $travelRequest->status === 'approved' || $travelRequest->archived_at !== null;
        }

        if ($user->hasAnyRole(['admin', 'ceo', 'head-office-director', 'commercial-director'])) {
            return true;
        }

        if ($user->hasAnyRole(['project-manager', 'head-office-manager'])) {
            $pmProjectIds = $user->approverProjectIds();

            return (int) $travelRequest->user_id === (int) $user->id
                || $pmProjectIds->contains((int) $travelRequest->project_id);
        }

        return (int) $travelRequest->user_id === (int) $user->id;
    }

    private function sendCreatedNotifications(TravelRequest $travelRequest, User $user): void
    {
        if ($travelRequest->status === 'approved') {
            $pm = $travelRequest->project?->resolveManager();
            if ($pm) {
                $pm->notify(new TicketStatusUpdated(
                    $travelRequest,
                    'CEO requested a ticket for ' . $travelRequest->destination . '. It is already approved (info only).',
                    'info'
                ));
            }

            foreach (User::role('commercial-director')->get() as $director) {
                $director->notify(new TicketStatusUpdated(
                    $travelRequest,
                    'CEO requested a ticket for ' . $travelRequest->destination . '. It is already approved (info only).',
                    'info'
                ));
            }

            foreach (User::role('reception')->get() as $reception) {
                $reception->notify(new TicketStatusUpdated(
                    $travelRequest,
                    'CEO ticket for ' . $travelRequest->destination . ' is approved and ready for processing.',
                    'info'
                ));
            }

            return;
        }

        if ($travelRequest->status === 'pending_pm') {
            $this->notifyProjectManager(
                $travelRequest,
                $user->name . ' submitted a new ticket for ' . $travelRequest->destination . ' awaiting your approval.',
                'warning'
            );
        } elseif ($travelRequest->status === 'pending_commercial') {
            $this->notifyCommercialDirectors(
                $travelRequest,
                'New ticket for ' . $travelRequest->destination . ' from PM ' . $user->name . ' awaits your approval.',
                'warning'
            );
        }
    }
}
