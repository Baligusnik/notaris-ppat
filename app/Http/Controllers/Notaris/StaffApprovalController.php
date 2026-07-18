<?php

namespace App\Http\Controllers\Notaris;

use App\Http\Controllers\Controller;
use App\Enums\AccountStatus;
use App\Enums\StaffApprovalStatus;
use App\Models\User;
use App\Services\AuditTrailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StaffApprovalController extends Controller
{
    public function approve(Request $request, User $staff, AuditTrailService $auditTrail): RedirectResponse
    {
        DB::table('users')
            ->where('id', $staff->id)
            ->where('role', 'staff')
            ->update([
                'status' => 'active',
                'approval_status' => StaffApprovalStatus::Approved->value,
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
                'rejected_by' => null,
                'rejected_at' => null,
                'rejection_reason' => null,
                'updated_at' => now(),
            ]);

        $auditTrail->record($request, 'staff.approved', 'success', 'user', (string) $staff->id, [
            'approved_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('notaris.dashboard', ['open' => 'staff'])
            ->with('staff_message', 'Staf berhasil di-ACC dan sudah bisa login ke dashboard staf.');
    }

    public function reject(Request $request, User $staff, AuditTrailService $auditTrail): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:255'],
        ]);

        DB::table('users')
            ->where('id', $staff->id)
            ->where('role', 'staff')
            ->where('approval_status', StaffApprovalStatus::Pending->value)
            ->update([
                'status' => AccountStatus::Inactive->value,
                'approval_status' => StaffApprovalStatus::Rejected->value,
                'rejected_by' => $request->user()->id,
                'rejected_at' => now(),
                'rejection_reason' => $validated['rejection_reason'] ?? 'Pendaftaran staf ditolak oleh Notaris.',
                'updated_at' => now(),
            ]);

        $auditTrail->record($request, 'staff.rejected', 'success', 'user', (string) $staff->id, [
            'rejected_by' => $request->user()->id,
            'reason' => $validated['rejection_reason'] ?? null,
        ]);

        return redirect()
            ->route('notaris.dashboard', ['open' => 'staff'])
            ->with('staff_message', 'Pendaftaran staf ditolak.');
    }

    public function block(Request $request, User $staff, AuditTrailService $auditTrail): RedirectResponse
    {
        DB::table('users')
            ->where('id', $staff->id)
            ->whereIn('role', ['admin', 'staff'])
            ->update([
                'status' => AccountStatus::Blocked->value,
                'approval_status' => StaffApprovalStatus::Rejected->value,
                'rejected_by' => $request->user()->id,
                'rejected_at' => now(),
                'rejection_reason' => 'Akun diblokir karena resign/tidak aktif.',
                'updated_at' => now(),
            ]);

        $auditTrail->record($request, 'staff.blocked_resigned', 'success', 'user', (string) $staff->id, [
            'blocked_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('notaris.dashboard', ['open' => 'staff'])
            ->with('staff_message', 'Akun staf sudah diblokir/resign.');
    }
}
