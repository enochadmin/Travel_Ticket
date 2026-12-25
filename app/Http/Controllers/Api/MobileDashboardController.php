<?php

namespace App\Http\Controllers\Api;

use App\Models\Project;
use App\Models\ReceptionTicket;
use App\Models\TravelRequest;
use App\Models\User;
use App\Models\UserRegistration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MobileDashboardController extends MobileApiController
{
    public function index(Request $request): JsonResponse
    {
        $user = $this->authenticatedUser($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        if ($user->hasRole('reception')) {
            return response()->json(['data' => $this->receptionStats($user)]);
        }

        if ($user->hasRole('admin')) {
            return response()->json(['data' => $this->adminStats($user)]);
        }

        if ($user->hasRole('ceo')) {
            return response()->json(['data' => $this->ceoStats($user)]);
        }

        if ($user->hasRole('commercial-director')) {
            return response()->json(['data' => $this->commercialDirectorStats($user)]);
        }

        if ($user->hasRole('head-office-director')) {
            return response()->json(['data' => $this->headOfficeDirectorStats($user)]);
        }

        if ($user->hasAnyRole(['project-manager', 'head-office-manager'])) {
            return response()->json(['data' => $this->projectManagerStats($user)]);
        }

        return response()->json(['data' => $this->employeeStats($user)]);
    }

    private function receptionStats(User $user): array
    {
        $approvedTotal = ReceptionTicket::where('status', 'approved')->count();
        $archivedTotal = ReceptionTicket::whereNotNull('archived_at')->count();
        $pendingProcessing = ReceptionTicket::where('status', 'approved')
            ->whereNull('archived_at')
            ->count();

        $recentPending = ReceptionTicket::with(['user.roles', 'project.manager.roles', 'pm', 'hod', 'archivedBy'])
            ->where('status', 'approved')
            ->whereNull('archived_at')
            ->orderBy('travel_date')
            ->take(8)
            ->get()
            ->map(fn (ReceptionTicket $r) => $this->serializeTravelRequest($r, $user))
            ->values();

        $recentArchived = ReceptionTicket::with(['user.roles', 'project.manager.roles', 'pm', 'hod', 'archivedBy'])
            ->whereNotNull('archived_at')
            ->latest('archived_at')
            ->take(5)
            ->get()
            ->map(fn (ReceptionTicket $r) => $this->serializeTravelRequest($r, $user))
            ->values();

        return [
            'role' => 'reception',
            'title' => 'Reception Booking Desk',
            'subtitle' => 'Process approved travel tickets and complete flight bookings.',
            'approved_total' => $approvedTotal,
            'archived_total' => $archivedTotal,
            'pending_processing' => $pendingProcessing,
            'pending' => $pendingProcessing,
            'approved' => $approvedTotal,
            'total_requests' => $approvedTotal,
            'queue' => $recentPending,
            'recent_requests' => $recentPending,
            'recent_archived' => $recentArchived,
            'unread_notifications' => $user->unreadNotifications()->count(),
        ];
    }

    private function adminStats(User $user): array
    {
        $pending = TravelRequest::whereIn('status', [
            'pending_pm',
            'pending_commercial',
            'pending_hod',
            'pending_ceo',
        ])->count();

        $pendingRegistrations = Schema::hasTable('user_registrations')
            ? UserRegistration::where('status', 'pending')->count()
            : 0;

        $activeSessions = 0;
        if (config('session.driver') === 'database' && Schema::hasTable('sessions')) {
            $activeSince = now()->subMinutes((int) config('session.lifetime', 120))->timestamp;
            $activeSessions = DB::table('sessions')
                ->where('last_activity', '>=', $activeSince)
                ->whereNotNull('user_id')
                ->count();
        }

        return [
            'role' => 'admin',
            'title' => 'Admin Overview',
            'subtitle' => 'Organization-wide travel desk metrics.',
            'total_users' => User::count(),
            'total_projects' => Project::count(),
            'active_projects' => Project::where('status', 'active')->count(),
            'unassigned_users' => User::whereNull('project_id')->count(),
            'pending_registrations' => $pendingRegistrations,
            'active_sessions' => $activeSessions,
            'total_requests' => TravelRequest::count(),
            'approved' => TravelRequest::where('status', 'approved')->count(),
            'rejected' => TravelRequest::where('status', 'rejected')->count(),
            'pending' => $pending,
            'recent_requests' => $this->recentRequests($user),
            'queue' => TravelRequest::with(['user.roles', 'project.manager.roles', 'pm', 'hod', 'archivedBy'])
                ->whereIn('status', ['pending_commercial', 'pending_hod'])
                ->latest()
                ->take(5)
                ->get()
                ->map(fn (TravelRequest $r) => $this->serializeTravelRequest($r, $user))
                ->values(),
            'latest_users' => User::with(['roles', 'project', 'managedProject'])
                ->latest()
                ->take(5)
                ->get()
                ->map(fn (User $u) => $this->serializeAdminUser($u, $user->id))
                ->values(),
            'unread_notifications' => $user->unreadNotifications()->count(),
        ];
    }

    private function ceoStats(User $user): array
    {
        $pendingCeo = TravelRequest::where('status', 'pending_ceo')->count();
        $pending = TravelRequest::whereIn('status', [
            'pending_pm',
            'pending_commercial',
            'pending_hod',
            'pending_ceo',
        ])->count();

        return [
            'role' => 'ceo',
            'title' => 'Executive Overview',
            'subtitle' => 'International travel approvals and organization summary.',
            'total_projects' => Project::count(),
            'total_requests' => TravelRequest::count(),
            'approved' => TravelRequest::where('status', 'approved')->count(),
            'rejected' => TravelRequest::where('status', 'rejected')->count(),
            'pending' => $pending,
            'pending_ceo' => $pendingCeo,
            'recent_requests' => $this->recentRequests($user, 8),
            'queue' => TravelRequest::with(['user.roles', 'project.manager.roles', 'pm', 'hod', 'archivedBy'])
                ->where('status', 'pending_ceo')
                ->latest()
                ->take(8)
                ->get()
                ->map(fn (TravelRequest $r) => $this->serializeTravelRequest($r, $user))
                ->values(),
            'unread_notifications' => $user->unreadNotifications()->count(),
        ];
    }

    private function headOfficeDirectorStats(User $user): array
    {
        $pendingHod = TravelRequest::where('status', 'pending_hod')->count();

        return [
            'role' => 'head-office-director',
            'title' => 'Head Office Director',
            'subtitle' => 'Organization travel requests and approvals.',
            'total_requests' => TravelRequest::count(),
            'approved' => TravelRequest::where('status', 'approved')->count(),
            'rejected' => TravelRequest::where('status', 'rejected')->count(),
            'pending' => TravelRequest::whereIn('status', [
                'pending_pm',
                'pending_commercial',
                'pending_hod',
                'pending_ceo',
            ])->count(),
            'pending_commercial' => $pendingHod,
            'recent_requests' => $this->recentRequests($user, 8),
            'queue' => TravelRequest::with(['user.roles', 'project.manager.roles', 'pm', 'hod', 'archivedBy'])
                ->where('status', 'pending_hod')
                ->latest()
                ->take(8)
                ->get()
                ->map(fn (TravelRequest $r) => $this->serializeTravelRequest($r, $user))
                ->values(),
            'unread_notifications' => $user->unreadNotifications()->count(),
        ];
    }

    private function commercialDirectorStats(User $user): array
    {
        $pendingCommercial = TravelRequest::whereIn('status', ['pending_commercial', 'pending_hod'])->count();
        $pending = TravelRequest::whereIn('status', [
            'pending_pm',
            'pending_commercial',
            'pending_hod',
            'pending_ceo',
        ])->count();

        $topDestinations = TravelRequest::selectRaw('destination, COUNT(*) as count')
            ->whereNotNull('destination')
            ->where('destination', '!=', '')
            ->groupBy('destination')
            ->orderByRaw('COUNT(*) DESC')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'name' => $row->destination,
                'count' => (int) $row->count,
            ])
            ->values();

        $pendingQueue = TravelRequest::with(['user.roles', 'project.manager.roles', 'pm', 'hod', 'archivedBy'])
            ->whereIn('status', ['pending_commercial', 'pending_hod'])
            ->latest()
            ->take(8)
            ->get()
            ->map(fn (TravelRequest $r) => $this->serializeTravelRequest($r, $user))
            ->values();

        return [
            'role' => 'commercial-director',
            'title' => 'Commercial Director',
            'subtitle' => 'Review PM-approved requests and organization travel volume.',
            'total_requests' => TravelRequest::count(),
            'approved' => TravelRequest::where('status', 'approved')->count(),
            'rejected' => TravelRequest::where('status', 'rejected')->count(),
            'pending' => $pending,
            'pending_commercial' => $pendingCommercial,
            'top_destinations' => $topDestinations,
            'recent_requests' => $this->recentRequests($user, 8),
            'queue' => $pendingQueue,
            'unread_notifications' => $user->unreadNotifications()->count(),
        ];
    }

    private function projectManagerStats(User $user): array
    {
        $pmProjectIds = $user->approverProjectIds();
        $projects = $pmProjectIds->isEmpty()
            ? collect()
            : Project::with('manager.roles')->whereIn('id', $pmProjectIds)->orderBy('name')->get();
        $primaryProject = $projects->first();

        $baseQuery = fn () => TravelRequest::whereIn('project_id', $pmProjectIds->isEmpty() ? [-1] : $pmProjectIds);

        $pendingPm = $baseQuery()->where('status', 'pending_pm')->count();

        $title = match ($projects->count()) {
            0 => 'No Assigned Project',
            1 => $primaryProject->name,
            default => $projects->count() . ' Managed Projects',
        };

        return [
            'role' => $user->hasRole('head-office-manager') && ! $user->hasRole('project-manager')
                ? 'head-office-manager'
                : 'project-manager',
            'title' => $title,
            'subtitle' => 'Summary of travel requests for your project team.',
            'project' => $primaryProject ? $this->serializeProject($primaryProject) : null,
            'managed_projects' => $projects->map(fn (Project $p) => $this->serializeProject($p))->values(),
            'total_requests' => $baseQuery()->count(),
            'approved' => $baseQuery()->where('status', 'approved')->count(),
            'rejected' => $baseQuery()->where('status', 'rejected')->count(),
            'pending' => $baseQuery()->whereIn('status', [
                'pending_pm',
                'pending_commercial',
                'pending_hod',
                'pending_ceo',
            ])->count(),
            'pending_pm' => $pendingPm,
            'my_total' => TravelRequest::where('user_id', $user->id)->count(),
            'my_pending' => TravelRequest::where('user_id', $user->id)
                ->whereIn('status', ['pending_pm', 'pending_commercial', 'pending_hod', 'pending_ceo'])
                ->count(),
            'recent_requests' => $baseQuery()
                ->with(['user.roles', 'project.manager.roles', 'pm', 'hod', 'archivedBy'])
                ->latest()
                ->take(8)
                ->get()
                ->map(fn (TravelRequest $r) => $this->serializeTravelRequest($r, $user))
                ->values(),
            'queue' => $baseQuery()
                ->with(['user.roles', 'project.manager.roles', 'pm', 'hod', 'archivedBy'])
                ->where('status', 'pending_pm')
                ->latest()
                ->take(8)
                ->get()
                ->map(fn (TravelRequest $r) => $this->serializeTravelRequest($r, $user))
                ->values(),
            'unread_notifications' => $user->unreadNotifications()->count(),
        ];
    }

    private function employeeStats(User $user): array
    {
        $baseQuery = fn () => TravelRequest::where('user_id', $user->id);

        $today = now()->toDateString();
        $nextTrip = TravelRequest::with(['user.roles', 'project.manager.roles', 'pm', 'hod', 'archivedBy'])
            ->where('user_id', $user->id)
            ->where('status', 'approved')
            ->whereDate('travel_date', '>=', $today)
            ->orderBy('travel_date')
            ->first();

        $topDestinations = TravelRequest::selectRaw('destination, COUNT(*) as count')
            ->where('user_id', $user->id)
            ->where('status', 'approved')
            ->whereNotNull('destination')
            ->where('destination', '!=', '')
            ->groupBy('destination')
            ->orderByRaw('COUNT(*) DESC')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'name' => $row->destination,
                'count' => (int) $row->count,
            ])
            ->values();

        return [
            'role' => 'user',
            'title' => 'My Travel',
            'subtitle' => 'Request flights and track your approvals.',
            'project' => $user->project ? $this->serializeProject($user->project) : null,
            'total_requests' => $baseQuery()->count(),
            'approved' => $baseQuery()->where('status', 'approved')->count(),
            'rejected' => $baseQuery()->where('status', 'rejected')->count(),
            'pending' => $baseQuery()->whereIn('status', [
                'pending_pm',
                'pending_commercial',
                'pending_hod',
                'pending_ceo',
            ])->count(),
            'next_upcoming_trip' => $nextTrip ? $this->serializeTravelRequest($nextTrip, $user) : null,
            'top_destinations' => $topDestinations,
            'recent_requests' => $baseQuery()
                ->with(['user.roles', 'project.manager.roles', 'pm', 'hod', 'archivedBy'])
                ->latest()
                ->take(8)
                ->get()
                ->map(fn (TravelRequest $r) => $this->serializeTravelRequest($r, $user))
                ->values(),
            'unread_notifications' => $user->unreadNotifications()->count(),
        ];
    }

    public function projectReport(Request $request): JsonResponse
    {
        $user = $this->authenticatedUser($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        if (! $user->hasAnyRole(['admin', 'commercial-director', 'head-office-director', 'ceo'])) {
            return response()->json([
                'message' => 'You do not have permission to view project reports.',
            ], 403);
        }

        $period = strtolower((string) $request->query('period', 'all'));
        $query = TravelRequest::query();

        if ($period === 'month') {
            $query->whereBetween('travel_requests.created_at', [now()->startOfMonth(), now()->endOfMonth()]);
        } elseif ($period === 'year') {
            $query->whereBetween('travel_requests.created_at', [now()->startOfYear(), now()->endOfYear()]);
        } else {
            $period = 'all';
        }

        $totalRequests = (clone $query)->count();

        $rows = (clone $query)
            ->leftJoin('projects', 'travel_requests.project_id', '=', 'projects.id')
            ->selectRaw("
                travel_requests.project_id,
                COALESCE(projects.name, 'Unassigned') as project_name,
                projects.project_code as project_code,
                COUNT(*) as request_count,
                SUM(CASE WHEN travel_requests.status = 'approved' THEN 1 ELSE 0 END) as approved_count,
                SUM(CASE WHEN travel_requests.status = 'rejected' THEN 1 ELSE 0 END) as rejected_count,
                SUM(CASE WHEN travel_requests.status IN ('pending_pm', 'pending_commercial', 'pending_hod', 'pending_ceo') THEN 1 ELSE 0 END) as pending_count
            ")
            ->groupBy('travel_requests.project_id', 'projects.name', 'projects.project_code')
            ->orderByDesc('request_count')
            ->orderBy('project_name')
            ->get()
            ->map(function ($row) use ($totalRequests) {
                $count = (int) $row->request_count;

                return [
                    'project_id' => $row->project_id !== null ? (int) $row->project_id : null,
                    'project_name' => (string) $row->project_name,
                    'project_code' => $row->project_code !== null ? (string) $row->project_code : null,
                    'request_count' => $count,
                    'approved_count' => (int) $row->approved_count,
                    'pending_count' => (int) $row->pending_count,
                    'rejected_count' => (int) $row->rejected_count,
                    'share_percent' => $totalRequests > 0 ? round(($count / $totalRequests) * 100, 1) : 0.0,
                ];
            })
            ->values();

        return response()->json([
            'period' => $period,
            'total_requests' => $totalRequests,
            'total_projects' => $rows->count(),
            'top_project' => $rows->first(),
            'data' => $rows,
        ]);
    }

    private function recentRequests(User $viewer, int $limit = 8): array
    {
        return TravelRequest::with(['user.roles', 'project.manager.roles', 'pm', 'hod', 'archivedBy'])
            ->latest()
            ->take($limit)
            ->get()
            ->map(fn (TravelRequest $r) => $this->serializeTravelRequest($r, $viewer))
            ->values()
            ->all();
    }
}
