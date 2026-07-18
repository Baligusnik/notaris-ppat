<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $today = now()->toDateString();
        $nowTime = now('Asia/Makassar')->format('H:i:s');

        DB::table('staff_attendances')->updateOrInsert(
            ['user_id' => $user->id, 'attendance_date' => $today],
            [
                'check_in_time' => $nowTime,
                'status' => now('Asia/Makassar')->format('H:i') > '09:00' ? 'late' : 'present',
                'note' => 'Absensi melalui dashboard admin/staf.',
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return redirect()
            ->route('admin.dashboard')
            ->with('admin_message', 'Absensi hari ini berhasil disimpan.');
    }
}
