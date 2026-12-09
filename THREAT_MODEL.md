# Threat Model: Clair Budget

## 1. Executive Summary

Clair Budget is a Laravel 12 personal finance application that allows authenticated users to manage categories, transactions, monthly budgets, and saved reports. The default deployment is a local SQLite-backed application, but the same threat model applies if it is exposed through a web server.

The highest-priority risks are account takeover, authorization defects that could expose or modify another user's financial data, unsafe production configuration, and loss or disclosure of the SQLite database. Most routes are protected by Laravel authentication middleware, mutations use CSRF-protected Blade forms, and controller queries explicitly scope financial records to the current user. Rate limits, security response headers, private cache controls, and CI security checks have also been added; production hardening and deployment verification remain necessary.

## 2. Scope

### In scope

- Registration and login
- Session creation, renewal, logout, and "remember me"
- Categories, transactions, budgets, and reports
- SQLite persistence and report generation
- HTML views and PDF downloads
- Seeders and application configuration

### Out of scope

- The underlying operating system and host hardening
- The browser or end-user device
- Third-party hosting, DNS, TLS termination, and reverse-proxy configuration
- Source or build infrastructure
- External email providers

## 3. Assets and Security Objectives

| Asset | Confidentiality | Integrity | Availability |
|---|---|---|---|
| User name and email | Protect | Verify uniqueness and ownership | Keep registration/login available |
| Password and remember tokens | Never expose or log | Store hashed; invalidate on logout | Permit recovery without weakening controls |
| Transactions and balances | User-only | Reject invalid values and cross-user writes | Preserve records |
| Categories and budgets | User-only | Preserve ownership and planned amounts | Keep monthly editing available |
| Generated and saved reports | User-only | Prevent unauthorized replacement or tampering | Reproduce previews and downloads |
| SQLite database and backups | Highly sensitive | Prevent unauthorized writes or corruption | Ensure backups and recovery |
| Session and CSRF tokens | Highly sensitive | Regenerate after privilege changes | Revoke on logout |
| Application key and environment secrets | Highly sensitive | Restrict change access | Recoverable only through controlled administration |

## 4. Trust Boundaries

1. **Internet/Browser to Laravel**
   - Untrusted HTTP parameters, headers, cookies, and file data.
   - Every state-changing POST, PUT, and DELETE request crosses this boundary.

2. **Laravel to SQLite**
   - Application data crosses into a locally readable, writable database file.
   - Database files and backups must be treated as sensitive secrets.

3. **User session to application authorization**
   - Session state is trusted only after Laravel authentication and session validation.
   - Route-level `auth` middleware is distinct from object-level ownership checks.

4. **Application data to HTML/PDF output**
   - User-provided names, descriptions, sources, and report values are rendered or converted to PDF.
   - Blade escaping and PDF library input handling are security boundaries.

5. **Seeders and administrator processes to the database**
   - Seeders may write to existing user accounts and must not be exposed as web endpoints.

## 5. Data Flow Overview

```text
Browser
  |
  | HTTPS + session cookie + CSRF token
  v
Laravel routes and auth middleware
  |
  +--> AuthController --> users + password hash + session
  +--> CategoryController --> categories (scoped to user)
  +--> TransactionController --> transactions (scoped to user)
  +--> BudgetController --> budgets/budget_lines (scoped to user)
  +--> ReportController/ReportGenerator --> reports/report_lines
                                                     |
                                                     v
                                                  SQLite
                                                     |
                                                     v
                                              Blade/PDF output
```

## 6. Actors and Entry Points

### Actors

- **Anonymous visitor:** can register or log in.
- **Authenticated user:** can manage only their own records.
- **Local administrator/operator:** can access source, environment, database, logs, backups, and Artisan commands.
- **Attacker:** may use stolen credentials, a malicious browser script, crafted requests, or host-level access.

### Entry points

- `GET/POST /login`, `GET/POST /register`
- `POST /logout`
- Category create/delete routes
- Transaction create/delete routes
- Budget update route
- Report preview, generate, and download routes
- Query parameters for month, year, and transaction type
- Database and environment files accessible to the host

## 7. Existing Controls

