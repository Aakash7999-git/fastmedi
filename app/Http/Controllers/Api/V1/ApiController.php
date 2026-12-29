<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\User;
use App\Services\Audit\AuditLogService;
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
            'phase' => 1,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function login(Request $request, AuditLogService $auditLog): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('email', strtolower(trim($credentials['email'])))->first();

        if (! $user || ! $user->is_active || $user->isLocked() || ! Hash::check($credentials['password'], $user->password)) {
            $auditLog->logLoginActivity('failed', $user?->id, null, $credentials['email'], 'API invalid credentials');

            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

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
