# Security

Security outranks every other rule in this repository. Every piece of code is checked against this document before it is delivered, and the result is noted in `MEMORY.md`.

---

## 1. Principles

- Deny by default, escape by default, validate by default.
- Least privilege for users, services, containers, and database accounts.
- Defense in depth: no single control is trusted alone.
- Fail closed: errors never grant access or reveal internals.
- Secrets live only in environment variables, Docker secrets, or a `.env` file outside the web root (`chmod 600`).
- Never trust input, extension output, or data from external services.

---

## 2. Vulnerability Checklist

For each class the agent verifies that the listed control exists and is tested.

| Class | Required control |
|---|---|
| SQL Injection | ORM and query builder with bound parameters, no raw SQL |
| Mass Assignment | `#[Fillable]` allow list, Request DTOs reject unknown fields |
| XSS, Improper Output Sanitization | Twig autoescape, `Sanitizer`, CSP, context-aware escaping |
| Broken Access Control, Improper Access Control | Default-deny RBAC on every endpoint |
| Broken Function Level Authorization | Permission check per action, not per page |
| BOLA, IDOR | Ownership check on every record access, non-guessable identifiers for public references |
| Privilege Escalation | Role assignment needs its own permission; users cannot raise their own role |
| Missing Authentication for Critical Function | Authentication middleware on all non-public routes, re-authentication for sensitive actions |
| Cryptographic Failures, Sensitive Data Exposure | Modern algorithms, encrypted sensitive columns, no secrets in responses or logs |
| Weak Password Hashing | Argon2id, `password_needs_rehash` on login |
| Identification and Authentication Failures | Throttled login, uniform error messages, MFA-ready design |
| Session Fixation | New session ID on login and privilege change |
| Insufficient Session Expiration | Idle and absolute timeouts, logout invalidates server-side |
| CSRF | Per-session token on state-changing requests, `SameSite` cookies |
| Missing Rate Limiting | `CacheStoreInterface` (`RedisCache` or `FileCache`) limiter on login, registration, reset, search, API |
| SSRF, DNS Rebinding | Outbound allow list, block private ranges, validate the resolved IP at connect time |
| RCE, OS Command Injection | No shell functions; if unavoidable, fixed binary plus allow-listed arguments |
| Directory and Path Traversal | `FileLoader` with `realpath` and allowed roots, user input never forms a path |
| Unrestricted File Upload | MIME and extension allow list, size limit, random names, outside web root, no execution |
| XXE | External entity loading disabled for every XML parser |
| Insecure Deserialization | No `unserialize` on untrusted data; JSON plus DTO validation |
| Software and Data Integrity Failures | Lock files, signed extension packages, verified updates |
| Vulnerable and Outdated Components | `composer audit`, pinned images, regular updates |
| Hardcoded Credentials | Environment, Docker secrets, or `.env` outside web root only; secret scanning in CI |
| Security Misconfiguration | Hardened `php.ini`/`.user.ini`, nginx/Apache, MariaDB, Redis; no default accounts |
| Information Disclosure | `display_errors` off, generic errors, `expose_php` off, no version banners |
| Security Logging and Monitoring Failures | PSR-3 security events with context, alerts on repeated failures |
| Clickjacking | `frame-ancestors` and `X-Frame-Options` |
| Open Redirect | Redirect targets restricted to internal routes or an allow list |
| Cache Poisoning | Cache keys include host and locale; ignore untrusted headers |
| HTTP Request Smuggling | Single proxy layer, strict parsing, reject ambiguous length headers |
| Improper Certificate Validation, Insecure Transit | TLS verification always on, HSTS, no plain HTTP outside local dev |
| Race Condition | Transactions, row locks, atomic Redis or `flock` cache operations, unique constraints |
| Business Logic Vulnerability, Insecure Design | Enum-based state machines, limit checks, negative and overflow values rejected |
| Improper Input Validation | Allow-list validation in Request DTOs |
| Integer Overflow | Range checks, bounded pagination, safe arithmetic helpers |
| Buffer Overflow, Use-After-Free, Null Pointer Dereference | Memory-safe PHP only; no unsafe FFI; nullable types with explicit handling |
| Memory Leak | Stream large data, bound caches and queues, watch long-running workers |
| Subdomain Takeover | No dangling DNS; host allow list; deployment checklist for DNS records |

---

## 3. PHP Hardening

