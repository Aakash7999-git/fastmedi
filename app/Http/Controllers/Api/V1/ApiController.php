<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use App\Services\Auth\AuthSecurityService;
use App\Services\Tenant\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ApiController extends Controller
{
    public function health(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'platform' => config('fastmedi.name', 'FastMedi'),
            'version' => config('fastmedi.version', '1.0.0'),
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function login(Request $request, AuditLogService $auditLog, AuthSecurityService $authSecurity): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:20'],
        ]);

        $email = strtolower(trim($credentials['email']));
        $user = User::where('email', $email)->first();

        if (! $user || ! $user->is_active) {
            $auditLog->logLoginActivity('failed', $user?->id, $user?->primaryTenant()?->id, $email, 'API invalid credentials');

            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        if (! Hash::check($credentials['password'], $user->password)) {
            if (! $user->isLocked()) {
                $authSecurity->recordFailedAttempt($user);
                $auditLog->logLoginActivity('failed', $user->id, $user->primaryTenant()?->id, $email, 'API invalid password');
            } else {
                $auditLog->logLoginActivity('locked', $user->id, $user->primaryTenant()?->id, $email, 'API attempt on locked account');
            }

            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        if ($user->isLocked()) {
            $minutes = $authSecurity->lockedMinutesRemaining($user);
            $auditLog->logLoginActivity('locked', $user->id, $user->primaryTenant()?->id, $email, 'API account temporarily locked');

            return response()->json([
                'message' => "Account temporarily locked due to repeated failed attempts. Try again in {$minutes} minute(s).",
            ], 423);
        }

        if ($user->mfa_enabled && $user->mfa_secret) {
            $code = trim((string) ($credentials['code'] ?? ''));

            if ($code === '') {
                $auditLog->logLoginActivity('mfa_required', $user->id, $user->primaryTenant()?->id, $email, 'API MFA challenge required');

                return response()->json([
                    'mfa_required' => true,
                    'message' => 'MFA verification code is required.',
                ], 403);
            }

            if (! $authSecurity->verifyMfaCode($user, $code)) {
                $auditLog->logLoginActivity('mfa_failed', $user->id, $user->primaryTenant()?->id, $email, 'API invalid MFA code');

                return response()->json([
                    'mfa_required' => true,
                    'message' => 'Invalid authenticator or recovery code.',
                ], 401);
            }
        }

        $authSecurity->resetLoginSecurity($user, $request->ip());

        $token = $user->createToken($credentials['device_name'] ?? 'api-client')->plainTextToken;
        $auditLog->logLoginActivity('success', $user->id, $user->primaryTenant()?->id, $user->email);

        return response()->json([
            'token' => $token,
            'user' => [
                'uuid' => $user->uuid,
                'name' => $user->name,
                'email' => $user->email,
                'user_type' => $user->user_type,
                'is_super_admin' => $user->is_super_admin,
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $tenant = $user->is_super_admin ? null : $user->primaryTenant();

        return response()->json([
            'user' => [
                'uuid' => $user->uuid,
                'name' => $user->name,
                'email' => $user->email,
                'mobile' => $user->mobile,
                'user_type' => $user->user_type,
                'is_super_admin' => $user->is_super_admin,
            ],
            'tenant' => $tenant ? [
                'uuid' => $tenant->uuid,
                'code' => $tenant->code,
                'name' => $tenant->name,
                'business_type' => $tenant->business_type->value,
                'status' => $tenant->status->value,
            ] : null,
        ]);
    }

    public function branches(Request $request, TenantContext $tenantContext): JsonResponse
    {
        $user = $request->user();
        $tenant = $user->primaryTenant();

        if (! $tenant && ! $user->is_super_admin) {
            return response()->json(['message' => 'No active tenant assigned.'], 403);
        }

        if ($tenant) {
            $branches = $tenantContext->runFor($tenant, fn () => Branch::query()
                ->get(['uuid', 'code', 'name', 'is_main', 'is_active', 'city', 'state', 'phone']));
        } else {
            $branches = Branch::withoutGlobalScopes()->limit(50)
                ->get(['uuid', 'code', 'name', 'is_main', 'is_active', 'city', 'state', 'phone']);
        }

        return response()->json(['data' => $branches]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Token revoked.']);
    }
}
