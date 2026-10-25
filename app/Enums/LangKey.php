<?php

declare(strict_types=1);

namespace App\Enums;

enum LangKey: string
{
    case ERROR_INTERNAL = 'errors.internal';
    case ERROR_NOT_FOUND = 'errors.not_found';
    case ERROR_METHOD_NOT_ALLOWED = 'errors.method_not_allowed';
    case ERROR_UNAUTHORIZED = 'errors.unauthorized';
    case ERROR_FORBIDDEN = 'errors.forbidden';
    case ERROR_VALIDATION = 'errors.validation';
    case ERROR_TOO_MANY_REQUESTS = 'errors.too_many_requests';
    case ERROR_CSRF_INVALID = 'errors.csrf_invalid';
    case ERROR_CONTAINER_NOT_FOUND = 'errors.container.not_found';
    case ERROR_CONTAINER_CIRCULAR = 'errors.container.circular';
    case ERROR_CONTAINER_UNRESOLVABLE = 'errors.container.unresolvable';
    case ERROR_FILE_OUTSIDE_ROOT = 'errors.file.outside_root';
    case ERROR_FILE_NOT_FOUND = 'errors.file.not_found';
    case ERROR_CONFIG_INVALID = 'errors.config.invalid';
    case ERROR_DATABASE_QUERY = 'errors.database.query';
    case ERROR_OPTIMISTIC_LOCK = 'errors.database.optimistic_lock';
    case ERROR_MASS_ASSIGNMENT = 'errors.entity.mass_assignment';
    case ERROR_EXTENSION_INVALID = 'errors.extension.invalid';
    case ERROR_EXTENSION_DEPENDENCY = 'errors.extension.dependency';
    case ERROR_EXTENSION_DEPENDENT_ATTACHED = 'errors.extension.dependent_attached';
    case ERROR_EXTENSION_INTEGRITY = 'errors.extension.integrity';
    case ERROR_COMPONENT_INVALID = 'errors.component.invalid';
    case ERROR_COMPONENT_NOT_FOUND = 'errors.component.not_found';
    case ERROR_UPLOAD_INVALID = 'errors.upload.invalid';
    case ERROR_UPLOAD_TOO_LARGE = 'errors.upload.too_large';
    case ERROR_SSRF_BLOCKED = 'errors.security.ssrf_blocked';
    case ERROR_OPEN_REDIRECT = 'errors.security.open_redirect';
    case LOG_EXTENSION_BOOT_FAILED = 'errors.extension.boot_failed';
    case LOG_COMPONENT_COLLISION = 'errors.component.collision';
    case LOG_TRANSLATION_MISSING = 'errors.translation.missing';
    case LOG_HOOK_ACTION_FAILED = 'errors.hook.action_failed';
    case LOG_HOOK_FILTER_FAILED = 'errors.hook.filter_failed';
    case ERROR_CACHE_INVALID_KEY = 'errors.cache.invalid_key';

    case HTTP_OK = 'enums.http_status.ok';
    case HTTP_CREATED = 'enums.http_status.created';
    case HTTP_NO_CONTENT = 'enums.http_status.no_content';
    case HTTP_FOUND = 'enums.http_status.found';
    case HTTP_BAD_REQUEST = 'enums.http_status.bad_request';
    case HTTP_UNAUTHORIZED = 'enums.http_status.unauthorized';
    case HTTP_FORBIDDEN = 'enums.http_status.forbidden';
    case HTTP_NOT_FOUND = 'enums.http_status.not_found';
    case HTTP_METHOD_NOT_ALLOWED = 'enums.http_status.method_not_allowed';
    case HTTP_CONFLICT = 'enums.http_status.conflict';
    case HTTP_UNPROCESSABLE_ENTITY = 'enums.http_status.unprocessable_entity';
    case HTTP_TOO_MANY_REQUESTS = 'enums.http_status.too_many_requests';
    case HTTP_INTERNAL_SERVER_ERROR = 'enums.http_status.internal_server_error';
    case HTTP_SERVICE_UNAVAILABLE = 'enums.http_status.service_unavailable';

