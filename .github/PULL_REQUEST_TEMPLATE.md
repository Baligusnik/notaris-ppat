## Summary

- 

## Checklist

- [ ] Tests pass locally.
- [ ] Migration impact reviewed; no `migrate:fresh` or `db:wipe` used.
- [ ] Authorization/ownership checked for changed flows.
- [ ] Audit trail considered for important actions.
- [ ] No `.env`, credentials, backup, private document, log, local database, `vendor`, or `node_modules` included.
- [ ] Screenshots/files contain no sensitive data.
- [ ] Documentation updated.
- [ ] Backup/rollback impact considered.
- [ ] Known issues or limitations documented.

## Verification

```bash
php artisan test
composer audit
npm audit
npm run build
```
