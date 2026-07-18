<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\AccountStatus;
use App\Enums\StaffApprovalStatus;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'phone',
    'position',
    'role',
    'status',
    'approval_status',
    'approved_by',
    'approved_at',
    'rejected_by',
    'rejected_at',
    'rejection_reason',
    'is_primary_notary',
    'device_token',
    'last_login_at',
    'password',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'is_primary_notary' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function isActive(): bool
    {
        if (! AccountStatus::canLogin($this->status)) {
            return false;
        }

        if ($this->isStaff() && ! StaffApprovalStatus::isApproved($this->approval_status)) {
            return false;
        }

        return true;
    }

    public function isStaff(): bool
    {
        return $this->normalizedRole() === UserRole::Staff->value;
    }

    public function normalizedRole(): ?string
    {
        return UserRole::normalize($this->role);
    }

    public function fileApplications(): HasMany
    {
        return $this->hasMany(FileApplication::class);
    }

    public function uploadedDocuments(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class, 'uploaded_by');
    }

    public function verifiedDocuments(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class, 'verified_by');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function createdDeedNumberings(): HasMany
    {
        return $this->hasMany(DeedNumbering::class, 'created_by');
    }

    public function updatedDeedNumberings(): HasMany
    {
        return $this->hasMany(DeedNumbering::class, 'updated_by');
    }

    public function openedRepertoriumPeriods(): HasMany
    {
        return $this->hasMany(RepertoriumPeriod::class, 'opened_by');
    }

    public function lockedRepertoriumPeriods(): HasMany
    {
        return $this->hasMany(RepertoriumPeriod::class, 'locked_by');
    }

    public function generatedRepertoriumExports(): HasMany
    {
        return $this->hasMany(RepertoriumExport::class, 'generated_by');
    }

    public function progressUpdates(): HasMany
    {
        return $this->hasMany(FileProgressStep::class, 'updated_by');
    }

    public function documentRequests(): HasMany
    {
        return $this->hasMany(DocumentRequest::class, 'requested_by');
    }

    public function verifiedDocumentRequests(): HasMany
    {
        return $this->hasMany(DocumentRequest::class, 'verified_by');
    }

    public function hasRole(string|array $roles): bool
    {
        $normalizedRoles = array_map(
            fn (string $role) => UserRole::normalize($role),
            (array) $roles,
        );

        return in_array($this->normalizedRole(), $normalizedRoles, true);
    }

    public function hasPermission(string $permission): bool
    {
        return str_starts_with($permission, 'maintenance.')
            && $this->hasRole(config('maintenance.super_admin_roles', ['notary']));
    }
}