PHP runs under **PHP-FPM** in Docker/VPS (or managed hosting SAPI such as LiteSpeed/LSAPI on shared hosting, never legacy CGI), on the latest patched stable release (PHP 8.4/8.5/8.6+). This closes the PHP-CGI argument injection family (for example CVE-2024-4577) and removes common web shell footholds.

```ini
expose_php = Off
display_errors = Off
log_errors = On
error_reporting = E_ALL
allow_url_fopen = Off
allow_url_include = Off
disable_functions = exec,passthru,shell_exec,system,proc_open,popen,pcntl_exec,dl,show_source
open_basedir = /var/www/html:/tmp
session.use_strict_mode = 1
session.use_only_cookies = 1
session.cookie_httponly = 1
session.cookie_secure = 1
session.cookie_samesite = Lax
session.sid_length = 48
zend.assertions = -1
cgi.fix_pathinfo = 0
max_execution_time = 30
memory_limit = 128M
upload_max_filesize = 8M
post_max_size = 10M
```

Additional rules:

- Only `public/index.php` is executable through the web server.
- Upload and storage directories never execute code.
- No writable code directories in production images.
- OPcache enabled, with file timestamp validation off in production.

---

## 4. HTTP Headers

| Header | Value policy |
|---|---|
| `Content-Security-Policy` | Strict, nonce-based scripts, `frame-ancestors 'none'` unless allowed |
| `Strict-Transport-Security` | Long max age, include subdomains |
| `X-Content-Type-Options` | `nosniff` |
| `Referrer-Policy` | `strict-origin-when-cross-origin` |
| `Permissions-Policy` | Disable unused features |
| `Cross-Origin-Opener-Policy` | `same-origin` |
| `Cache-Control` | `no-store` for authenticated pages |

Headers are produced by `SecurityHeadersMiddleware`, configured through enums, not typed by hand in templates.

---

## 5. Authentication and Sessions

- Passwords: Argon2id with tuned cost, minimum length enforced, breached-password check as an optional hook.
- Login errors never reveal whether the account exists.
- Account status uses `UserStatus` enums; banned and pending users cannot authenticate.
- Sessions: `CacheStoreInterface` (`RedisCache` or `FileCache`), strict mode, HttpOnly, Secure, SameSite, rotated on login and privilege change, absolute and idle expiry.
- Password reset tokens: random, single use, short lived, stored hashed.
- Sensitive actions require recent authentication.

---

## 6. Authorization

- Every route declares the permission it requires through route metadata.
- The `Authorizer` service answers `can(PermissionKey::...)` and ownership checks.
- Controllers never decide access; Middleware and Services do.
- Admin features are separate permissions, not role-name checks.

---

## 7. File Uploads

1. Validate size before reading the body.
2. Check extension against an allow list and MIME type by content sniffing.
3. Re-encode images where practical to strip payloads.
4. Generate a random file name; never trust the client name.
5. Store outside the web root; serve through a controller or signed URLs.
6. Disable script execution in the storage location.
7. Scan or quarantine when an antivirus hook is attached.

---

## 8. Outbound Requests

- A single `HttpClient` wrapper performs all outbound calls.
- Allow-listed hosts and schemes, redirects limited, timeouts set.
- Resolve the host, reject loopback, link-local, private, and metadata ranges, and connect to the resolved address.
- TLS verification is never disabled.

---

## 9. Logging and Monitoring

- Log authentication events, permission denials, rate limit hits, CSRF failures, extension lifecycle actions, and configuration changes.
- Never log passwords, tokens, session IDs, full card or personal data.
- Log entries carry a request ID and channel from `LogChannel`.
- Logs are append-only in storage and rotated.

---

## 10. Dependencies and Supply Chain

- `composer audit` runs in CI and before every release.
- Lock files are committed; updates are reviewed.
- Container images are pinned to exact versions and scanned.
- Extension packages must pass manifest validation and integrity verification before `install`.

---

## 11. Review Procedure for Every Change

1. List every input the change accepts.
2. Confirm validation through a Request DTO.
3. Confirm authorization and ownership checks.
4. Confirm output encoding and DTO field minimization.
5. Confirm no raw SQL, no hardcoded secrets, no unsafe functions.
6. Confirm failure behavior is safe and logged.
7. Confirm a security test exists for each new risk.
8. Record the outcome in `MEMORY.md`.

---

## 12. Reporting Vulnerabilities

Report privately to the project maintainers through the channel the project owner designates before the first public release. Do not open public issues for vulnerabilities. Fixes are released first, details published after.
