<?php

namespace App\Http\Controllers;

use App\Models\TravelRequest;
use App\Models\Project;
use App\Models\User;
use App\Models\City;
use App\Notifications\TicketStatusUpdated;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;

class TravelRequestController extends Controller
{
    private function notifyCommercialDirectors(TravelRequest $travelRequest, string $message, string $type = 'warning'): void
    {
        $travelRequest->loadMissing('project', 'user');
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

    private function notifyProjectManager(TravelRequest $travelRequest, string $message, string $type = 'warning'): void
    {
        $travelRequest->loadMissing('project', 'user');
        $pm = $travelRequest->project?->resolveManager();

        if ($pm) {
            $pm->notify(new TicketStatusUpdated($travelRequest, $message, $type));
        }
    }

    private function citiesForSelect(?string ...$includeNames)
    {
        $cities = City::active()->ordered()->get();

        foreach (array_filter($includeNames) as $name) {
            if (!$cities->contains('name', $name)) {
                $cities->push(new City(['name' => $name, 'region' => null, 'is_active' => false]));
            }
        }

        return $cities->sortBy('name')->values();
    }

    private function requestableProjectsFor(User $user)
    {
        $projectIds = $user->memberProjectIds();

        if ($projectIds->isEmpty()) {
            return collect();
        }

        return Project::whereIn('id', $projectIds)->orderBy('name')->get();
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        if ($user->hasRole('reception')) {
            return redirect()->route('reception.tickets.index');
        }
        $query = TravelRequest::with(['user', 'project']);
        $viewType = $request->query('view');
        $outdatedFilter = trim((string) $request->query('outdated', ''));
        $isDeletedView = $user->hasRole('commercial-director') && $viewType === 'deleted';

        if ($isDeletedView) {
            $query = TravelRequest::onlyTrashed()->with(['user', 'project', 'deletedBy']);
        } elseif ($user->hasRole('commercial-director')) {
            if ($viewType === 'personal') {
                $query->where('user_id', $user->id);
            } elseif ($viewType === 'all' || $outdatedFilter !== '') {
                // Total / Outdated cleanup view: evaluate all unprocessed queues unless explicitly filtered by status.
            } elseif (($viewType === 'approved' || $viewType === null) && ! $request->filled('status')) {
                // Default Travel Requests tab and "approved" history: only requests approved by the PM
                // (i.e. awaiting the Commercial Director's decision). Explicit ?status= filters take precedence.
                $query->where('status', 'pending_commercial');
            }
        } elseif ($user->hasAnyRole(['admin', 'ceo', 'head-office-director'])) {
            // Unrestricted roles see everything (filters below still apply).
        } elseif ($user->hasAnyRole(['project-manager', 'head-office-manager'])) {
            if ($viewType === 'personal') {
                $query->where('user_id', $user->id);
            } else {
                // PMs / Head Office Managers see requests from every project they manage
                $pmProjectIds = $user->approverProjectIds();
                $query->whereIn('project_id', $pmProjectIds->isEmpty() ? [-1] : $pmProjectIds);
            }
        } else {
            // Regular users see only their own
            $query->where('user_id', $user->id);
        }

        // Filters
        $status = $request->query('status');
        $flightType = $request->query('flight_type');
        $projectId = $request->query('project_id');
        $headOfficeOnly = $request->boolean('head_office_only');
        $delegatedOnly = $request->boolean('delegated_only');
        $bookingCategory = $request->query('booking_category');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');
        $keyword = trim((string) $request->query('keyword', ''));

        if ($status) {
            if ($status === 'pending') {
                // Handle "pending" as a special filter for all pending statuses
                $query->whereIn('status', [
                    'pending_pm',
                    'pending_commercial',
                    'pending_hod',
                    'pending_ceo',
                ]);
            } else {
                $query->where('status', $status);
            }
        }

        if ($projectId) {
            $query->where('project_id', $projectId);
        }

        // Head-office-only view: restrict to records whose project is a head-office
        // department (discipline = Head-Office, or legacy head-office naming).
        if ($headOfficeOnly) {
            $query->forHeadOffice();
        }

        if ($delegatedOnly) {
            $query->where('is_on_behalf', true);
        }

        if (in_array($bookingCategory, [TravelRequest::CATEGORY_FOR_SELF, TravelRequest::CATEGORY_ON_BEHALF], true)) {
            $query->where('booking_category', $bookingCategory);
        }

        if ($flightType) {
            $query->where('flight_type', $flightType);
        }

        if ($dateFrom) {
            $query->whereDate('travel_date', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('travel_date', '<=', $dateTo);
        }

        if (! $isDeletedView && $user->hasRole('commercial-director') && $outdatedFilter !== '') {
            if ($outdatedFilter === 'past_due') {
                $query->pastTravelDateUnprocessed();
            } else {
                $days = is_numeric($outdatedFilter) && (int) $outdatedFilter > 1
                    ? (int) $outdatedFilter
                    : 10;
                $query->outdatedUnprocessed($days);
            }
        }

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
                        $p->where('name', 'like', '%' . $keyword . '%');
                    });
            });
        }

        $projects = collect();
        if ($user->hasAnyRole(['admin', 'ceo', 'head-office-director', 'commercial-director'])) {
            $projects = Project::orderBy('name')->get();
        } else {
            $projects = $this->requestableProjectsFor($user);
        }

        $filters = [
            'status' => $status,
            'project_id' => $projectId,
            'head_office_only' => $headOfficeOnly,
            'delegated_only' => $delegatedOnly,
            'booking_category' => $bookingCategory,
            'flight_type' => $flightType,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'keyword' => $keyword,
            'view' => $viewType,
            'outdated' => $outdatedFilter,
        ];

        $deletedCount = $user->hasRole('commercial-director')
            ? TravelRequest::onlyTrashed()->count()
            : 0;
        $showCmCleanupGuide = $user->hasRole('commercial-director')
            && ! $user->hasSeenCmCleanupGuide();

        $travelRequests = ($isDeletedView ? $query->latest('deleted_at') : $query->latest())
            ->paginate(10)
            ->withQueryString();

        return view('travel_requests.index', compact(
            'travelRequests',
            'projects',
            'filters',
            'isDeletedView',
            'deletedCount',
            'showCmCleanupGuide'
        ));
    }

    public function create(Request $request)
    {
        if (Auth::user()->hasRole('reception')) {
            abort(403);
        }
        $user = Auth::user();
        $project_id = $request->query('project_id');
        $preselectedProject = null;
        $projects = collect();

        $isPrivileged = $user->hasAnyRole(['admin', 'head-office-director', 'commercial-director', 'ceo']);

        // Restricted users (regular + PM) can only raise for projects they belong to.
        if (!$isPrivileged) {
            $allowedProjects = $this->requestableProjectsFor($user);

            if ($allowedProjects->isEmpty()) {
                return redirect()->route('travel-requests.index')
                    ->with('error', 'You are not assigned to a project yet. Please contact an admin to add you to a project.');
            }

            if ($project_id && !$allowedProjects->contains('id', (int) $project_id)) {
                abort(403, 'Unauthorized project selection.');
            }

            if ($allowedProjects->count() === 1) {
                $preselectedProject = $allowedProjects->first();
            } else {
                $projects = $allowedProjects;
            }

            $cities = $this->citiesForSelect(old('origin'), old('destination'));
            $cachedPhone = $this->resolveCachedPhone($user);
            $showBookingCategoryPopup = ! $user->hasSeenBookingCategoryGuide() && ! session()->has('errors');

            return view('travel_requests.create', compact('preselectedProject', 'projects', 'cities', 'cachedPhone', 'showBookingCategoryPopup'));
        }

        // Privileged roles can select any project (or use a preselected one)
        if ($project_id) {
            $preselectedProject = Project::findOrFail($project_id);
        } else {
            $projects = Project::orderBy('name')->get();
        }

        $cities = $this->citiesForSelect(old('origin'), old('destination'));
        $cachedPhone = $this->resolveCachedPhone($user);
        $showBookingCategoryPopup = ! $user->hasSeenBookingCategoryGuide() && ! session()->has('errors');

        return view('travel_requests.create', compact('preselectedProject', 'projects', 'cities', 'cachedPhone', 'showBookingCategoryPopup'));
    }

    public function store(Request $request)
    {
        if (Auth::user()->hasRole('reception')) {
            abort(403);
        }
        $validated = $this->validateTravelRequest($request);

        $user = Auth::user();
        $isPrivileged = $user->hasAnyRole(['admin', 'head-office-director', 'commercial-director', 'ceo']);

        if (!$isPrivileged) {
            $allowedProjectIds = $this->requestableProjectsFor($user)->pluck('id');

            if ($allowedProjectIds->isEmpty()) {
                return back()->withErrors([
                    'project_id' => 'You are not assigned to a project yet. Please contact an admin.',
                ])->withInput();
            }

            if (!$allowedProjectIds->contains((int) $validated['project_id'])) {
                return back()->withErrors([
                    'project_id' => 'You can only request travel for a project you are a member of.',
                ])->withInput();
            }
        }

        $travelRequest = new TravelRequest($validated);
        $travelRequest->user_id = Auth::id();
        $travelRequest->is_on_behalf = (bool) ($validated['is_on_behalf'] ?? false);
        $travelRequest->booking_category = $travelRequest->is_on_behalf
            ? TravelRequest::CATEGORY_ON_BEHALF
            : TravelRequest::CATEGORY_FOR_SELF;
        $travelRequest->traveler_name = $travelRequest->is_on_behalf ? ($validated['traveler_name'] ?? null) : null;
        $travelRequest->traveler_department = $travelRequest->is_on_behalf ? ($validated['traveler_department'] ?? null) : null;
        $travelRequest->phone_number = $validated['phone_number'] ?? null;
        $travelRequest->project_id = $request->project_id;

        if (! $user->hasSeenBookingCategoryGuide()) {
            $user->forceFill(['booking_category_guide_seen_at' => now()])->save();
        }

        if (filled($travelRequest->phone_number)) {
            Cache::put('user_last_phone_' . $user->id, $travelRequest->phone_number, now()->addDays(90));
        }
        $travelRequest->origin = $validated['origin'];
        $travelRequest->passenger_count = $validated['passenger_count'];
        $travelRequest->flight_type = $validated['flight_type'];
        // If the requester is CEO, auto-approve and notify PM/Commercial as info + Reception to process.
        if ($user->hasRole('ceo')) {
            $travelRequest->status = 'approved';
            $travelRequest->save();

            $travelRequest->load('project');
            $pm = $travelRequest->project?->resolveManager();
            if ($pm) {
                $pm->notify(new TicketStatusUpdated(
                    $travelRequest,
                    'CEO requested a ticket for ' . $travelRequest->destination . '. It is already approved (info only).',
                    'info'
                ));
            }

            $commercialManagers = User::role('commercial-director')->get();
            foreach ($commercialManagers as $director) {
                $director->notify(new TicketStatusUpdated(
                    $travelRequest,
                    'CEO requested a ticket for ' . $travelRequest->destination . '. It is already approved (info only).',
                    'info'
                ));
            }

            $receptions = User::role('reception')->get();
            foreach ($receptions as $reception) {
                $reception->notify(new TicketStatusUpdated(
                    $travelRequest,
                    'CEO ticket for ' . $travelRequest->destination . ' is approved and ready for processing.',
                    'info'
                ));
            }

            return redirect()->route('travel-requests.index')->with('success', 'CEO request auto-approved and sent to Reception.');
        }

        // Skip the PM approval stage when the requester is a Project Manager or Head Office
        // Manager, or when the project's assigned manager is a Commercial Director (no PM
        // assigned to the project — the request goes straight to the Commercial Director).
        if ($user->hasAnyRole(['project-manager', 'head-office-manager']) || $travelRequest->project->managerIsCommercialDirector()) {
            $travelRequest->status = 'pending_commercial';
        } else {
            $travelRequest->status = 'pending_pm';
        }
        $travelRequest->save();
        $travelRequest->load('project');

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

        return redirect()->route('travel-requests.index')->with('success', 'Travel request submitted successfully.');
    }

    public function show(TravelRequest $travelRequest)
    {
        if (Auth::user()->hasRole('reception')) {
            abort(403);
        }
        $user = Auth::user();
        $pmProjectIds = $user->hasAnyRole(['project-manager', 'head-office-manager']) ? $user->approverProjectIds() : collect();

        if (
            ! $user->hasRole('admin') && ! $user->hasRole('ceo') && ! $user->hasRole('commercial-director') && ! $user->hasRole('head-office-director') &&
            ! ($user->hasAnyRole(['project-manager', 'head-office-manager']) && $pmProjectIds->contains((int) $travelRequest->project_id)) &&
            $travelRequest->user_id != $user->id
        ) {
            abort(403);
        }

        $travelRequest->load(['user.roles', 'project', 'pm', 'hod']);

        return view('travel_requests.show', compact('travelRequest'));
    }

    public function edit(TravelRequest $travelRequest)
    {
        if (Auth::user()->hasRole('reception')) {
            abort(403);
        }
        if ($travelRequest->user_id != Auth::id() || ($travelRequest->status !== 'pending_pm' && $travelRequest->status !== 'pending_commercial')) {
            abort(403, 'Cannot edit this request at this stage.');
        }

        // Only allow edit before the first approval stage:
        // - Regular users: only while pending_pm
        // - PM requester (skips PM stage): allow while pending_commercial
        // - CD-managed project (no PM): pending_commercial IS the first stage
        if ($travelRequest->status === 'pending_commercial'
            && !Auth::user()->hasAnyRole(['project-manager', 'head-office-manager'])
            && ! $travelRequest->project?->managerIsCommercialDirector()) {
            abort(403, 'Cannot edit this request after PM approval.');
        }

        $cities = $this->citiesForSelect(
            old('origin', $travelRequest->origin),
            old('destination', $travelRequest->destination)
        );

        // The project can be changed while editing — limited to the projects the
        // user is assigned to (privileged roles may pick any project, like on create).
        $user = Auth::user();
        $isPrivileged = $user->hasAnyRole(['admin', 'head-office-director', 'commercial-director', 'ceo']);

        $projects = $isPrivileged
            ? Project::orderBy('name')->get()
            : $this->requestableProjectsFor($user)
                ->push($travelRequest->project)
                ->filter()
                ->unique('id')
                ->sortBy('name')
                ->values();

        return view('travel_requests.edit', compact('travelRequest', 'cities', 'projects'));
    }

    public function update(Request $request, TravelRequest $travelRequest)
    {
        if (Auth::user()->hasRole('reception')) {
            abort(403);
        }
        if ($travelRequest->user_id != Auth::id() || ($travelRequest->status !== 'pending_pm' && $travelRequest->status !== 'pending_commercial')) {
            abort(403, 'Cannot edit this request at this stage.');
        }

        if ($travelRequest->status === 'pending_commercial'
            && !Auth::user()->hasAnyRole(['project-manager', 'head-office-manager'])
            && ! $travelRequest->project?->managerIsCommercialDirector()) {
            abort(403, 'Cannot edit this request after PM approval.');
        }

        $user = Auth::user();
        $isPrivileged = $user->hasAnyRole(['admin', 'head-office-director', 'commercial-director', 'ceo']);

        // The project may only be changed to one the user is assigned to
        // (privileged roles may pick any project, like on create).
        $allowedProjectIds = $isPrivileged
            ? Project::pluck('id')
            : $user->memberProjectIds();

        $validated = $this->validateTravelRequest($request, includeProject: false);
        $validated['project_id'] = $request->validate([
            'project_id' => ['required', 'exists:projects,id', Rule::in($allowedProjectIds->all())],
        ])['project_id'];

        $oldStatus = $travelRequest->status;
        $travelRequest->update($validated);
        if (filled($validated['phone_number'] ?? null)) {
            Cache::put('user_last_phone_' . $user->id, $validated['phone_number'], now()->addDays(90));
        }
        $travelRequest->load('project'); // refresh relation in case the project changed

        // Recompute the approval stage for the (possibly) new project, so the request
        // always lands with the right approver: the PM stage is skipped when the
        // requester is a PM or the project is managed by a Commercial Director.
        $newStatus = ($user->hasAnyRole(['project-manager', 'head-office-manager']) || $travelRequest->project->managerIsCommercialDirector())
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

        return redirect()->route('travel-requests.index')->with('success', 'Travel request updated successfully.');
    }

    public function destroy(TravelRequest $travelRequest)
    {
        $user = Auth::user();
        if ($user->hasRole('reception')) {
            abort(403);
        }

        // Commercial Director may soft-delete any unprocessed request (not yet archived by Reception).
        if ($user->hasRole('commercial-director')) {
            if ($travelRequest->archived_at !== null) {
                abort(403, 'Processed tickets archived by Reception cannot be deleted.');
            }

            $travelRequest->forceFill(['deleted_by' => $user->id])->saveQuietly();
            $travelRequest->delete();

            return redirect()->back()->with('success', 'Travel request #' . $travelRequest->id . ' moved to Deleted requests.');
        }

        // Only the user who created the request may delete it.
        if ($travelRequest->user_id != Auth::id()) {
            abort(403, 'You can only delete your own requests.');
        }
        if (! $user->can('delete own ticket')) {
            abort(403, 'You do not have permission to delete requests.');
        }

        // A ticket may only be deleted while it is still in its first approval stage:
        // - regular users: pending_pm (before the PM approves)
        // - PM requesters (who skip the PM stage): pending_commercial
        // - CD-managed project (no PM): pending_commercial IS the first stage
        $isFirstStage = $travelRequest->status === 'pending_pm'
            || ($travelRequest->status === 'pending_commercial'
                && ($user->hasAnyRole(['project-manager', 'head-office-manager']) || $travelRequest->project?->managerIsCommercialDirector()));

        if (! $isFirstStage) {
            abort(403, 'You can only delete a ticket that is still pending review (before approval).');
        }

        $travelRequest->forceFill(['deleted_by' => $user->id])->saveQuietly();
        $travelRequest->delete();

        return redirect()->route('travel-requests.index')->with('success', 'Travel request deleted successfully.');
    }

    public function bulkDestroy(Request $request)
    {
        $user = Auth::user();
        if (! $user->hasRole('commercial-director')) {
            abort(403);
        }

        $validated = $request->validate([
            'ticket_ids' => ['required', 'array', 'min:1'],
            'ticket_ids.*' => ['required', 'integer'],
        ]);

        $tickets = TravelRequest::whereIn('id', $validated['ticket_ids'])
            ->whereNull('archived_at')
            ->get();

        $deletedCount = 0;
        foreach ($tickets as $ticket) {
            $ticket->forceFill(['deleted_by' => $user->id])->saveQuietly();
            $ticket->delete();
            $deletedCount++;
        }

        return redirect()->back()->with('success', $deletedCount . ' travel request(s) moved to Deleted requests.');
    }

    public function restore(int $travelRequestId)
    {
        $user = Auth::user();
        if (! $user->hasRole('commercial-director')) {
            abort(403);
        }

        $ticket = TravelRequest::onlyTrashed()->findOrFail($travelRequestId);
        $ticket->forceFill(['deleted_by' => null])->saveQuietly();
        $ticket->restore();

        return redirect()->back()->with('success', 'Travel request #' . $ticket->id . ' restored.');
    }

    public function forceDelete(int $travelRequestId)
    {
        $user = Auth::user();
        if (! $user->hasRole('commercial-director')) {
            abort(403);
        }

        $ticket = TravelRequest::onlyTrashed()->findOrFail($travelRequestId);
        $ticket->forceDelete();

        return redirect()->back()->with('success', 'Travel request #' . $travelRequestId . ' permanently deleted.');
    }

    public function dismissCmCleanupGuide(Request $request)
    {
        $user = Auth::user();
        if (! $user->hasRole('commercial-director')) {
            abort(403);
        }

        if (! $user->hasSeenCmCleanupGuide()) {
            $user->forceFill(['cm_cleanup_guide_seen_at' => now()])->save();
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        $redirectTo = $request->input('redirect_to');
        if (is_string($redirectTo) && str_starts_with($redirectTo, url('/'))) {
            return redirect()->to($redirectTo);
        }

        return redirect()->back();
    }

    public function approve(Request $request, TravelRequest $travelRequest)
    {
        if (Auth::user()->hasRole('reception')) {
            abort(403);
        }
        $user = Auth::user();
        $pmProjectIds = $user->hasAnyRole(['project-manager', 'head-office-manager']) ? $user->approverProjectIds() : collect();

        // PM / Head Office Manager approval — they may approve requests of any project they manage (projects.manager_id)
        if ($user->hasAnyRole(['project-manager', 'head-office-manager']) && $travelRequest->status === 'pending_pm' && $pmProjectIds->contains((int) $travelRequest->project_id)) {
            $travelRequest->update([
                'status' => 'pending_commercial',
                'pm_id' => $user->id,
                'pm_approved_at' => now(),
            ]);

            // Notify Requester
            if ($travelRequest->user) {
                $travelRequest->user->notify(new TicketStatusUpdated($travelRequest, 'Your ticket for ' . $travelRequest->destination . ' was approved by your PM and sent to the Director.', 'info'));
            }

            // Notify Commercial Directors
            $this->notifyCommercialDirectors(
                $travelRequest,
                'New ticket for ' . $travelRequest->destination . ' was approved by PM and awaits your approval.',
                'warning'
            );

            return redirect()->back()->with('success', 'Approved by PM, forwarded to Commercial Director.');
        }

        // Commercial Director (or Admin) approval
        if ($user->hasRole('commercial-director') && in_array($travelRequest->status, ['pending_commercial', 'pending_hod'], true)) {
            $nextStatus = $travelRequest->flight_type === 'international' ? 'pending_ceo' : 'approved';

            $travelRequest->update([
                'status' => $nextStatus,
                'hod_id' => $user->id,
                'hod_approved_at' => now(),
            ]);

            if ($nextStatus === 'pending_ceo') {
                $ceos = User::role('ceo')->get();
                foreach ($ceos as $ceo) {
                    $ceo->notify(new TicketStatusUpdated($travelRequest, 'International ticket for ' . $travelRequest->destination . ' needs CEO approval.', 'warning'));
                }
                return redirect()->back()->with('success', 'Approved by Commercial Director. Forwarded to CEO.');
            }

            // Notify Requester
            if ($travelRequest->user) {
                $travelRequest->user->notify(new TicketStatusUpdated($travelRequest, 'Your ticket for ' . $travelRequest->destination . ' has been FINALLY APPROVED.', 'success'));
            }

            // Notify Reception users
            $receptions = \App\Models\User::role('reception')->get();
            foreach ($receptions as $reception) {
                $reception->notify(new TicketStatusUpdated($travelRequest, 'A ticket for ' . $travelRequest->destination . ' has been approved and is ready for processing.', 'info'));
            }

            return redirect()->back()->with('success', 'Approved by Commercial Director. Request is fully approved.');
        }

        // CEO approval (International only)
        if ($user->hasRole('ceo') && $travelRequest->status === 'pending_ceo') {
            $travelRequest->update([
                'status' => 'approved',
            ]);

            // Notify Requester
            if ($travelRequest->user) {
                $travelRequest->user->notify(new TicketStatusUpdated($travelRequest, 'Your international ticket for ' . $travelRequest->destination . ' has been APPROVED by the CEO.', 'success'));
            }

            // Notify Reception users
            $receptions = \App\Models\User::role('reception')->get();
            foreach ($receptions as $reception) {
                $reception->notify(new TicketStatusUpdated($travelRequest, 'An international ticket for ' . $travelRequest->destination . ' has been approved and is ready for processing.', 'info'));
            }

            return redirect()->back()->with('success', 'Approved by CEO. Request is fully approved.');
        }

        abort(403, 'Unauthorized action or invalid status.');
    }

    public function reject(Request $request, TravelRequest $travelRequest)
    {
        if (Auth::user()->hasRole('reception')) {
            abort(403);
        }
        $user = Auth::user();
        $pmProjectIds = $user->hasAnyRole(['project-manager', 'head-office-manager']) ? $user->approverProjectIds() : collect();

        $reason = $request->validate([
            'rejection_reason' => 'required|string|max:1000',
        ])['rejection_reason'];

        // PM Rejection — the PM / Head Office Manager may reject requests of any project they manage
        if ($user->hasAnyRole(['project-manager', 'head-office-manager']) && $travelRequest->status === 'pending_pm' && $pmProjectIds->contains((int) $travelRequest->project_id)) {
            $travelRequest->update([
                'status' => 'rejected',
                'pm_id' => $user->id,
                'rejection_reason' => $reason,
            ]);

            if ($travelRequest->user) {
                $travelRequest->user->notify(new TicketStatusUpdated($travelRequest, 'Your ticket for ' . $travelRequest->destination . ' was REJECTED by your PM. Reason: ' . $reason, 'error'));
            }

            return redirect()->back()->with('success', 'Request rejected by PM.');
        }

        // Commercial Director Rejection
        if ($user->hasRole('commercial-director') && in_array($travelRequest->status, ['pending_commercial', 'pending_hod'], true)) {
            $travelRequest->update([
                'status' => 'rejected',
                'hod_id' => $user->id,
                'rejection_reason' => $reason,
            ]);

            if ($travelRequest->user) {
                $travelRequest->user->notify(new TicketStatusUpdated($travelRequest, 'Your ticket for ' . $travelRequest->destination . ' was REJECTED by the Director. Reason: ' . $reason, 'error'));
            }

            return redirect()->back()->with('success', 'Request rejected by Commercial Director.');
        }

        // CEO Rejection (International only)
        if ($user->hasRole('ceo') && $travelRequest->status === 'pending_ceo') {
            $travelRequest->update([
                'status' => 'rejected',
                'rejection_reason' => $reason,
            ]);

            if ($travelRequest->user) {
                $travelRequest->user->notify(new TicketStatusUpdated($travelRequest, 'Your international ticket for ' . $travelRequest->destination . ' was REJECTED by the CEO. Reason: ' . $reason, 'error'));
            }

            return redirect()->back()->with('success', 'Request rejected by CEO.');
        }

        abort(403, 'Unauthorized action or invalid status.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateTravelRequest(Request $request, bool $includeProject = true): array
    {
        $rules = [
            'is_on_behalf' => 'sometimes|boolean',
            'traveler_name' => 'required_if:is_on_behalf,1|nullable|string|max:255',
            'traveler_department' => 'nullable|string|max:255',
            'phone_number' => 'required|string|max:30',
            'destination' => ['required', 'string', 'max:255', Rule::exists('cities', 'name')->where('is_active', true)],
            'origin' => ['required', 'string', 'max:255', Rule::exists('cities', 'name')->where('is_active', true)],
            'passenger_count' => 'required|integer|min:1|max:50',
            'flight_type' => 'required|in:national,international',
            'travel_date' => 'required|date',
            'return_date' => 'nullable|date|after_or_equal:travel_date',
            'purpose' => 'required|string',
            'remarks' => 'nullable|string',
        ];

        if ($includeProject) {
            $rules['project_id'] = 'required|exists:projects,id';
        }

        $validated = $request->validate($rules);

        $passengerCount = (int) $validated['passenger_count'];
        $additionalCount = max(0, $passengerCount - 1);

        if ($additionalCount > 0) {
            $request->validate([
                'additional_passengers' => ['required', 'array', 'size:'.$additionalCount],
                'additional_passengers.*' => ['required', 'string', 'max:255'],
            ], [
                'additional_passengers.required' => 'Please enter the full name for each additional passenger.',
                'additional_passengers.size' => 'Please enter exactly '.$additionalCount.' additional passenger name(s).',
                'additional_passengers.*.required' => 'Each additional passenger must have a full name (including grandfather).',
            ]);

            $validated['additional_passengers'] = array_values(
                array_map('trim', $request->input('additional_passengers', []))
            );
        } else {
            $validated['additional_passengers'] = null;
        }

        return $validated;
    }

    private function resolveCachedPhone(User $user): ?string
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
}
