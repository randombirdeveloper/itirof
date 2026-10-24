# Testing

Tests prevent defects and document behavior. Every new system, class, and behavior ships with tests, and the same behavior is never tested twice.

---

## 1. Tools

| Purpose | Tool |
|---|---|
| Test runner | PHPUnit or Pest |
| Static analysis | PHPStan, maximum level |
| Code style | PHP-CS-Fixer, PER Coding Style 2.0 |
| Dependency audit | `composer audit` |
| Architecture tests | Pest arch or PHPat |
| Front-end tests | Vitest or Jest for `assets/src/js` |

Composer scripts: `test`, `analyse`, `style`, `audit`. All must pass before a commit.

---

## 2. Test Pyramid

| Level | Directory | Scope | Share |
|---|---|---|---|
| Unit | `tests/Unit` | One class, no I/O, collaborators mocked | Most |
| Integration | `tests/Integration` | ORM, repositories, Redis, migrations against real services | Medium |
| Feature | `tests/Feature` | Full HTTP flow through middleware to response | Few |
| Architecture | `tests/Architecture` | Structural rules over the codebase | Always |

Test directories mirror `app/`, for example `app/Services/UserService.php` is tested in `tests/Unit/Services/UserServiceTest.php`.

---

## 3. De-duplication Process

Before writing a test:

1. Open the **Test Inventory** in `MEMORY.md`.
2. Search for the behavior, not the class name.
3. If a test covers it, extend that test only when the behavior changed.
4. If not, write one test for the new behavior and add an inventory row.

Rules:

- One behavior has exactly one owner test.
- Higher-level tests do not repeat assertions already made by unit tests; they assert wiring and outcomes.
- Data providers cover variations instead of copy-pasted tests.
- Remove or merge tests that become redundant during refactoring.

---

## 4. Structure of a Test

```php
<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

final class UserRegistrationServiceTest extends TestCase
{
    public function test_rejects_duplicate_email(): void
    {
        $repository = $this->createStub(UserRepositoryInterface::class);
        $repository->method('existsByEmail')->willReturn(true);

        $service = new UserRegistrationService($repository, $this->hooks());

        $this->expectException(ValidationException::class);

        $service->register(new RegisterUserRequest('a@example.test', 'long-enough-password', Locale::EN));
    }
}
```

Rules for test code: no comments, no raw SQL, no literal user-facing text (use `LangKey`), `strict_types` on, one behavior per test, arrange-act-assert order.

---

## 5. Architecture Tests

These run on every build and fail on violations:

- Every PHP file declares `strict_types=1`.
- No comments or docblocks in `app/`, `tests/`, `config/`, `database/`, `docker/`.
- No raw SQL strings or direct PDO use outside the connection layer.
- Controllers depend on Services only, Services on Repositories and Contracts, Repositories on Entities.
- Entities do not call Services or Controllers.
- No `require` or `include` with literal paths.
- No usage of forbidden functions (`eval`, `exec`, `shell_exec`, `system`, `passthru`, `proc_open`, `popen`, `unserialize`, `extract`).
- Every enum is backed.
- Every class and file stays under 300 lines.
- Twig templates contain no PHP tags and no literal user-facing text.
- JavaScript contains no literal user-facing text.
- Every middleware has `#[MiddlewareMeta]`.

---

## 6. Security Tests

Mandatory when the matching feature exists:

| Risk | Test |
|---|---|
| Access control | Unauthenticated and unauthorized requests are denied for every protected route |
| IDOR and BOLA | A user cannot read or modify another user's record |
| Privilege escalation | A user cannot grant themselves higher roles or permissions |
| CSRF | State-changing request without a valid token is rejected |
| XSS | Hostile input is escaped in every output context |
| Mass assignment | Unknown and guarded fields are ignored or rejected |
| Rate limiting | Excess requests receive throttling responses |
| Session | ID changes on login; expired sessions are rejected |
| Upload | Disallowed type, oversize, double extension, and traversal names are rejected |
| SSRF | Private and loopback targets are blocked |
| Open redirect | External redirect targets are refused |

---

## 7. Localization Tests

- Every `LangKey` exists in every supported locale.
- No unused translation keys remain.
- Localized route slugs are unique per locale.
- Locked routes keep their locale.
- Date and number formatters output the expected format per locale.

---

## 8. Database Tests

- Run against a dedicated MariaDB test database in Docker.
- Each test runs in a transaction rolled back afterwards, or the schema is rebuilt from migrations.
- Migrations are tested forward and back.
- Eager loading tests assert query counts so N+1 regressions fail.
- Factories create entities; fixtures never use raw SQL.

---

## 9. Extension and Theme Tests

- Lifecycle: install, attach, detach, uninstall leave the system in a clean state.
- Hook points render extension output only while attached.
- Invalid manifests and broken signatures are rejected.
- An extension failure does not break the host page.

---

## 10. Workflow

1. Write a failing test for the new behavior or bug.
2. Implement the smallest change that passes it.
3. Refactor with tests green.
4. Run `composer test`, `composer analyse`, `composer style`.
5. Update the Test Inventory in `MEMORY.md`.
6. Commit.

Coverage guidance: new code should be covered at roughly 85% lines or higher, with security-sensitive code fully covered. Coverage never replaces meaningful assertions.

---

## 11. Continuous Integration

The pipeline runs, in order: style, static analysis, architecture tests, unit, integration, feature, front-end tests, `composer audit`, and image scan. A failure in any step blocks the merge.
