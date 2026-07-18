<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Enums\StaffApprovalStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Services\Maintenance\EmergencyModeService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Menangani business logic autentikasi dan registrasi akun.
 */
class AuthenticationService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly EmergencyModeService $emergencyMode,
    ) {
    }

    /**
     * Melakukan login dan memastikan akun aktif sebelum masuk dashboard.
     *
     * @param array{email:string,password:string,remember?:bool} $credentials
     */
    public function login(array $credentials): User
    {
        $remember = (bool) ($credentials['remember'] ?? false);

        if (! Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
        ], $remember)) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password tidak sesuai.',
            ]);
        }

        /** @var User $user */
        $user = Auth::user();

        if ($this->emergencyMode->isEnabled() && ! $user->hasRole([UserRole::Notary->value])) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'Sistem sedang dalam Emergency Mode. Untuk sementara hanya Super Admin yang dapat masuk.',
            ]);
        }

        if (! $user->isActive()) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => $this->inactiveAccountMessage($user),
            ]);
        }

        $this->users->updateLastLogin($user);

        return $user;
    }

    /**
     * Menentukan dashboard tujuan berdasarkan role user.
     */
    public function dashboardRouteFor(User $user): string
    {
        return match ($user->role) {
            'notary', 'notaris' => route('notaris.dashboard'),
            'admin', 'staff' => route('admin.dashboard'),
            default => route('user.dashboard'),
        };
    }

    /**
     * Mengecek apakah akun notaris utama sudah tersedia.
     */
    public function notaryExists(): bool
    {
        return $this->users->notaryExists();
    }

    /**
     * Mengambil informasi status akun staf untuk validasi login awal.
     *
     * @return array{is_staff:bool,status:?string,message:?string}
     */
    public function staffStatus(string $email): array
    {
        $user = $this->users->findStaffByEmail($email);

        if (! $user) {
            return [
                'is_staff' => false,
                'status' => null,
                'message' => null,
            ];
        }

        return [
            'is_staff' => true,
            'status' => $user->status,
            'message' => match ($user->status) {
                'pending' => 'Akun staff Anda sedang menunggu persetujuan Notaris.',
                'active' => 'Email staf sudah aktif. Silakan lanjut login.',
                'rejected' => 'Akun Anda tidak disetujui. Silakan hubungi kantor.',
                'inactive', 'blocked', 'resigned' => 'Akun Anda tidak aktif. Silakan hubungi administrator.',
                default => 'Status akun staf belum dapat digunakan.',
            },
        ];
    }

    /**
     * Membuat akun baru sesuai role register.
     *
     * @param array{name:string,email:string,phone?:?string,password:string,role:string} $data
     */
    public function register(array $data): User
    {
        $role = UserRole::storageValue($data['role']);

        if ($role === UserRole::Notary->value && $this->users->notaryExists()) {
            throw ValidationException::withMessages([
                'role' => 'Akun notaris hanya dapat dibuat satu kali.',
            ]);
        }

        return $this->users->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'position' => $data['position'] ?? null,
            'password' => Hash::make($data['password']),
            'role' => $role,
            'status' => AccountStatus::Active->value,
            'approval_status' => $role === UserRole::Staff->value ? StaffApprovalStatus::Pending->value : StaffApprovalStatus::Approved->value,
            'approved_at' => $role === UserRole::Staff->value ? null : now(),
            'is_primary_notary' => $role === UserRole::Notary->value,
        ]);
    }

    /**
     * Menghasilkan pesan akun tidak aktif sesuai status dan role.
     */
    private function inactiveAccountMessage(User $user): string
    {
        return match (true) {
            $user->approval_status === StaffApprovalStatus::Pending->value => $user->hasRole(UserRole::Staff->value)
                ? 'Akun staff Anda sedang menunggu persetujuan Notaris.'
                : 'Akun Anda masih menunggu persetujuan.',
            $user->approval_status === StaffApprovalStatus::Rejected->value => 'Akun Anda tidak disetujui. Silakan hubungi kantor.',
            AccountStatus::normalize($user->status) !== AccountStatus::Active->value => 'Akun Anda tidak aktif. Silakan hubungi administrator.',
            default => 'Akun belum aktif atau sedang diblokir.',
        };
    }
}