    case LOG_CHANNEL_APP = 'enums.log_channel.app';
    case LOG_CHANNEL_SECURITY = 'enums.log_channel.security';
    case LOG_CHANNEL_AUDIT = 'enums.log_channel.audit';
    case LOG_CHANNEL_HTTP = 'enums.log_channel.http';
    case LOG_CHANNEL_DATABASE = 'enums.log_channel.database';
    case LOG_CHANNEL_EXTENSION = 'enums.log_channel.extension';
    case LOG_CHANNEL_ERROR = 'enums.log_channel.error';

    case ENV_LOCAL = 'enums.environment.local';
    case ENV_TESTING = 'enums.environment.testing';
    case ENV_PRODUCTION = 'enums.environment.production';

    case LOCALE_EN = 'enums.locale.en';
    case LOCALE_TR = 'enums.locale.tr';

    case CACHE_DRIVER_REDIS = 'enums.cache_driver.redis';
    case CACHE_DRIVER_FILE = 'enums.cache_driver.file';

    case CONFIG_KEY_LABEL = 'enums.config_key.label';

    case USER_STATUS_PENDING = 'enums.user_status.pending';
    case USER_STATUS_ACTIVE = 'enums.user_status.active';
    case USER_STATUS_BANNED = 'enums.user_status.banned';
    case USER_STATUS_UPDATED = 'enums.user_status.updated';
    case USER_NOT_FOUND = 'errors.user.not_found';

    case EXTENSION_STATUS_AVAILABLE = 'enums.extension_status.available';
    case EXTENSION_STATUS_INSTALLED = 'enums.extension_status.installed';
    case EXTENSION_STATUS_ATTACHED = 'enums.extension_status.attached';
    case EXTENSION_STATUS_DETACHED = 'enums.extension_status.detached';
    case EXTENSION_STATUS_FAILED = 'enums.extension_status.failed';

    case AUTH_LOGIN_FAILED = 'auth.login.failed';
    case AUTH_LOGIN_LOCKED = 'auth.login.locked';
    case AUTH_LOGOUT_DONE = 'auth.logout.done';
    case AUTH_ACCOUNT_INACTIVE = 'auth.account.inactive';
    case AUTH_PASSWORD_RESET_SENT = 'auth.password_reset.sent';
    case AUTH_PASSWORD_RESET_INVALID = 'auth.password_reset.invalid';
    case AUTH_EMAIL_VERIFIED = 'auth.email.verified';

    case VALIDATION_REQUIRED = 'validation.required';
    case VALIDATION_EMAIL = 'validation.email';
    case VALIDATION_MIN_LENGTH = 'validation.min_length';
    case VALIDATION_MAX_LENGTH = 'validation.max_length';
    case VALIDATION_IN_LOCALES = 'validation.in_locales';
    case VALIDATION_INTEGER = 'validation.integer';
    case VALIDATION_POSITIVE = 'validation.positive';
    case VALIDATION_UNKNOWN_FIELD = 'validation.unknown_field';

    case ROUTE_HOME = 'routes.home';
    case ROUTE_ADMIN = 'routes.admin';
    case ROUTE_ABOUT = 'routes.about';
    case ROUTE_HEALTH = 'routes.health';
    case ROUTE_USER_PROFILE = 'routes.user.profile';
    case ROUTE_AUTH_LOGIN = 'routes.auth.login';
    case ROUTE_AUTH_REGISTER = 'routes.auth.register';
    case ROUTE_AUTH_LOGOUT = 'routes.auth.logout';

    case COMMON_WELCOME = 'common.welcome';
    case COMMON_ABOUT_TITLE = 'common.about.title';
    case COMMON_STATUS_OK = 'common.status.ok';
    case COMMON_CONFIRM_DELETE = 'common.confirm_delete';
    case COMMON_DELETE = 'common.delete';

    case CLI_MIGRATE_DONE = 'cli.migrate.done';
    case CLI_ROLLBACK_DONE = 'cli.rollback.done';
    case CLI_SEED_DONE = 'cli.seed.done';
    case CLI_CACHE_CLEARED = 'cli.cache.cleared';
    case CLI_ROUTE_LIST = 'cli.route.list';
    case CLI_EXTENSION_DONE = 'cli.extension.done';
    case CLI_MAKE_DONE = 'cli.make.done';
    case CLI_ASSETS_PUBLISHED = 'cli.assets.published';
    case CLI_UNKNOWN_COMMAND = 'cli.unknown_command';

    public function label(): string
    {
        return $this->value;
    }
}