| Control | Evidence |
|---|---|
| Authentication middleware | Protected application routes use `auth`; registration/login use `guest` |
| Password hashing | Laravel password casting in `App\Models\User` |
| Session regeneration | Registration, login, and logout regenerate or invalidate session state |
| CSRF protection | Laravel middleware and CSRF fields in mutation forms |
| Server-side validation | Numeric ranges, enum values, dates, lengths, and category ownership checks |
| Object ownership checks | Categories and transactions verify `user_id` before deletion |
| User-scoped queries | Dashboard, reports, budgets, categories, and transactions query through the current user or `user_id` |
| Category uniqueness | Category names are unique per user |
| Database constraints | Foreign keys and cascading deletions protect related records |
| Blade escaping | User-facing views use normal escaped Blade expressions; no raw expression usage was found |
| Sensitive cookie settings | `http_only=true`, `same_site=lax`, and secure cookies default on in production |
| Unique saved reports | Report uniqueness is enforced for each user/month/year |
| Request throttling | Login, registration, and report generation/download have named rate limits |
| Security response headers | Web responses set content-type, framing, referrer, and permissions policies |
| Private response caching | Web responses use private no-store cache directives |
| Automated security checks | CI runs CodeQL, Composer/npm dependency audits, PHPUnit, and frontend build |

## 8. Threat Analysis (STRIDE)

### Spoofing

| ID | Threat | Likelihood | Impact | Mitigation / Recommendation |
|---|---|---:|---:|---|
| S-01 | Credential stuffing or password guessing against login | Medium | High | Login is limited per email/IP and per IP. Monitor failed attempts and consider MFA or progressive delay for production. |
| S-02 | Session fixation or replay after login | Low | High | Laravel currently regenerates the session on login and registration. Keep this behavior; set secure production cookies and rotate tokens on privilege changes. |
| S-03 | Remember-me or session-cookie theft | Medium | High | Set `SESSION_SECURE_COOKIE=true` over HTTPS, use a short session lifetime, and ensure a unique `APP_KEY`. |

### Tampering

| ID | Threat | Likelihood | Impact | Mitigation / Recommendation |
|---|---|---:|---|---|
| T-01 | Cross-user modification of category or transaction records | Low-Medium | High | Existing route ownership checks are covered by negative tests for direct object IDs; add equivalent tests for every new resource route. |
| T-02 | Manipulated period or category parameters | Medium | Medium | Month/year bounds are enforced for budgets and reports. Preserve server-side validation and prevent category IDs belonging to another user. |
| T-03 | Tampering with budget fields or omitted planned values | Low-Medium | Medium | Continue iterating only over the current user's expense categories and validate all amounts before persistence. |
| T-04 | Database or backup alteration | Low | High | Restrict operating-system permissions; set database/backup ownership; use encrypted backups; do not expose database files through the web root. |
| T-05 | Production code/configuration alteration | Low | High | Protect deployment credentials, set read-only application files where feasible, and keep `.env` outside version control. |

### Repudiation

| ID | Threat | Likelihood | Impact | Mitigation / Recommendation |
|---|---|---:|---|---|
| R-01 | No audit trail for financial changes or report generation | High | Medium | Add append-only audit events for login, logout, create/update/delete, report generation, and PDF download. Record user ID, time, action, object ID, and source IP. |
| R-02 | Logs contain secrets or excessive personal data | Medium | Medium | Define log redaction; never log passwords, session cookies, CSRF tokens, or full payment data. |

### Information Disclosure

| ID | Threat | Likelihood | Impact | Mitigation / Recommendation |
|---|---|---:|---|---|
| I-01 | Cross-user data exposure through an IDOR | Low-Medium | High | Apply centralized ownership scoping or policies to every model; replace ad hoc checks with `authorize` or route model binding constraints where feasible. |
| I-02 | Production debug output or stack traces reveal secrets | Medium | High | Set `APP_ENV=production`, `APP_DEBUG=false`, and configure a generic error page. |
| I-03 | SQLite database or backups expose all accounts | Low-Medium | Critical | Restrict file permissions and backup access, exclude database/`.env` from public web roots, and encrypt backups. |
| I-04 | Personal finance data exposed in logs or browser caches | Medium | High | Web responses now use private/no-store headers; redact logs and define retention for temporary/generated files. |
| I-05 | User text causes HTML/PDF injection or script execution | Low-Medium | Medium | Keep escaped Blade expressions and test special characters. Do not add `!!`/raw output. If PDF HTML is expanded, use strict sanitization and safe fonts/templates. |

### Denial of Service

| ID | Threat | Likelihood | Impact | Mitigation / Recommendation |
|---|---|---:|---|---|
| D-01 | Login or report endpoints are abused | Medium | Medium | Named rate limits now cover login, registration, report generation, and PDF download; tune thresholds using production monitoring. |
| D-02 | Large numeric or text input consumes resources | Low-Medium | Medium | Existing amount and text limits help. Continue validating payload size and category/report count. |
| D-03 | Large or frequent PDF generation causes CPU exhaustion | Medium | Medium | PDF downloads are rate-limited; use bounded asynchronous exports if usage grows. |
| D-04 | SQLite lock, disk exhaustion, or database corruption | Medium | High | Monitor disk and lock errors, run backups, retain SQLite integrity checks, and migrate to a managed database for concurrent production use. |

