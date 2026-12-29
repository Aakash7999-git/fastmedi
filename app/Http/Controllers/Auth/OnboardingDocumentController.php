<?php

namespace App\Http\Controllers\Auth;

use App\Enums\DocumentStatus;
use App\Http\Controllers\Controller;
use App\Models\BusinessDocument;
use App\Services\Audit\AuditLogService;
use App\Services\Storage\TenantFileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OnboardingDocumentController extends Controller
{
    public function __construct(
        protected TenantFileService $fileService,
        protected AuditLogService $auditLog,
    ) {}

    public function store(Request $request): RedirectResponse
    {
        $tenant = $request->user()->primaryTenant();
        abort_unless($tenant !== null, 404);

        $allowedMimes = implode(',', config('fastmedi.security.allowed_document_mimes', ['pdf', 'jpg', 'jpeg', 'png', 'webp']));
        $maxKb = (int) config('fastmedi.security.max_upload_kb', 5120);

        $data = $request->validate([
            'document_type' => ['required', 'string', 'max:80'],
            'document_label' => ['required', 'string', 'max:150'],
            'document_number' => ['nullable', 'string', 'max:120'],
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
            'status' => DocumentStatus::PENDING,
        ]);

        $this->auditLog->log('document.uploaded', 'documents', "Onboarding document '{$document->document_label}' uploaded.", $document, null, null, $tenant->id);

        return back()->with('status', 'Verification document uploaded for review.');
    }
}
