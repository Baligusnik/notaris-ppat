# Changelog

## [1.0.0-rc.1] - 2026-07-18

### Added

- Public tracking, dashboards client/staff-admin/notary, pengajuan dinamis, progress, dokumen private, appointment, repertorium, export PDF/XLSX, laporan operasional, audit trail, notifications, maintenance center, backup, restore dry-run, and session management.
- Release tooling: production readiness check, health check, pre-push check, renderer stress command, UAT calculator, staging demo seeder, CI workflow, staging deployment runbook, and rollback plan.

### Security

- Private document access via authorized controllers.
- RBAC for client, staff, admin, and notary flows.
- Public/internal progress note separation.
- Rate limits for sensitive public/export flows.
- Security headers and safe error pages.
- Audit trail for important system actions.

### Known Limitations

- UAT with real respondents is not completed.
- HTTPS staging server is not deployed yet.
- PPAT template is not approved final.
- Social login, payment, chat, and Flutter API are outside this RC scope.
- Legacy `file_applications.service_code = NULL` remains 25.
- Legacy repertorium entries without period remain 4.

## License / Usage

All rights reserved - academic/internal use pending final owner approval.