### Elevation of Privilege

| ID | Threat | Likelihood | Impact | Mitigation / Recommendation |
|---|---|---:|---|---|
| E-01 | Mass-assignment or unauthorized field change | Low | High | Keep controller `$fillable` allowlists limited to intended fields. Do not add `user_id`, role, or report totals to request-writable models. |
| E-02 | CSRF allows an attacker's page to submit state changes | Medium | High | Preserve Laravel CSRF middleware and `@csrf` fields. Never disable CSRF in production and enforce meaningful `SameSite`/secure cookie settings. |
| E-03 | Operator compromises source, database, or deployment secrets | Low | Critical | Use least-privileged accounts, separate deployment/database credentials, MFA for administration, and no shared production secrets. |
| E-04 | Seeders grant or modify unintended data | Low | High | Run seeders only in controlled deployment or maintenance contexts and verify that they cannot alter existing user categories or transactions. |

## 9. Trust-Boundary Test Requirements

At minimum, automated tests should cover:

1. An unauthenticated request cannot access every protected route.
2. User A cannot view, update, or delete User B's category or transaction.
3. A transaction category must belong to the current user and match the selected type.
4. Budget periods remain within 1-12 and years remain within 2000-2100.
5. Report preview/generation/download is limited to the current user's transactions and budget.
6. Invalid CSRF tokens reject state-changing requests.
7. Login failure does not establish a session or expose an account-specific error.
8. Logout invalidates the old session and remember-cookie state.
9. Special characters in names/descriptions are rendered safely and do not execute scripts.
10. Large, negative, malformed, and zero values are rejected.
11. Database constraints prevent invalid foreign keys and duplicate user/month/year records.

## 10. Security Acceptance Criteria

- No protected route returns another user's financial data.
- No protected mutation can alter another user's financial data.
- Production runs with `APP_DEBUG=false`, a stable `APP_KEY`, HTTPS, and secure session cookies.
- Passwords are stored only as Laravel hashes; session and remember tokens are never exposed in logs or responses.
- Rate limits are enabled on authentication and expensive operations.
- Financial mutations and report exports have audit coverage or an approved exception.
- Database and `.env` files are outside the web root and have restrictive host permissions.
- Backups are tested, encrypted, and protected with least-privilege access.

## 11. Residual Risks and Assumptions

- Default `APP_DEBUG=true` and the local HTTP URL in `.env.example` are suitable for development only.
- No password-reset flow or email-verification workflow is visible in the current application; if one is added, it requires expiry, single use, and rate limiting.
- No explicit role system exists; all authenticated users are intended to have only their own data.
- SQLite is appropriate for local or low-concurrency use. Production concurrency, backups, and disaster recovery require an operational plan.
- Laravel, DomPDF, Composer dependencies, and Node dependencies must be patched and audited regularly.
- Browser security depends on HTTPS and host-level reverse-proxy/cookie configuration, neither of which is defined in this repository.

## 12. Recommendations by Priority

### Immediate

- Set production environment values and rotate the application key when this threat model is deployed.
- Extend authorization tests whenever new routes or data relationships are introduced.
- Confirm database, environment, logs, and backups are outside web-accessible paths.
- Review logs and add secret/personal-data redaction.
- Do not run `APP_DEBUG=true` outside local development.
- Run the new CI workflow and resolve or explicitly accept dependency and CodeQL findings.

### Near term

- Add audit logging for authentication and financial mutations.
- Consider progressive login delays and optional MFA for production accounts.
- Add password-reset and email-verification controls if production registration is retained.
- Add PDF and report abuse controls.
- Add CSP and HSTS where compatible; HSTS must be configured at the HTTPS server/proxy.
- Review dependency scan and security regression results on every CI run.

### Ongoing

- Patch framework and dependency vulnerabilities.
- Review database permissions and backups.
- Monitor failed authentication, exports, database lock errors, and unusual usage.
- Repeat this threat model after authentication, API, file upload, sharing, or multi-user administration features are added.

## 13. SSDLC Implementation Status

| Phase | Implemented in this repository | Still requires an environment or human activity |
|---|---|---|
| Define and plan | Threat model, assets, trust boundaries, STRIDE risks | Periodic review and risk acceptance |
| Design, code, build | Validation, ownership checks, rate limits, response headers, no-store responses | Human design review and operational secret management |
| Test and verify | Feature tests, CodeQL, Composer/npm audits, build in CI | DAST against staging, IAST adoption, independent pentest |
| Release and maintain | Production-secure cookie default and documented checklist | HTTPS/HSTS, artifact signing, monitoring, protected backups and recovery drills |
