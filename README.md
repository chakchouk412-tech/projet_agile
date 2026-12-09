# Clair Budget

A French-language Laravel 12 app for personal income, expenses, monthly budgets, and reports. The data model follows the supplied class diagram: users own categories, transactions, budgets, and reports; budgets contain category lines; reports contain actual-versus-planned lines.

## Requirements

- PHP 8.2 or newer with PDO SQLite enabled
- Composer 2
- Node.js 20.19 or newer with npm

## Run locally

```powershell
Copy-Item .env.example .env
composer install
php artisan key:generate
php artisan migrate
php artisan db:seed
npm install
npm run build
php artisan serve
```

Open http://127.0.0.1:8000 and create an account. Each account gets a starter set of spending categories. Add transactions, set monthly category limits and a savings target, then open Reports to review the month summary. Use **Enregistrer** to add the summary to report history; viewing or downloading a report does not change saved data. SQLite is the default database; its file is created when migrations run.

`php artisan db:seed` adds common income and expense categories plus sample monthly operations to existing user accounts. The seeders are safe to rerun and do not replace user-created categories or existing transactions.

## Security

The application applies the security controls documented in [SECURITY_SSDLC.md](SECURITY_SSDLC.md), including request rate limits, private-response cache controls, and security headers. Production deployments must use HTTPS, `APP_ENV=production`, `APP_DEBUG=false`, a protected `APP_KEY`, and restricted access to SQLite and backup files.

Before delivery, run:

```powershell
vendor/bin/phpunit
composer check-platform-reqs
composer audit
npm audit --audit-level=low
npm run build
```

The GitHub Actions workflow also runs CodeQL, dependency audits, PHPUnit, and the frontend build on pushes, pull requests, and a weekly schedule. DAST and penetration testing must be performed against an authorized staging environment; they are not represented as completed by the automated workflow.