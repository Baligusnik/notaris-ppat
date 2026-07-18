<?php

namespace App\Http\Controllers\User;

use App\Enums\ApplicationDocumentStatus;
use App\Enums\ApplicationStatus;
use App\Enums\DocumentRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\ApplicationDocument;
use App\Models\DocumentRequest;
use App\Services\AuditTrailService;
use App\Services\DatabaseNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class DocumentRequestUploadController extends Controller
{
    public function store(
        Request $request,
        DocumentRequest $documentRequest,
        AuditTrailService $auditTrail,
        DatabaseNotificationService $notifications,
    ): RedirectResponse {
        $documentRequest->loadMissing('fileApplication:id,user_id,status');

        abort_unless((int) $documentRequest->fileApplication?->user_id === (int) $request->user()->id, 403);
        abort_unless(in_array(DocumentRequestStatus::normalize($documentRequest->status), [
            DocumentRequestStatus::Pending->value,
            DocumentRequestStatus::Rejected->value,
        ], true), 403);

        $validated = $request->validate([
            'document_file' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'mimetypes:application/pdf,image/jpeg,image/png',
                'max:2048',
            ],
        ]);

        $file = $validated['document_file'];
        $extension = strtolower($file->extension() ?: $file->getClientOriginalExtension());
        $directory = "applications/{$documentRequest->file_application_id}/requested-documents/{$documentRequest->id}";
        $path = $directory.'/'.Str::uuid().'.'.$extension;
        $oldStatus = $documentRequest->status;

        $storedPath = Storage::disk('private')->putFileAs($directory, $file, basename($path));

        if ($storedPath === false) {
            throw new RuntimeException('Dokumen gagal disimpan. Silakan coba lagi.');
        }

        try {
            $applicationDocument = DB::transaction(function () use ($request, $documentRequest, $file, $path): ApplicationDocument {
                $applicationDocument = ApplicationDocument::create([
                    'file_application_id' => $documentRequest->file_application_id,
                    'document_request_id' => $documentRequest->id,
                    'document_name' => $documentRequest->document_name,
                    'document_type' => 'requested_document',
                    'file_path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                    'status' => ApplicationDocumentStatus::Uploaded->value,
                    'uploaded_by' => $request->user()->id,
                ]);

                $documentRequest->update([
                    'application_document_id' => $applicationDocument->id,
                    'status' => DocumentRequestStatus::Uploaded->value,
                    'uploaded_at' => now(),
                    'verified_by' => null,
                    'verified_at' => null,
                    'rejection_reason' => null,
                ]);

                $remainingRequests = DocumentRequest::query()
                    ->where('file_application_id', $documentRequest->file_application_id)
                    ->whereIn('status', [DocumentRequestStatus::Pending->value, DocumentRequestStatus::Rejected->value])
                    ->exists();

                if (! $remainingRequests) {
                    $documentRequest->fileApplication?->update(['status' => ApplicationStatus::InProcess->value]);
                }

                return $applicationDocument;
            });
        } catch (Throwable $exception) {
            Storage::disk('private')->delete($path);

            throw $exception;
        }

        $auditTrail->record(
            $request,
            DocumentRequestStatus::normalize($oldStatus) === DocumentRequestStatus::Rejected->value ? 'document_request.reuploaded' : 'document_request.uploaded',
            'success',
            'document_request',
            (string) $documentRequest->id,
            [
                'file_application_id' => $documentRequest->file_application_id,
                'application_document_id' => $applicationDocument->id,
                'old_status' => $oldStatus,
                'new_status' => DocumentRequestStatus::Uploaded->value,
            ],
        );

        $notifications->notifyMany(
            $notifications->internalRecipients(),
            DocumentRequestStatus::normalize($oldStatus) === DocumentRequestStatus::Rejected->value ? 'document_request.reuploaded' : 'document_request.uploaded',
            'Client mengunggah dokumen',
            "{$request->user()->name} mengunggah {$documentRequest->document_name}.",
            route('admin.applications.show', $documentRequest->file_application_id, false),
            ['document_request_id' => $documentRequest->id, 'file_application_id' => $documentRequest->file_application_id, 'application_document_id' => $applicationDocument->id],
        );

        return redirect()
            ->route('user.dashboard', ['open' => 'documents'])
            ->with('document_message', 'Dokumen berhasil diunggah dan menunggu verifikasi staff.');
    }
}
