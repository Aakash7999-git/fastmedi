<?php

namespace App\Services\Storage;

use App\Models\Tenant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantFileService
{
    public function storeLogo(UploadedFile $file, Tenant $tenant): string
    {
        $directory = 'tenants/'.$tenant->uuid.'/branding';
        $extension = strtolower($file->getClientOriginalExtension() ?: 'png');
        $filename = 'logo-'.Str::random(12).'.'.$extension;

        if ($tenant->logo_path && Storage::disk('public')->exists($tenant->logo_path)) {
            Storage::disk('public')->delete($tenant->logo_path);
        }

        return $file->storeAs($directory, $filename, 'public');
    }

    public function storePrivateDocument(UploadedFile $file, Tenant $tenant, string $subfolder = 'documents'): string
    {
        $safeFolder = trim(preg_replace('/[^a-zA-Z0-9_\-\/]/', '', $subfolder) ?? 'documents', '/');
        $directory = 'tenants/'.$tenant->uuid.'/'.$safeFolder;
        $extension = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $filename = Str::uuid()->toString().'.'.$extension;

        return $file->storeAs($directory, $filename, 'local');
    }

    public function downloadPrivate(string $path, string $downloadName): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($path), 404, 'File not found.');

        return Storage::disk('local')->download($path, $downloadName);
    }

    public function deletePrivate(?string $path): void
    {
        if ($path && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }
}
