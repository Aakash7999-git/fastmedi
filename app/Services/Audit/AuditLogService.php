<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\LoginActivity;
use App\Services\Tenant\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogService
{
    protected array $sensitiveKeys = [
        'password',
        'password_confirmation',
        'current_password',
        'remember_token',
        'mfa_secret',
        'mfa_recovery_codes',
        'code_hash',
        'otp',
        'token',
        'api_key',
        'key_secret',
        'webhook_secret',
    ];

    public function log(
        string $event,
        string $module,
        string $description,
        ?Model $auditable = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $tenantId = null
    ): AuditLog {
        $context = app(TenantContext::class);
        $request = request();

        $resolvedTenantId = $tenantId ?? $context->id();
        if ($resolvedTenantId === null && $auditable && isset($auditable->tenant_id)) {
            $resolvedTenantId = (int) $auditable->tenant_id;
        }

        return AuditLog::create([
            'tenant_id' => $resolvedTenantId,
            'user_id' => Auth::id(),
            'impersonator_id' => $context->isImpersonating() ? $context->impersonatorId() : null,
            'event' => $event,
            'module' => $module,
            'auditable_type' => $auditable ? $auditable::class : null,
            'auditable_id' => $auditable?->getKey(),
            'description' => $description,
            'old_values' => $oldValues ? $this->sanitize($oldValues) : null,
            'new_values' => $newValues ? $this->sanitize($newValues) : null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? substr((string) $request->userAgent(), 0, 500) : null,
            'url' => $request ? substr((string) $request->fullUrl(), 0, 500) : null,
            'method' => $request?->method(),
            'created_at' => now(),
        ]);
    }

    public function logLoginActivity(
        string $status,
        ?int $userId = null,
        ?int $tenantId = null,
        ?string $email = null,
        ?string $failureReason = null
    ): LoginActivity {
        $request = request();

        return LoginActivity::create([
            'user_id' => $userId,
            'tenant_id' => $tenantId,
            'email' => $email,
            'status' => $status,
            'failure_reason' => $failureReason,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? substr((string) $request->userAgent(), 0, 500) : null,
            'logged_in_at' => now(),
        ]);
    }

    protected function sanitize(array $values): array
    {
        $clean = [];
        foreach ($values as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), $this->sensitiveKeys, true)) {
                $clean[$key] = '[REDACTED]';
                continue;
            }

            if (is_array($value)) {
                $clean[$key] = $this->sanitize($value);
                continue;
            }

            $clean[$key] = $value;
        }

        return $clean;
    }
}
