<table>
    <thead>
        <tr>
            <th>Waktu</th>
            <th>User</th>
            <th>Aksi</th>
            <th>Objek</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        @php($auditRows = $auditLogs ?? $auditEvents)
        @forelse ($auditRows as $event)
            <tr>
                <td>{{ optional($event->created_at)->format('d M Y H:i') }}</td>
                <td>{{ $event->role ?? '-' }} #{{ $event->user_id ?? '-' }}</td>
                <td>{{ $event->action }}</td>
                <td>{{ $event->module ?? $event->object_type ?? '-' }} {{ isset($event->object_id) && $event->object_id ? '#'.$event->object_id : '' }}</td>
                <td><span class="pill {{ $event->status === 'success' ? 'ok' : ($event->status === 'failed' ? 'bad' : 'warn') }}">{{ $event->status }}</span></td>
            </tr>
        @empty
            <tr>
                <td colspan="5"><div class="empty">Belum ada audit event.</div></td>
            </tr>
        @endforelse
    </tbody>
</table>
<div class="soc-pagination">
    {{ $auditRows->links() }}
</div>
