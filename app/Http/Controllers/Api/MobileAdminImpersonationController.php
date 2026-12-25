<?php

namespace App\Http\Controllers\Api;

use App\Models\ImpersonationLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobileAdminImpersonationController extends MobileApiController
{
    public function start(Request $request, User $user): JsonResponse
    {
        $admin = $this->authenticatedAdmin($request);
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        if ((int) $user->id === (int) $admin->id) {
            return response()->json([
                'message' => 'You cannot open your own account using "Open as".',
            ], 403);
        }

        if ($user->hasRole('admin')) {
            return response()->json([
                'message' => 'You cannot open another administrator account using "Open as".',
            ], 403);
        }

        if (! $user->isActive()) {
            return response()->json([
                'message' => 'Cannot open an inactive user account.',
            ], 403);
        }

        ImpersonationLog::create([
            'admin_id' => $admin->id,
            'target_id' => $user->id,
            'action' => 'start',
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
        ]);

        $token = $this->impersonationTokenFor($admin, $user);

        $this->activeImpersonator = $admin;
        $serializedTarget = $this->serializeUser($user);
        $this->activeImpersonator = null;

        return response()->json([
            'message' => "Opened view as {$user->name}.",
            'token' => $token,
            'user' => $serializedTarget,
        ]);
    }

    public function exit(Request $request): JsonResponse
    {
        $target = $this->authenticatedUser($request);
        if ($target instanceof JsonResponse) {
            return $target;
        }

        if ($this->activeImpersonator === null) {
            return response()->json([
                'message' => 'No active "Open as" session found.',
            ], 422);
        }

        $admin = $this->activeImpersonator;

        ImpersonationLog::create([
            'admin_id' => $admin->id,
            'target_id' => $target->id,
            'action' => 'exit',
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
        ]);

        $this->activeImpersonator = null;
        $admin->loadMissing(['roles', 'permissions']);

        return response()->json([
            'message' => 'Exited "Open as" view.',
            'token' => $this->tokenFor($admin),
            'user' => $this->serializeUser($admin, false),
        ]);
    }

    public function logs(Request $request): JsonResponse
    {
        $admin = $this->authenticatedAdmin($request);
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $logs = ImpersonationLog::with(['admin', 'target'])
            ->latest()
            ->take(50)
            ->get()
            ->map(fn (ImpersonationLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'ip_address' => $log->ip_address,
                'user_agent' => $log->user_agent,
                'created_at' => $this->serializeDateTime($log->created_at),
                'admin' => $this->serializeUserSummary($log->admin),
                'target' => $this->serializeUserSummary($log->target),
            ])
            ->values();

        return response()->json([
            'data' => $logs->all(),
        ]);
    }
}
