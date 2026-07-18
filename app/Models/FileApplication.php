<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FileApplication extends Model
{
    protected $fillable = [
        'user_id',
        'office_service_id',
        'service_code',
        'file_number',
        'tracking_code',
        'applicant_name',
        'applicant_phone',
        'applicant_email',
        'status',
        'current_step',
        'note_for_staff',
        'transaction_data',
        'submitted_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'current_step' => 'integer',
            'transaction_data' => 'array',
            'submitted_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function officeService(): BelongsTo
    {
        return $this->belongsTo(OfficeService::class);
    }

    public function progressSteps(): HasMany
    {
        return $this->hasMany(FileProgressStep::class);
    }

    public function applicationParties(): HasMany
    {
        return $this->hasMany(ApplicationParty::class);
    }

    public function applicationDocuments(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    public function documentRequests(): HasMany
    {
        return $this->hasMany(DocumentRequest::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
