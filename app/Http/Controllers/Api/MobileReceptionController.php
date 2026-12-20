<?php

namespace App\Http\Controllers\Api;

use App\Models\Project;
use App\Models\ReceptionTicket;
use App\Models\User;
use App\Notifications\TicketStatusUpdated;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobileReceptionController extends MobileApiController
{
    public function index(Request $request): JsonResponse
    {
        $user = $this->authenticatedUser($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        if (! $user->hasRole('reception')) {
            return response()->json(['message' => 'Unauthorized. Reception role required.'], 403);
        }

        $archived = $request->boolean('archived');

        $query = ReceptionTicket::with(['user.roles', 'project.manager.roles', 'pm', 'hod', 'archivedBy']);

        if ($archived) {
            $query->whereNotNull('archived_at')->latest('archived_at');
        } else {
            $query->where('status', 'approved')
                ->whereNull('archived_at')
                ->orderBy('travel_date');
        }

        if ($projectId = $request->query('project_id')) {
            $query->where('project_id', $projectId);
        }

        if ($flightType = $request->query('flight_type')) {
            $query->where('flight_type', $flightType);
        }

        if ($dateFrom = $request->query('date_from')) {
            $column = $archived ? 'archived_at' : 'travel_date';
            $query->whereDate($column, '>=', $dateFrom);
        }

        if ($dateTo = $request->query('date_to')) {
            $column = $archived ? 'archived_at' : 'travel_date';
            $query->whereDate($column, '<=', $dateTo);
        }

        if ($destination = trim((string) $request->query('destination', ''))) {
            $query->where('destination', 'like', '%' . $destination . '%');
        }

        $keyword = trim((string) ($request->query('keyword') ?? $request->query('requester') ?? ''));
        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('destination', 'like', '%' . $keyword . '%')
                    ->orWhere('origin', 'like', '%' . $keyword . '%')
                    ->orWhere('traveler_name', 'like', '%' . $keyword . '%')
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

        $tickets = $query->take(100)->get();

        $approvedTotal = ReceptionTicket::where('status', 'approved')->count();
        $archivedTotal = ReceptionTicket::whereNotNull('archived_at')->count();
        $pendingProcessing = ReceptionTicket::where('status', 'approved')
            ->whereNull('archived_at')
            ->count();

        return response()->json([
            'data' => $tickets->map(fn (ReceptionTicket $t) => $this->serializeTravelRequest($t, $user))->values(),
            'counts' => [
                'approved_total' => $approvedTotal,
                'archived_total' => $archivedTotal,
                'pending_processing' => $pendingProcessing,
            ],
            'projects' => Project::orderBy('name')->get(['id', 'name', 'project_code']),
        ]);
    }

    public function show(Request $request, ReceptionTicket $ticket): JsonResponse
    {
        $user = $this->authenticatedUser($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        if (! $user->hasRole('reception')) {
            return response()->json(['message' => 'Unauthorized. Reception role required.'], 403);
        }

        if ($ticket->status !== 'approved' && $ticket->archived_at === null) {
            return response()->json(['message' => 'Ticket not found in reception queue.'], 404);
        }

        return response()->json([
            'data' => $this->serializeTravelRequest($ticket, $user),
        ]);
    }

    public function process(Request $request): JsonResponse
    {
        $user = $this->authenticatedUser($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        if (! $user->hasRole('reception')) {
            return response()->json(['message' => 'Unauthorized. Reception role required.'], 403);
        }

        $validated = $request->validate([
            'ticket_ids' => ['required', 'array', 'min:1'],
            'ticket_ids.*' => ['integer', 'exists:travel_requests,id'],
        ]);

        $count = ReceptionTicket::where('status', 'approved')
            ->whereNull('archived_at')
            ->whereIn('id', $validated['ticket_ids'])
            ->update([
                'archived_at' => now(),
                'archived_by' => $user->id,
            ]);

        $updated = ReceptionTicket::with(['user.roles', 'project.manager.roles', 'pm', 'hod', 'archivedBy'])
            ->whereIn('id', $validated['ticket_ids'])
            ->get();

        return response()->json([
            'message' => $count . ' ticket(s) processed and archived.',
            'processed_count' => $count,
            'data' => $updated->map(fn (ReceptionTicket $t) => $this->serializeTravelRequest($t, $user))->values(),
        ]);
    }

    public function book(Request $request, ReceptionTicket $ticket): JsonResponse
    {
        $user = $this->authenticatedUser($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        if (! $user->hasRole('reception')) {
            return response()->json(['message' => 'Unauthorized. Reception role required.'], 403);
        }

        if ($ticket->status !== 'approved') {
            return response()->json(['message' => 'Only approved tickets can be booked.'], 422);
        }

        $data = $request->validate([
            'carrier' => ['nullable', 'string', 'max:255'],
            'pnr' => ['nullable', 'string', 'max:255'],
            'booking_reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($ticket->archived_at === null) {
            $ticket->update([
                'archived_at' => now(),
                'archived_by' => $user->id,
            ]);
        }

        $parts = array_filter([
            filled($data['carrier'] ?? null) ? 'Carrier: ' . trim($data['carrier']) : null,
            filled($data['pnr'] ?? null) ? 'PNR: ' . trim($data['pnr']) : null,
            filled($data['booking_reference'] ?? null) ? 'Ref: ' . trim($data['booking_reference']) : null,
            filled($data['notes'] ?? null) ? 'Notes: ' . trim($data['notes']) : null,
        ]);

        $summary = $parts ? ' (' . implode(', ', $parts) . ')' : '';

        if ($ticket->user) {
            $ticket->user->notify(new TicketStatusUpdated(
                $ticket,
                'Your flight ticket for ' . $ticket->destination . ' has been processed and booked by Reception' . $summary . '.',
                'success'
            ));
        }

        return response()->json([
            'message' => 'Ticket booked and archived.',
            'data' => $this->serializeTravelRequest($ticket->fresh(['user.roles', 'project.manager.roles', 'pm', 'hod', 'archivedBy']), $user),
        ]);
    }

    public function reject(Request $request, ReceptionTicket $ticket): JsonResponse
    {
        $user = $this->authenticatedUser($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        if (! $user->hasRole('reception')) {
            return response()->json(['message' => 'Unauthorized. Reception role required.'], 403);
        }

        if ($ticket->status !== 'approved') {
            return response()->json(['message' => 'Only approved tickets can be rejected from reception.'], 422);
        }

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ]);

        $ticket->update([
            'status' => 'rejected',
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        $message = 'Ticket ' . $ticket->origin . ' -> ' . $ticket->destination
            . ' (#' . $ticket->id . ') was rejected by Reception (' . $user->name . '). Reason: '
            . $validated['rejection_reason'];

        if ($ticket->user) {
            $ticket->user->notify(new TicketStatusUpdated(
                $ticket,
                'Your ticket for ' . $ticket->destination . ' was rejected by Reception. Reason: ' . $validated['rejection_reason'],
                'error'
            ));
        }

        foreach (User::role('admin')->get() as $admin) {
            $admin->notify(new TicketStatusUpdated($ticket, $message, 'error'));
        }

        foreach (User::role('commercial-director')->get() as $director) {
            $director->notify(new TicketStatusUpdated($ticket, $message, 'error'));
        }

        return response()->json([
            'message' => 'Ticket rejected. Requester, admins, and commercial directors have been notified.',
            'data' => $this->serializeTravelRequest($ticket->fresh(['user.roles', 'project.manager.roles', 'pm', 'hod', 'archivedBy']), $user),
        ]);
    }
}
