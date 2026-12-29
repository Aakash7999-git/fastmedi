<?php

namespace App\Http\Controllers\Owner;

use App\Enums\DocumentStatus;
use App\Http\Controllers\Controller;
use App\Models\BusinessDocument;
use App\Models\TenantSetting;
use App\Services\Audit\AuditLogService;
use App\Services\Onboarding\BusinessRequirementService;
use App\Services\Storage\TenantFileService;
use App\Services\Tenant\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SettingsController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected TenantFileService $fileService,
        protected BusinessRequirementService $requirements,
        protected AuditLogService $auditLog,
    ) {}

    public function index(): View
    {
        $tenant = $this->tenantContext->get();
        $tenant->load(['profile', 'documents.reviewer', 'settings']);

        $settingsMap = [];
        foreach ($tenant->settings as $setting) {
            $settingsMap[$setting->group.'.'.$setting->key] = $setting->typedValue();
        }

        return view('owner.settings.index', [
            'tenant' => $tenant,
            'profile' => $tenant->profile,
            'settings' => $settingsMap,
            'states' => config('fastmedi.indian_states', []),
            'documents' => $tenant->documents()->latest()->get(),
            'checklist' => $this->requirements->documentChecklistFor($tenant->business_type),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();

        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:180'],
            'legal_name' => ['nullable', 'string', 'max:180'],
            'owner_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180'],
            'mobile' => ['required', 'string', 'max:20'],
            'alternate_phone' => ['nullable', 'string', 'max:20'],
            'website' => ['nullable', 'url', 'max:255'],
            'address_line_1' => ['required', 'string', 'max:500'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'pin_code' => ['required', 'string', 'regex:/^\d{6}$/'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'pan_number' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $tenant->update(['name' => $data['display_name']]);
        $tenant->profile()->updateOrCreate(['tenant_id' => $tenant->id], $data);

        $this->auditLog->log('settings.profile_updated', 'settings', 'Updated business profile settings.', $tenant);

        return back()->with('status', 'Business profile updated successfully.');
    }

    public function updateBranding(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();

        $data = $request->validate([
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'secondary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $updates = [
            'primary_color' => $data['primary_color'],
            'secondary_color' => $data['secondary_color'],
        ];

        if ($request->hasFile('logo')) {
            $updates['logo_path'] = $this->fileService->storeLogo($request->file('logo'), $tenant);
        }

        $tenant->update($updates);

        $this->auditLog->log('settings.branding_updated', 'settings', 'Updated branding colors/logo.', $tenant);

        return back()->with('status', 'Branding & logo settings saved.');
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();

        $data = $request->validate([
            'currency' => ['required', 'in:INR,USD,EUR,GBP'],
            'timezone' => ['required', 'string', 'max:80'],
            'date_format' => ['required', 'in:d-m-Y,d/m/Y,Y-m-d,d M Y'],
            'time_format' => ['required', 'in:h:i A,H:i'],
            'invoice_prefix' => ['required', 'string', 'max:20'],
            'invoice_next_number' => ['required', 'integer', 'min:1'],
            'invoice_footer_note' => ['nullable', 'string', 'max:500'],
            'default_gst_rate' => ['required', 'numeric', 'min:0', 'max:28'],
            'tax_enabled' => ['nullable', 'boolean'],
            'tax_inclusive' => ['nullable', 'boolean'],
            'email_alerts' => ['nullable', 'boolean'],
            'sms_alerts' => ['nullable', 'boolean'],
            'renewal_alerts' => ['nullable', 'boolean'],
        ]);

        $entries = [
            ['general', 'currency', $data['currency'], 'string'],
            ['general', 'timezone', $data['timezone'], 'string'],
            ['general', 'date_format', $data['date_format'], 'string'],
            ['general', 'time_format', $data['time_format'], 'string'],
            ['invoice', 'prefix', $data['invoice_prefix'], 'string'],
            ['invoice', 'next_number', (string) $data['invoice_next_number'], 'integer'],
            ['invoice', 'footer_note', (string) ($data['invoice_footer_note'] ?? ''), 'string'],
            ['tax', 'tax_enabled', $request->boolean('tax_enabled') ? '1' : '0', 'boolean'],
            ['tax', 'default_gst_rate', (string) $data['default_gst_rate'], 'float'],
            ['tax', 'tax_inclusive', $request->boolean('tax_inclusive') ? '1' : '0', 'boolean'],
            ['notifications', 'email_alerts', $request->boolean('email_alerts') ? '1' : '0', 'boolean'],
            ['notifications', 'sms_alerts', $request->boolean('sms_alerts') ? '1' : '0', 'boolean'],
            ['notifications', 'renewal_alerts', $request->boolean('renewal_alerts') ? '1' : '0', 'boolean'],
        ];

        foreach ($entries as [$group, $key, $value, $type]) {
            TenantSetting::updateOrCreate(
                ['tenant_id' => $tenant->id, 'group' => $group, 'key' => $key],
                ['value' => $value, 'type' => $type]
            );
        }

        $this->auditLog->log('settings.preferences_updated', 'settings', 'Updated invoice, tax, locale, and notification settings.', $tenant);

        return back()->with('status', 'Business preferences updated successfully.');
    }

    public function uploadDocument(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $allowedMimes = implode(',', config('fastmedi.security.allowed_document_mimes', ['pdf', 'jpg', 'jpeg', 'png', 'webp']));
        $maxKb = (int) config('fastmedi.security.max_upload_kb', 5120);

        $data = $request->validate([
            'document_type' => ['required', 'string', 'max:80'],
            'document_label' => ['required', 'string', 'max:150'],
            'document_number' => ['nullable', 'string', 'max:120'],
            'expiry_date' => ['nullable', 'date'],
            'file' => ['required', 'file', "mimes:{$allowedMimes}", "max:{$maxKb}"],
        ]);

        $file = $request->file('file');
        $path = $this->fileService->storePrivateDocument($file, $tenant, 'documents');

        $document = BusinessDocument::create([
            'tenant_id' => $tenant->id,
            'uploaded_by' => $request->user()->id,
            'document_type' => $data['document_type'],
            'document_label' => $data['document_label'],
            'document_number' => $data['document_number'] ?? null,
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => (string) $file->getMimeType(),
            'file_size' => (int) $file->getSize(),
            'expiry_date' => $data['expiry_date'] ?? null,
            'status' => DocumentStatus::PENDING,
        ]);

        $this->auditLog->log('document.uploaded', 'documents', "Uploaded document '{$document->document_label}'.", $document);

        return back()->with('status', 'Verification document uploaded securely.');
    }

    public function downloadDocument(BusinessDocument $document): StreamedResponse
    {
        Gate::authorize('view', $document);

        return $this->fileService->downloadPrivate($document->file_path, $document->original_name);
    }

    public function deleteDocument(BusinessDocument $document): RedirectResponse
    {
        Gate::authorize('delete', $document);

        $this->fileService->deletePrivate($document->file_path);
        $document->delete();

        $this->auditLog->log('document.deleted', 'documents', "Deleted document '{$document->document_label}'.", $document);

        return back()->with('status', 'Document removed.');
    }
}
