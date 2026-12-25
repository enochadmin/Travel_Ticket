<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class MobileAuthController extends MobileApiController
{
    public function appVersion(Request $request): JsonResponse
    {
        $config = config('travel.mobile_app', []);
        $manifestPath = public_path('downloads/app-version.json');

        if (is_file($manifestPath)) {
            $decoded = json_decode((string) file_get_contents($manifestPath), true);
            if (is_array($decoded)) {
                $config = array_merge($config, array_filter($decoded, fn ($v) => $v !== null));
            }
        }

        $origin = rtrim($request->getSchemeAndHttpHost(), '/');
        $apkPath = public_path('downloads/eec-travelpass.apk');
        $ipaPath = public_path('downloads/eec-travelpass.ipa');
        $iosUrl = config('travel.ios_app_url');

        $androidInfo = [
            'version' => (string) ($config['android_version'] ?? '1.0.0'),
            'build' => (int) ($config['android_build'] ?? 2),
            'available' => is_file($apkPath),
            'download_url' => "{$origin}/download-app?platform=android",
            'updated_at' => is_file($apkPath) ? Carbon::createFromTimestamp((int) filemtime($apkPath))->toIso8601String() : null,
        ];

        $iosInfo = [
            'version' => (string) ($config['ios_version'] ?? '1.0.0'),
            'build' => (int) ($config['ios_build'] ?? 2),
            'available' => filled($iosUrl) || is_file($ipaPath),
            'download_url' => filled($iosUrl) ? (string) $iosUrl : "{$origin}/download-app?platform=ios",
            'updated_at' => is_file($ipaPath) ? Carbon::createFromTimestamp((int) filemtime($ipaPath))->toIso8601String() : null,
        ];

        $platform = strtolower((string) $request->query('platform', 'android'));
        $selected = $platform === 'ios' ? $iosInfo : $androidInfo;
        $notes = trim((string) ($config['release_notes'] ?? ''));

        return response()->json([
            'platform' => $platform === 'ios' ? 'ios' : 'android',
            'version' => $selected['version'],
            'build' => $selected['build'],
            'available' => $selected['available'],
            'download_url' => $selected['download_url'],
            'updated_at' => $selected['updated_at'],
            'force_update' => (bool) ($config['force_update'] ?? false),
            'release_notes' => $notes !== '' ? $notes : null,
            'inactivity_timeout_seconds' => max(60, (int) config('travel.mobile_inactivity_minutes', 2) * 60),
            'android' => $androidInfo,
            'ios' => $iosInfo,
        ]);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::with(['roles', 'permissions'])->where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if ($user->status === 'inactive') {
            throw ValidationException::withMessages([
                'email' => ['Your account is inactive. Please contact an administrator.'],
            ]);
        }

        $user->forceFill([
            'mobile_last_activity_at' => now(),
            'last_activity_at' => now(),
        ])->saveQuietly();

        return response()->json([
            'token' => $this->tokenFor($user),
            'user' => $this->serializeUser($user),
            'cached_phone' => $this->resolveCachedPhone($user),
            'unread_notifications_count' => $user->unreadNotifications()->count(),
            'inactivity_timeout_seconds' => max(60, (int) config('travel.mobile_inactivity_minutes', 2) * 60),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $this->authenticatedUser($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        return response()->json([
            'user' => $this->serializeUser($user),
            'cached_phone' => $this->resolveCachedPhone($user),
            'unread_notifications_count' => $user->unreadNotifications()->count(),
            'inactivity_timeout_seconds' => max(60, (int) config('travel.mobile_inactivity_minutes', 2) * 60),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $this->authenticatedUser($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        $sessionOwner = $this->activeImpersonator ?? $user;
        $sessionOwner->forceFill(['mobile_last_activity_at' => null])->saveQuietly();

        return response()->json(['message' => 'Signed out.']);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $user = $this->authenticatedUser($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        if ($this->activeImpersonator !== null) {
            return response()->json([
                'message' => 'Password changes are disabled in read-only Open-as view.',
            ], 403);
        }

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['The current password is incorrect.'],
            ]);
        }

        $user->update([
            'password' => $validated['password'],
            'must_change_password' => false,
        ]);

        return response()->json([
            'message' => 'Password updated successfully.',
        ]);
    }
}
