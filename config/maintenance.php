<?php

return [
    'enabled' => config('noms.maintenance_enabled', true),
    'password_hash' => config('noms.maintenance_password_hash'),
    'session_key' => 'maintenance_verified_at',
    'session_timeout_minutes' => (int) env('MAINTENANCE_SESSION_TIMEOUT', 15),
    'allowed_roles' => array_filter(array_map('trim', explode(',', env('MAINTENANCE_ALLOWED_ROLES', 'notary')))),
    'super_admin_roles' => array_filter(array_map('trim', explode(',', env('MAINTENANCE_SUPER_ADMIN_ROLES', 'notary,super_admin')))),
    'required_permission' => env('MAINTENANCE_REQUIRED_PERMISSION', 'maintenance.access'),
    'ip_whitelist' => config('noms.maintenance_ip_whitelist', []),
    'backup_disk' => env('MAINTENANCE_BACKUP_DISK', config('noms.backup_private_disk', 'local')),
    'backup_path' => env('MAINTENANCE_BACKUP_PATH', 'private/backups'),
    'upload_paths' => array_filter(array_map('trim', explode(',', env('MAINTENANCE_UPLOAD_PATHS', 'public,private')))),
    'emergency_flag' => env('MAINTENANCE_EMERGENCY_FLAG', 'framework/maintenance-emergency.flag'),
];
