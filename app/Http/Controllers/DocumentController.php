<?php

namespace App\Http\Controllers;

use App\Models\ApplicationDocument;
use App\Models\User;
use App\Services\AuditTrailService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function preview(Request $request, ApplicationDocument $applicationDocument, AuditTrailService $auditTrail): StreamedResponse
    {
        $this->authorizeDocumentAccess($request->user(), $applicationDocument);

        [$disk, $path] = $this->resolveStoredDocument($applicationDocument);

        $auditTrail->record($request, 'document.previewed', 'success', 'application_document', (string) $applicationDocument->id, [
            'file_application_id' => $applicationDocument->file_application_id,
            'document_type' => $applicationDocument->document_type,
            'mime_type' => $applicationDocument->mime_type,
            'file_size' => $applicationDocument->file_size,
            'storage_disk' => $disk,
        ]);

        return Storage::disk($disk)->response(
            $path,
            $this->safeDownloadName($applicationDocument),
            $this->securityHeaders($applicationDocument)
        );
    }

    public function download(Request $request, ApplicationDocument $applicationDocument, AuditTrailService $auditTrail): StreamedResponse
    {
        $this->authorizeDocumentAccess($request->user(), $applicationDocument);

        [$disk, $path] = $this->resolveStoredDocument($applicationDocument);

        $auditTrail->record($request, 'document.downloaded', 'success', 'application_document', (string) $applicationDocument->id, [
            'file_application_id' => $applicationDocument->file_application_id,
            'document_type' => $applicationDocument->document_type,
            'mime_type' => $applicationDocument->mime_type,
            'file_size' => $applicationDocument->file_size,
            'storage_disk' => $disk,
        ]);

        return Storage::disk($disk)->download(
            $path,
            $this->safeDownloadName($applicationDocument),
            $this->securityHeaders($applicationDocument)
        );
    }

    private function authorizeDocumentAccess(?User $user, ApplicationDocument $document): void
    {
        abort_unless($user, 403);

        $document->loadMissing('fileApplication:id,user_id');

        $role = $user->normalizedRole();

        if ($role === 'client') {
            abort_unless((int) $document->fileApplication?->user_id === (int) $user->id, 403);

            return;
        }

        if (in_array($role, ['staff', 'admin', 'notary'], true)) {
            abort_unless($user->status === 'active', 403);

            if ($role === 'staff') {
                abort_unless(($user->approval_status ?? 'approved') === 'approved', 403);
            }

            return;
        }

        abort(403);
    }

    /**
     * @return array{0:string,1:string}
     */
    private function resolveStoredDocument(ApplicationDocument $document): array
    {
        abort_unless(filled($document->file_path), 404);

        $path = ltrim(str_replace('\\', '/', $document->file_path), '/');

        abort_if(str_contains($path, '..'), 404);

        if (Storage::disk('private')->exists($path)) {
            return ['private', $path];
        }

        if (Storage::disk('public')->exists($path)) {
            return ['public', $path];
        }

        abort(404, 'File dokumen tidak ditemukan.');
    }

    private function safeDownloadName(ApplicationDocument $document): string
    {
        return $document->original_name ?: str($document->document_name)->slug('-')->append('.pdf')->toString();
    }

    /**
     * @return array<string, string>
     */
    private function securityHeaders(ApplicationDocument $document): array
    {
        return array_filter([
            'Content-Type' => $document->mime_type ?: null,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
        ]);
    }
}
