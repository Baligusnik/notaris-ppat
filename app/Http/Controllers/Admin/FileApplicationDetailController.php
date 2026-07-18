<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FileApplication;
use App\Models\ServiceWorkflowStep;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FileApplicationDetailController extends Controller
{
    public function show(Request $request, FileApplication $fileApplication): View
    {
        $fileApplication->load([
            'user:id,name,phone,role',
            'officeService:id,name,category',
            'applicationParties' => fn ($query) => $query->orderBy('id'),
            'applicationDocuments' => fn ($query) => $query->latest(),
            'applicationDocuments.uploadedBy:id,name,role',
            'applicationDocuments.verifiedBy:id,name,role',
            'progressSteps' => fn ($query) => $query->orderBy('position')->orderBy('created_at'),
            'progressSteps.updatedBy:id,name,role',
            'documentRequests' => fn ($query) => $query->latest(),
            'documentRequests.requestedBy:id,name,role',
            'documentRequests.verifiedBy:id,name,role',
            'documentRequests.applicationDocument',
            'appointments' => fn ($query) => $query->orderByDesc('appointment_date')->orderByDesc('appointment_time'),
            'appointments.user:id,name,role',
            'appointments.approvedBy:id,name,role',
        ]);

        return view('admin.applications.show', [
            'application' => $fileApplication,
            'statusLabels' => $this->statusLabels(),
            'progressLabels' => $this->progressLabels(),
            'appointmentLabels' => $this->appointmentLabels(),
            'transactionRows' => $this->flattenData($fileApplication->transaction_data ?? []),
            'workflowSteps' => $this->workflowSteps($fileApplication),
        ]);
    }

    private function workflowSteps(FileApplication $fileApplication)
    {
        if (! $fileApplication->service_code) {
            return collect();
        }

        return ServiceWorkflowStep::query()
            ->where('service_code', $fileApplication->service_code)
            ->where('is_active', true)
            ->orderBy('step_number')
            ->get();
    }

    private function statusLabels(): array
    {
        return [
            'submitted' => 'Diajukan',
            'in_process' => 'Dalam Proses',
            'waiting_document' => 'Menunggu Dokumen',
            'waiting_client' => 'Menunggu Tindakan Client',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];
    }

    private function progressLabels(): array
    {
        return [
            'pending' => 'Belum Dimulai',
            'running' => 'Sedang Diproses',
            'in_progress' => 'Sedang Diproses',
            'waiting_client' => 'Menunggu Client',
            'done' => 'Selesai',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];
    }

    private function appointmentLabels(): array
    {
        return [
            'requested' => 'Menunggu ACC',
            'pending' => 'Menunggu ACC',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'rescheduled' => 'Dijadwalkan Ulang',
            'alternative_proposed' => 'Jadwal Alternatif',
            'cancelled' => 'Dibatalkan',
            'completed' => 'Selesai',
        ];
    }

    private function flattenData(array $data, string $prefix = ''): array
    {
        $rows = [];

        foreach ($data as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $label = trim($prefix.' '.$this->humanizeKey((string) $key));

            if (is_array($value)) {
                if ($value === []) {
                    continue;
                }

                if (array_is_list($value) && collect($value)->every(fn ($item) => ! is_array($item))) {
                    $rows[] = ['label' => $label, 'value' => implode(', ', $value)];
                    continue;
                }

                $rows = array_merge($rows, $this->flattenData($value, $label));
                continue;
            }

            $rows[] = [
                'label' => $label,
                'value' => is_bool($value) ? ($value ? 'Ya' : 'Tidak') : (string) $value,
            ];
        }

        return $rows;
    }

    private function humanizeKey(string $key): string
    {
        return str($key)
            ->replace(['_', '-'], ' ')
            ->title()
            ->toString();
    }
}
