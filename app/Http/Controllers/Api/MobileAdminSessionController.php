<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MobileAdminSessionController extends MobileApiController
{
    public function index(Request $request): JsonResponse
    {
        $admin = $this->authenticatedAdmin($request);
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $driver = (string) config('session.driver');
        $lifetime = (int) config('session.lifetime', 120);

        if (! $this->usesDatabaseSessions($driver)) {
            return response()->json([
                'data' => [],
                'uses_database' => false,
                'session_driver' => $driver,
                'session_lifetime' => $lifetime,
                'total' => 0,
            ]);
        }

        $cutoff = now()->subMinutes($lifetime)->getTimestamp();
        $activeThreshold = now()->subMinutes(5)->getTimestamp();

        $rows = DB::table('sessions')
            ->where('last_activity', '>=', $cutoff)
            ->orderByDesc('last_activity')
            ->get();

        $resolvedUserIds = $rows->mapWithKeys(function ($row) {
            $userId = $row->user_id ?: $this->extractUserIdFromPayload($row->payload ?? null);

            return [$row->id => $userId ? (int) $userId : null];
        });

        $users = User::with(['roles', 'project', 'managedProject'])
            ->whereIn('id', $resolvedUserIds->filter()->unique()->values()->all())
            ->get()
            ->keyBy('id');

        $sessions = $rows->map(function ($row) use ($resolvedUserIds, $users, $activeThreshold, $admin) {
            $userId = $resolvedUserIds->get($row->id);
            $sessionUser = $userId ? $users->get($userId) : null;
            $lastActivity = (int) $row->last_activity;
            $isActive = $lastActivity >= $activeThreshold;

            return [
                'id' => $row->id,
                'ip_address' => $row->ip_address,
                'user_agent' => $row->user_agent,
                'browser' => $this->parseBrowser($row->user_agent),
                'last_activity' => $lastActivity,
                'last_activity_at' => Carbon::createFromTimestamp($lastActivity)->toIso8601String(),
                'is_active' => $isActive,
                'status' => $isActive ? 'Active' : 'Idle',
                'user' => $sessionUser ? $this->serializeAdminUser($sessionUser, $admin->id) : null,
            ];
        })->values();

        return response()->json([
            'data' => $sessions->all(),
            'uses_database' => true,
            'session_driver' => $driver,
            'session_lifetime' => $lifetime,
            'total' => $sessions->count(),
        ]);
    }

    public function destroy(Request $request, string $sessionId): JsonResponse
    {
        $admin = $this->authenticatedAdmin($request);
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        if (! $this->usesDatabaseSessions((string) config('session.driver'))) {
            return response()->json([
                'message' => 'Session termination requires the database session driver.',
            ], 422);
        }

        $deleted = DB::table('sessions')->where('id', $sessionId)->delete();
        if ($deleted === 0) {
            return response()->json(['message' => 'Session not found.'], 404);
        }

        return response()->json([
            'message' => 'Session terminated successfully.',
            'terminated_count' => $deleted,
        ]);
    }

    public function bulkDestroy(Request $request): JsonResponse
    {
        $admin = $this->authenticatedAdmin($request);
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $validated = $request->validate([
            'session_ids' => ['required', 'array', 'min:1'],
            'session_ids.*' => ['required', 'string'],
        ]);

        if (! $this->usesDatabaseSessions((string) config('session.driver'))) {
            return response()->json([
                'message' => 'Session termination requires the database session driver.',
            ], 422);
        }

        $deleted = DB::table('sessions')
            ->whereIn('id', $validated['session_ids'])
            ->delete();

        return response()->json([
            'message' => "{$deleted} session(s) terminated successfully.",
            'terminated_count' => $deleted,
        ]);
    }

    private function usesDatabaseSessions(string $driver): bool
    {
        return $driver === 'database' && Schema::hasTable('sessions');
    }

    private function extractUserIdFromPayload(?string $payload): ?int
    {
        if (! is_string($payload) || $payload === '') {
            return null;
        }

        $decoded = base64_decode($payload, true);
        $raw = $decoded !== false ? $decoded : $payload;
        $data = @unserialize($raw, ['allowed_classes' => false]);

        if (! is_array($data)) {
            $data = @unserialize($payload, ['allowed_classes' => false]);
        }

        if (! is_array($data)) {
            return null;
        }

        foreach ($data as $key => $value) {
            if (is_string($key) && str_starts_with($key, 'login_web_') && is_numeric($value)) {
                return (int) $value;
            }
        }

        return null;
    }

    private function parseBrowser(?string $userAgent): string
    {
        if (! $userAgent) {
            return 'Unknown Device';
        }

        $browser = match (true) {
            str_contains($userAgent, 'Edg') => 'Edge',
            str_contains($userAgent, 'OPR') || str_contains($userAgent, 'Opera') => 'Opera',
            str_contains($userAgent, 'Chrome') => 'Chrome',
            str_contains($userAgent, 'Firefox') => 'Firefox',
            str_contains($userAgent, 'Safari') => 'Safari',
            str_contains($userAgent, 'Dart') || str_contains($userAgent, 'Flutter') => 'Mobile App',
            default => 'Unknown Browser',
        };

        $platform = match (true) {
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'iPad') => 'iOS',
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'Macintosh') || str_contains($userAgent, 'Mac OS') => 'macOS',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => 'Unknown OS',
        };

        return "{$browser} on {$platform}";
    }
}
