<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationDocumentStatus;
use App\Enums\DocumentRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\ApplicationDocument;
use App\Models\DocumentRequest;
use App\Services\AuditTrailService;
use App\Services\DatabaseNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApplicationDocumentController extends Controller
{
    public function approve(Request $request, ApplicationDocument $applicationDocument, AuditTrailService $auditTrail, DatabaseNotificationService $notifications): RedirectResponse
    {
        $this->ensureApprovedStaff($request);

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $applicationDocument->loadMissing('documentRequest');
        $oldDocumentStatus = $applicationDocument->status;
        $oldRequestStatus = $applicationDocument->documentRequest?->status;

        DB::transaction(function () use ($request, $applicationDocument, $validated): void {
            $applicationDocument->update([
                'status' => ApplicationDocumentStatus::Approved->value,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
                'note' => $validated['note'] ?? $applicationDocument->note,
            ]);

            $this->relatedDocumentRequest($applicationDocument)?->update([
                'application_document_id' => $applicationDocument->id,
                'status' => DocumentRequestStatus::Approved->value,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
                'rejection_reason' => null,
            ]);
        });

        $auditTrail->record(
            $request,
            'document_request.approved',
            'success',
            'application_document',
            (string) $applicationDocument->id,
            [
                'file_application_id' => $applicationDocument->file_application_id,
                'document_request_id' => $this->relatedDocumentRequest($applicationDocument)?->id,
                'old_document_status' => $oldDocumentStatus,
                'new_document_status' => ApplicationDocumentStatus::Approved->value,
                'old_request_status' => $oldRequestStatus,
                'new_request_status' => DocumentRequestStatus::Approved->value,
            ],
        );

        if ($applicationDocument->fileApplication?->user) {
            $notifications->notify(
                $applicationDocument->fileApplication->user,
                'document.approved',
                'Dokumen diterima',
                "{$applicationDocument->document_name} sudah diverifikasi.",
                route('user.dashboard', ['open' => 'documents'], false),
                ['application_document_id' => $applicationDocument->id, 'file_application_id' => $applicationDocument->file_application_id],
            );
        }

        return redirect()
            ->route('admin.applications.show', $applicationDocument->file_application_id)
            ->with('admin_message', 'Dokumen berhasil diverifikasi.');
    }

    public function reject(Request $request, ApplicationDocument $applicationDocument, AuditTrailService $auditTrail, DatabaseNotificationService $notifications): RedirectResponse
    {
        $this->ensureApprovedStaff($request);

        $validated = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:5000', 'required_without:note'],
            'note' => ['nullable', 'string', 'max:5000', 'required_without:rejection_reason'],
            'internal_note' => ['nullable', 'string', 'max:5000'],
        ]);

        $applicationDocument->loadMissing('documentRequest');
        $reason = $validated['rejection_reason'] ?? $validated['note'];
        $oldDocumentStatus = $applicationDocument->status;
        $oldRequestStatus = $applicationDocument->documentRequest?->status;

        DB::transaction(function () use ($request, $applicationDocument, $validated, $reason): void {
            $applicationDocument->update([
                'status' => ApplicationDocumentStatus::Rejected->value,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
                'note' => $reason,
            ]);

            $this->relatedDocumentRequest($applicationDocument)?->update([
                'application_document_id' => $applicationDocument->id,
                'status' => DocumentRequestStatus::Rejected->value,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
                'rejection_reason' => $reason,
                'internal_note' => $validated['internal_note'] ?? $this->relatedDocumentRequest($applicationDocument)?->internal_note,
            ]);
        });

        $auditTrail->record(
            $request,
            'document_request.rejected',
            'success',
            'application_document',
            (string) $applicationDocument->id,
            [
                'file_application_id' => $applicationDocument->file_application_id,
                'document_request_id' => $this->relatedDocumentRequest($applicationDocument)?->id,
                'old_document_status' => $oldDocumentStatus,
                'new_document_status' => ApplicationDocumentStatus::Rejected->value,
                'old_request_status' => $oldRequestStatus,
                'new_request_status' => DocumentRequestStatus::Rejected->value,
            ],
        );

        if ($applicationDocument->fileApplication?->user) {
            $notifications->notify(
                $applicationDocument->fileApplication->user,
                'document.rejected',
                'Dokumen perlu diperbaiki',
                "{$applicationDocument->document_name} ditolak. Silakan cek catatan verifikasi.",
                route('user.dashboard', ['open' => 'documents'], false),
                ['application_document_id' => $applicationDocument->id, 'file_application_id' => $applicationDocument->file_application_id],
            );
        }

        return redirect()
            ->route('admin.applications.show', $applicationDocument->file_application_id)
            ->with('admin_message', 'Dokumen ditolak dan catatan verifikasi tersimpan.');
    }

    private function relatedDocumentRequest(ApplicationDocument $applicationDocument): ?DocumentRequest
    {
        return $applicationDocument->documentRequest
            ?: DocumentRequest::query()
                ->where('application_document_id', $applicationDocument->id)
                ->first();
    }

    private function ensureApprovedStaff(Request $request): void
    {
        $user = $request->user();

        if ($user?->role === 'staff') {
            abort_unless(($user->approval_status ?? 'approved') === 'approved', 403);
        }
    }
}
