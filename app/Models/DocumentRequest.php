<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentRequest extends Model
{
    protected $fillable = [
        'file_application_id',
        'application_document_id',
        'document_name',
        'note',
        'client_instruction',
        'internal_note',
        'rejection_reason',
        'due_date',
        'status',
        'requested_by',
        'requested_at',
        'uploaded_at',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'requested_at' => 'datetime',
            'uploaded_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function fileApplication(): BelongsTo
    {
        return $this->belongsTo(FileApplication::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function applicationDocument(): BelongsTo
    {
        return $this->belongsTo(ApplicationDocument::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
