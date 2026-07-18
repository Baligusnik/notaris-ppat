<?php

return [
    'version' => env('NOMS_VERSION', '1.0.0-rc.1'),
    'maintenance_enabled' => filter_var(env('MAINTENANCE_ENABLED', true), FILTER_VALIDATE_BOOL),
    'maintenance_password_hash' => env('MAINTENANCE_PASSWORD_HASH'),
    'maintenance_ip_whitelist' => array_values(array_filter(array_map('trim', explode(',', env('MAINTENANCE_IP_WHITELIST', ''))))),
    'backup_retention_days' => (int) env('BACKUP_RETENTION_DAYS', 30),
    'backup_encryption_enabled' => filter_var(env('BACKUP_ENCRYPTION_ENABLED', true), FILTER_VALIDATE_BOOL),
    'backup_private_disk' => env('BACKUP_PRIVATE_DISK', 'local'),
    'emergency_mode' => filter_var(env('NOMS_EMERGENCY_MODE', false), FILTER_VALIDATE_BOOL),
    'pdf_export_max_entries' => (int) env('NOMS_PDF_EXPORT_MAX_ENTRIES', 500),
    'xlsx_export_max_entries' => (int) env('NOMS_XLSX_EXPORT_MAX_ENTRIES', 1000),
];
