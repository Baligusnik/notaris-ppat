<?php

namespace App\Http\Controllers;

use App\Services\AuditTrailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function read(Request $request, string $notification, AuditTrailService $auditTrail): RedirectResponse
    {
        $affected = DB::table('notifications')
            ->where('id', $notification)
            ->where('notifiable_type', get_class($request->user()))
            ->where('notifiable_id', $request->user()->id)
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
                'updated_at' => now(),
            ]);

        abort_if($affected === 0 && ! DB::table('notifications')
            ->where('id', $notification)
            ->where('notifiable_type', get_class($request->user()))
            ->where('notifiable_id', $request->user()->id)
            ->exists(), 404);

        $auditTrail->record($request, 'notification.read', 'success', 'notification', $notification, [
            'changed' => $affected > 0,
        ]);

        return back()->with('notification_message', 'Notifikasi ditandai sudah dibaca.');
    }

    public function readAll(Request $request, AuditTrailService $auditTrail): RedirectResponse
    {
        $affected = DB::table('notifications')
            ->where('notifiable_type', get_class($request->user()))
            ->where('notifiable_id', $request->user()->id)
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
                'updated_at' => now(),
            ]);

        $auditTrail->record($request, 'notification.read_all', 'success', 'notification', null, [
            'changed_count' => $affected,
        ]);

        return back()->with('notification_message', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
