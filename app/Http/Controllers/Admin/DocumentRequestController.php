<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationStatus;
use App\Enums\DocumentRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\DocumentRequest as DocumentRequestModel;
use App\Models\FileApplication;
use App\Services\AuditTrailService;
use App\Services\DatabaseNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DocumentRequestController extends Controller
{
    public function store(Request $request, FileApplication $fileApplication, AuditTrailService $auditTrail, DatabaseNotificationService $notifications): RedirectResponse
    {
        $this->ensureApprovedStaff($request);

        $validated = $request->validate([
            'document_name' => ['required', 'string', 'max:255'],
            'client_instruction' => ['nullable', 'string', 'max:5000'],
            'internal_note' => ['nullable', 'string', 'max:5000'],
            'note' => ['nullable', 'string', 'max:5000'],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $documentRequest = DB::transaction(function () use ($request, $fileApplication, $validated): DocumentRequestModel {
            $documentRequest = DocumentRequestModel::create([
                'file_application_id' => $fileApplication->id,
                'document_name' => $validated['document_name'],
                'note' => $validated['client_instruction'] ?? $validated['note'] ?? null,
                'client_instruction' => $validated['client_instruction'] ?? $validated['note'] ?? null,
                'internal_note' => $validated['internal_note'] ?? null,
                'due_date' => $validated['due_date'] ?? null,
                'status' => DocumentRequestStatus::Pending->value,
                'requested_by' => $request->user()->id,
                'requested_at' => now(),
            ]);

            $fileApplication->update(['status' => ApplicationStatus::WaitingClient->value]);

            return $documentRequest;
        });

        $auditTrail->record(
            $request,
            'document_request.created',
            'success',
            'document_request',
            (string) $documentRequest->id,
            [
                'file_application_id' => $fileApplication->id,
                'status' => DocumentRequestStatus::Pending->value,
                'has_client_instruction' => filled($documentRequest->client_instruction),
                'has_internal_note' => filled($documentRequest->internal_note),
                'has_due_date' => filled($documentRequest->due_date),
            ],
        );

        if ($fileApplication->user) {
            $notifications->notify(
                $fileApplication->user,
                'document_request.created',
                'Dokumen tambahan diminta',
                "Mohon unggah {$documentRequest->document_name} untuk berkas {$fileApplication->file_number}.",
                route('user.dashboard', ['open' => 'documents'], false),
                ['document_request_id' => $documentRequest->id, 'file_application_id' => $fileApplication->id],
            );
        }

        $dashboardRoute = $request->user()?->role === 'notary' ? 'notaris.dashboard' : 'admin.dashboard';

        return redirect()
            ->route($dashboardRoute, ['open' => 'documents'])
            ->with('admin_message', 'Permintaan dokumen tambahan berhasil dikirim ke klien.');
    }

    public function cancel(Request $request, DocumentRequestModel $documentRequest, AuditTrailService $auditTrail): RedirectResponse
    {
        $this->ensureApprovedStaff($request);

        $validated = $request->validate([
            'internal_note' => ['nullable', 'string', 'max:5000'],
        ]);

        abort_if(in_array(DocumentRequestStatus::normalize($documentRequest->status), [
            DocumentRequestStatus::Approved->value,
            DocumentRequestStatus::Cancelled->value,
        ], true), 403);

        $oldStatus = $documentRequest->status;

        DB::transaction(function () use ($documentRequest, $validated): void {
            $documentRequest->update([
                'status' => DocumentRequestStatus::Cancelled->value,
                'internal_note' => $validated['internal_note'] ?? $documentRequest->internal_note,
            ]);

            $hasOpenRequests = DocumentRequestModel::query()
                ->where('file_application_id', $documentRequest->file_application_id)
                ->whereIn('status', [DocumentRequestStatus::Pending->value, DocumentRequestStatus::Rejected->value])
                ->exists();

            if (! $hasOpenRequests) {
                $documentRequest->fileApplication?->update(['status' => ApplicationStatus::InProcess->value]);
            }
        });

        $auditTrail->record(
            $request,
            'document_request.cancelled',
            'success',
            'document_request',
            (string) $documentRequest->id,
            [
                'file_application_id' => $documentRequest->file_application_id,
                'old_status' => $oldStatus,
                'new_status' => DocumentRequestStatus::Cancelled->value,
                'has_internal_note' => filled($validated['internal_note'] ?? null),
            ],
        );

        return redirect()
            ->route('admin.applications.show', $documentRequest->file_application_id)
            ->with('admin_message', 'Permintaan dokumen berhasil dibatalkan.');
    }

    private function ensureApprovedStaff(Request $request): void
    {
        $user = $request->user();

        if ($user?->role === 'staff') {
            abort_unless(($user->approval_status ?? 'approved') === 'approved', 403);
        }
    }
}
