# Conventions

Naming, patterns, and examples. Code samples contain no comments by design.

---

## 1. Naming

| Item | Convention | Example |
|---|---|---|
| Class | PascalCase, noun | `UserRegistrationService` |
| Interface | PascalCase + `Interface` suffix | `UserRepositoryInterface` |
| Enum | PascalCase, singular | `UserStatus` |
| Enum case | UPPER_SNAKE_CASE | `UserStatus::PENDING` |
| Method | camelCase, verb | `registerUser()` |
| Property | camelCase | `$emailAddress` |
| Table | plural snake_case | `user_roles` |
| Column | snake_case | `created_at` |
| Route name | enum case | `RouteName::USER_PROFILE` |
| i18n key | `group.sub.key` | `auth.login.failed` |
| Hook name | enum case, `AREA_POINT` | `HookName::HEADER_AFTER` |
| Cache key | enum case plus builder | `CacheKey::PERMISSIONS` |
| Test class | subject + `Test` | `UserRegistrationServiceTest` |
| Test method | behavior sentence | `rejects_duplicate_email` |

Table and column names are never typed as strings in code; they come from `TableName` and `*Column` enums.

---

## 2. Class Roles and Suffixes

| Role | Suffix | Location |
|---|---|---|
| Controller | `Controller` | `app/Controllers` |
| Service | `Service` | `app/Services` |
| Repository | `Repository` | `app/Repositories` |
| Request DTO | `Request` | `app/DTO/Request` |
| Response DTO | `Response` | `app/DTO/Response` |
| Mapper | `Mapper` | `app/Mappers` |
| Middleware | `Middleware` | `app/Middleware` |
| Contract | `Interface` | `app/Contracts` |
| Exception | `Exception` | next to its layer |
| Provider | `Provider` | `app/Kernel` or extension |

---

## 3. Enums

```php
<?php

declare(strict_types=1);

namespace App\Enums;

enum UserStatus: string
{
    case PENDING = 'pending';
    case ACTIVE = 'active';
    case BANNED = 'banned';
    case UPDATED = 'updated';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => LangKey::USER_STATUS_PENDING->value,
            self::ACTIVE => LangKey::USER_STATUS_ACTIVE->value,
            self::BANNED => LangKey::USER_STATUS_BANNED->value,
            self::UPDATED => LangKey::USER_STATUS_UPDATED->value,
        };
    }
}
```

Bad: comparing against `'pending'`, using `status = 1`, or defining labels as literal text.

---

## 4. Controller

```php
<?php

declare(strict_types=1);

namespace App\Controllers;

final class UserController
{
    public function __construct(
        private readonly UserService $users,
        private readonly UserMapper $mapper,
        private readonly ViewRenderer $view,
    ) {}

    public function show(ShowUserRequest $request): ResponseInterface
    {
        $user = $this->users->getForViewer($request->id, $request->viewerId);

        return $this->view->render(ViewName::USER_SHOW, [
            ViewKey::USER => $this->mapper->toResponse($user),
        ]);
    }
}
```

The controller contains no business rules and no queries.

---

## 5. Service

```php
<?php

declare(strict_types=1);

namespace App\Services;

final class UserService
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly Authorizer $authorizer,
        private readonly HookDispatcher $hooks,
    ) {}

    public function getForViewer(int $id, int $viewerId): User
    {
        $user = $this->users->findWithRoles($id) ?? throw new NotFoundException(LangKey::USER_NOT_FOUND);

        $this->authorizer->assertCanView($viewerId, $user);

        return $this->hooks->filter(HookName::USER_LOADED, $user);
    }
}
```

Services throw typed exceptions that carry `LangKey` values, never literal messages.

---

## 6. Repository

```php
<?php

declare(strict_types=1);

namespace App\Repositories;

final class UserRepository implements UserRepositoryInterface
{
    public function findWithRoles(int $id): ?User
    {
        return User::query()->with([UserRelation::ROLES])->find($id);
    }

    public function findAllPending(): EntityCollection
    {
        return User::query()
            ->where(UserColumn::STATUS, UserStatus::PENDING)
            ->with([UserRelation::ROLES])
            ->findAll();
    }
}
```

---

## 7. DTO

```php
<?php

declare(strict_types=1);

namespace App\DTO\Request;

final readonly class RegisterUserRequest
{
    public function __construct(
        #[Rule(RuleName::EMAIL), Rule(RuleName::MAX_LENGTH, 190)]
        public string $email,
        #[Rule(RuleName::MIN_LENGTH, 12)]
        public string $password,
        #[Rule(RuleName::IN_LOCALES)]
        public Locale $locale,
    ) {}
}
```

Validation failures produce `ValidationException` with i18n keys per field.

---

## 8. Twig

Good:

```twig
{% extends layout %}

{% block content %}
    <h1>{{ t(keys.title) }}</h1>
    <p>{{ user.displayName }}</p>
    {{ hook(hooks.profileAfter) }}
{% endblock %}
```

Bad: PHP tags, inline computations of business values, literal text such as a hardcoded heading, `|raw` on unsanitized data.

---

## 9. JavaScript

Markup passes values; JavaScript only reads them.

```html
<button
    data-module="confirm-delete"
    data-confirm-text="{{ t(keys.confirmDelete) }}"
    data-endpoint="{{ route(routes.userDelete, { id: user.id }) }}">
    {{ t(keys.delete) }}
</button>
```

```js
export default class ConfirmDelete {
    constructor(element) {
        this.element = element;
        this.text = element.dataset.confirmText;
        this.endpoint = element.dataset.endpoint;
    }

    bind() {
        this.element.addEventListener('click', () => this.handle());
    }

    handle() {
        if (window.confirm(this.text)) {
            this.send();
        }
    }
}
```

Selectors used by the loader come from `data-module`, not from typed class names in scattered code.

---

## 10. Commits

```
feat(router): add locale-aware route registry
fix(auth): regenerate session id after login
test(orm): cover eager loading of user roles
refactor(support): split Uploader into validator and storage
security(upload): block executable extensions
docs(memory): record enum inventory
chore(docker): pin php-fpm image tag
```

One logical operation per commit. Memory updates are part of that commit.

---

## 11. Splitting Large Files

When a file approaches 300 lines:

1. Extract a cohesive responsibility into a new class (composition over inheritance).
2. Move data or lookup tables to enums or config objects.
3. Move validation to DTO rules.
4. Split a Twig page into partials.
5. Split JS into modules with one default export each.
6. Split tests by behavior group.

---

## 12. Patterns to Prefer and Avoid

| Prefer | Avoid |
|---|---|
| Constructor injection | Static service access, globals |
| Enums | String and integer constants for meaning |
| Typed collections | Plain arrays whose shape needs a docblock |
| Early returns | Deeply nested conditions |
| Small final classes | Large base classes with many hooks |
| Named arguments for clarity | Long positional argument lists |
| Value objects | Primitive obsession |
| Events and hooks | Editing core code from extensions |
