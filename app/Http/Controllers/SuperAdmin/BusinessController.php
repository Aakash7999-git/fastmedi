<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\BusinessType;
use App\Enums\DocumentStatus;
use App\Enums\TenantStatus;
use App\Http\Controllers\Controller;
use App\Models\BusinessDocument;
use App\Models\Tenant;
use App\Notifications\SystemAlertNotification;
use App\Services\Audit\AuditLogService;
use App\Services\Onboarding\BusinessRequirementService;
use App\Services\Storage\TenantFileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BusinessController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLog,
        protected BusinessRequirementService $requirements,
        protected TenantFileService $fileService,
    ) {}

    public function index(Request $request): View
    {
        $query = Tenant::with(['profile', 'owner', 'currentSubscription.plan'])
            ->withCount(['branches', 'users']);

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhereHas('profile', fn ($p) => $p->where('email', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%")
                        ->orWhere('mobile', 'like', "%{$search}%"));
            });
        }

        if ($type = $request->query('type')) {
            $query->where('business_type', $type);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $businesses = $query->latest()->paginate(15)->withQueryString();

        return view('super-admin.businesses.index', [
            'businesses' => $businesses,
            'businessTypes' => BusinessType::cases(),
            'statuses' => TenantStatus::cases(),
        ]);
    }

    public function show(Tenant $tenant): View
    {
        $tenant->load([
            'profile',
            'owner',
            'branches',
            'documents.reviewer',
            'users',
            'currentSubscription.plan',
            'subscriptions.plan',
            'payments.plan',
        ]);

        return view('super-admin.businesses.show', [
            'tenant' => $tenant,
            'checklist' => $this->requirements->documentChecklistFor($tenant->business_type),
        ]);
    }

    public function approve(Request $request, Tenant $tenant): RedirectResponse
    {
        $oldStatus = $tenant->status->value;
        $tenant->update([
            'status' => TenantStatus::ACTIVE,
            'approved_at' => now(),
            'approved_by' => $request->user()->id,
            'verified_at' => $tenant->verified_at ?? now(),
            'rejection_reason' => null,
            'suspension_reason' => null,
            'suspended_at' => null,
        ]);

        if ($tenant->owner) {
            $tenant->owner->notify(new SystemAlertNotification(
                title: 'Business Account Approved',
                message: "Congratulations! {$tenant->name} ({$tenant->code}) has been verified and activated.",
                actionUrl: route('owner.dashboard'),
                category: 'onboarding',
                tenantId: $tenant->id,
            ));
        }

        $this->auditLog->log(
            'business.approved',
            'businesses',
            "Approved business {$tenant->name} ({$tenant->code}).",
            $tenant,
            ['status' => $oldStatus],
            ['status' => TenantStatus::ACTIVE->value],
            $tenant->id
        );

        return back()->with('status', "{$tenant->name} has been approved and activated.");
    }

    public function reject(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $tenant->update([
            'status' => TenantStatus::REJECTED,
            'rejection_reason' => $data['reason'],
        ]);

        $this->auditLog->log(
            'business.rejected',
            'businesses',
            "Rejected business {$tenant->name} ({$tenant->code}).",
            $tenant,
            null,
            ['reason' => $data['reason']],
            $tenant->id
        );

        return back()->with('status', "{$tenant->name} registration has been marked rejected.");
    }

    public function suspend(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $tenant->update([
            'status' => TenantStatus::SUSPENDED,
            'suspension_reason' => $data['reason'],
            'suspended_at' => now(),
        ]);

        $this->auditLog->log(
            'business.suspended',
            'businesses',
            "Suspended business {$tenant->name} ({$tenant->code}).",
            $tenant,
            null,
            ['reason' => $data['reason']],
            $tenant->id
        );

        return back()->with('status', "{$tenant->name} has been suspended.");
    }

    public function activate(Tenant $tenant): RedirectResponse
    {
        $tenant->update([
            'status' => TenantStatus::ACTIVE,
            'suspension_reason' => null,
            'suspended_at' => null,
        ]);

        $this->auditLog->log(
            'business.activated',
            'businesses',
            "Reactivated business {$tenant->name} ({$tenant->code}).",
            $tenant,
            null,
            ['status' => TenantStatus::ACTIVE->value],
            $tenant->id
        );

        return back()->with('status', "{$tenant->name} has been reactivated.");
    }

    public function reviewDocument(Request $request, Tenant $tenant, BusinessDocument $document): RedirectResponse
    {
        abort_unless((int) $document->tenant_id === (int) $tenant->id, 404);

        $data = $request->validate([
            'status' => ['required', 'in:verified,rejected'],
            'review_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $document->update([
            'status' => DocumentStatus::from($data['status']),
            'review_notes' => $data['review_notes'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $this->auditLog->log(
            'document.'.$data['status'],
            'documents',
            "Document '{$document->document_label}' marked {$data['status']} for {$tenant->name}.",
            $document,
            null,
            ['status' => $data['status']],
            $tenant->id
        );

        return back()->with('status', "Document status updated to {$data['status']}.");
    }

    public function downloadDocument(Tenant $tenant, BusinessDocument $document): StreamedResponse
    {
        abort_unless((int) $document->tenant_id === (int) $tenant->id, 404);

        return $this->fileService->downloadPrivate($document->file_path, $document->original_name);
    }

    public function switchInto(Request $request, Tenant $tenant): RedirectResponse
    {
        $request->session()->put('impersonated_tenant_id', $tenant->id);

        $this->auditLog->log(
            'tenant.switch_entered',
            'businesses',
            "Super Admin switched into tenant {$tenant->name} ({$tenant->code}).",
            $tenant,
            null,
            ['tenant_code' => $tenant->code],
            $tenant->id
        );

        return redirect()->route('owner.dashboard')
            ->with('info', "Now viewing workspace as Super Admin: {$tenant->name}.");
    }

    public function exitSwitch(Request $request): RedirectResponse
    {
        $tenantId = $request->session()->pull('impersonated_tenant_id');
        if ($tenantId) {
            $tenant = Tenant::withoutGlobalScopes()->find((int) $tenantId);
            if ($tenant) {
                $this->auditLog->log(
                    'tenant.switch_exited',
                    'businesses',
                    "Super Admin exited tenant switch for {$tenant->name} ({$tenant->code}).",
                    $tenant,
                    null,
                    null,
                    $tenant->id
                );
            }
        }

        return redirect()->route('super-admin.dashboard')
            ->with('status', 'Returned to Super Admin Console.');
    }
}
