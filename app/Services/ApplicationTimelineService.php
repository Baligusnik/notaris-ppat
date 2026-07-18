<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ApplicationTimelineService
{
    private const ACTIVE_STATUSES = ['submitted', 'in_process', 'waiting_client', 'waiting_document'];

    /**
     * @param Collection<int, object> $applications
     * @return Collection<int, object>
     */
    public function lateApplications(Collection $applications, int $days = 7): Collection
    {
        $references = $this->timelineReferences($applications->pluck('id')->filter()->values());
        $deadlineColumnExists = Schema::hasColumn('file_applications', 'estimated_completion_at');

        return $applications
            ->filter(function ($application) use ($references, $deadlineColumnExists, $days): bool {
                if (! in_array($application->status, self::ACTIVE_STATUSES, true)) {
                    return false;
                }

                if ($deadlineColumnExists && filled($application->estimated_completion_at ?? null)) {
                    return Carbon::parse($application->estimated_completion_at)->lt(now());
                }

                $referenceAt = $references->get($application->id)
                    ?? ($application->submitted_at ?? null)
                    ?? ($application->created_at ?? null)
                    ?? ($application->updated_at ?? null);

                return $referenceAt && Carbon::parse($referenceAt)->lt(now()->subDays($days));
            })
            ->values();
    }

    /**
     * @param Collection<int, int|string> $applicationIds
     * @return Collection<int, string>
     */
    private function timelineReferences(Collection $applicationIds): Collection
    {
        if ($applicationIds->isEmpty()) {
            return collect();
        }

        return DB::table('file_progress_steps')
            ->whereIn('file_application_id', $applicationIds)
            ->selectRaw('file_application_id, MAX(COALESCE(started_at, updated_at, created_at)) as reference_at')
            ->groupBy('file_application_id')
            ->pluck('reference_at', 'file_application_id');
    }
}
