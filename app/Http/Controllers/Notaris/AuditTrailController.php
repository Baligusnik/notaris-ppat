<?php

namespace App\Http\Controllers\Notaris;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditTrailController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'role' => ['nullable', 'string', 'max:40'],
            'action' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:120'],
            'application_id' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:120'],
        ]);

        $auditEvents = AuditEvent::query()
            ->with('user:id,name,email,role')
            ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
            ->when($filters['user_id'] ?? null, fn ($query, $userId) => $query->where('user_id', $userId))
            ->when($filters['role'] ?? null, fn ($query, $role) => $query->where(fn ($nested) => $nested->where('actor_role', $role)->orWhere('role', $role)))
            ->when($filters['action'] ?? null, fn ($query, $action) => $query->where('action', 'like', '%'.$action.'%'))
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->when($filters['application_id'] ?? null, fn ($query, $applicationId) => $query->where('application_id', $applicationId))
            ->when($filters['q'] ?? null, function ($query, $keyword): void {
                $query->where(function ($nested) use ($keyword): void {
                    $nested->where('action', 'like', '%'.$keyword.'%')
                        ->orWhere('object_type', 'like', '%'.$keyword.'%')
                        ->orWhere('object_id', 'like', '%'.$keyword.'%');
                });
            })
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        return view('notaris.audit-trails.index', [
            'auditEvents' => $auditEvents,
            'filters' => $filters,
        ]);
    }
}
