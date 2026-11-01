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
    case ERROR_CONTENT_REJECTED = 'errors.content.rejected';
    case ERROR_INSTALL_LOCKED = 'errors.install.locked';

    case HTTP_OK = 'enums.http_status.ok';
    case HTTP_CREATED = 'enums.http_status.created';
    case HTTP_NO_CONTENT = 'enums.http_status.no_content';
    case HTTP_NOT_MODIFIED = 'enums.http_status.not_modified';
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
    case LOG_CHANNEL_QUEUE = 'enums.log_channel.queue';

    case QUEUE_DRIVER_DATABASE = 'enums.queue_driver.database';
    case QUEUE_DRIVER_REDIS = 'enums.queue_driver.redis';
    case QUEUE_DRIVER_SYNC = 'enums.queue_driver.sync';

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

    case ADMIN_SIDEBAR_EXPANDED = 'enums.admin_sidebar_state.expanded';
    case ADMIN_SIDEBAR_ICONS = 'enums.admin_sidebar_state.icons';
    case ADMIN_SIDEBAR_COLLAPSED = 'enums.admin_sidebar_state.collapsed';

    case ADMIN_NAV_GROUP_OVERVIEW = 'enums.admin_nav_group.overview';
    case ADMIN_NAV_GROUP_CONTENT = 'enums.admin_nav_group.content';
    case ADMIN_NAV_GROUP_COMMUNITY = 'enums.admin_nav_group.community';
    case ADMIN_NAV_GROUP_MODERATION = 'enums.admin_nav_group.moderation';
    case ADMIN_NAV_GROUP_ACCESS = 'enums.admin_nav_group.access';
    case ADMIN_NAV_GROUP_SYSTEM = 'enums.admin_nav_group.system';
    case ADMIN_NAV_GROUP_EXTENSIONS = 'enums.admin_nav_group.extensions';

    case ADMIN_PAGE_DASHBOARD = 'enums.admin_page_name.dashboard';
    case ADMIN_PAGE_EXTENSIONS = 'enums.admin_page_name.extensions';
    case ADMIN_PAGE_THEMES = 'enums.admin_page_name.themes';
    case ADMIN_PAGE_USERS = 'enums.admin_page_name.users';
    case ADMIN_PAGE_ROLES = 'enums.admin_page_name.roles';
    case ADMIN_PAGE_AUDIT_LOGS = 'enums.admin_page_name.audit_logs';
    case ADMIN_PAGE_SETTINGS = 'enums.admin_page_name.settings';
    case ADMIN_PAGE_LOGIN = 'enums.admin_page_name.login';
    case SCREENING_ALLOWED = 'enums.screening_decision.allowed';
    case SCREENING_FLAGGED = 'enums.screening_decision.flagged';
    case SCREENING_REJECTED = 'enums.screening_decision.rejected';
    case THEME_MODE_LIGHT = 'enums.theme_surface_mode.light';
    case THEME_MODE_DARK = 'enums.theme_surface_mode.dark';
    case THEME_MODE_MIDNIGHT = 'enums.theme_surface_mode.midnight';
    case THEME_MODE_OCEAN = 'enums.theme_surface_mode.ocean';
    case THEME_ACCENT_CRIMSON = 'enums.theme_accent_palette.crimson';
    case THEME_ACCENT_BLUE = 'enums.theme_accent_palette.blue';
    case THEME_ACCENT_EMERALD = 'enums.theme_accent_palette.emerald';
    case THEME_ACCENT_CYAN = 'enums.theme_accent_palette.cyan';
    case THEME_ACCENT_AMBER = 'enums.theme_accent_palette.amber';
    case THEME_FONT_DYNAMIC = 'enums.theme_font_style.dynamic';
    case THEME_FONT_HANDWRITING = 'enums.theme_font_style.handwriting';
    case THEME_NAV_HEADER = 'enums.theme_navigation_style.header';
    case THEME_NAV_SIDEBAR = 'enums.theme_navigation_style.sidebar';
    case THEME_COLUMNS_SINGLE = 'enums.theme_column_layout.single';
    case THEME_COLUMNS_DOUBLE = 'enums.theme_column_layout.double';
    case THEME_COLUMNS_TRIPLE = 'enums.theme_column_layout.triple';
    case INSTALL_STEP_ENVIRONMENT = 'enums.install_step.environment';
    case INSTALL_STEP_APPEARANCE = 'enums.install_step.appearance';
    case INSTALL_STEP_ADMIN = 'enums.install_step.admin';
    case INSTALL_STEP_EXTENSIONS = 'enums.install_step.extensions';
    case INSTALL_STEP_PROVISION = 'enums.install_step.provision';

    case AUTH_LOGIN_FAILED = 'auth.login.failed';
    case AUTH_LOGIN_LOCKED = 'auth.login.locked';
    case AUTH_LOGOUT_DONE = 'auth.logout.done';
    case AUTH_ACCOUNT_INACTIVE = 'auth.account.inactive';
    case AUTH_REGISTRATION_DISABLED = 'auth.registration.disabled';
    case AUTH_LOGIN_DISABLED = 'auth.login.disabled';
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
    case ROUTE_ADMIN_DASHBOARD = 'routes.admin.dashboard';
    case ROUTE_ADMIN_EXTENSIONS = 'routes.admin.extensions';
    case ROUTE_ADMIN_EXTENSION_ACTION = 'routes.admin.extensions.action';
    case ROUTE_ADMIN_THEMES = 'routes.admin.themes';
    case ROUTE_ADMIN_THEME_ACTIVATE = 'routes.admin.themes.activate';
    case ROUTE_ADMIN_THEME_SETTINGS = 'routes.admin.themes.settings';
    case ROUTE_ADMIN_USERS = 'routes.admin.users';
    case ROUTE_ADMIN_USER_STATUS = 'routes.admin.users.status';
    case ROUTE_ADMIN_USER_CREATE = 'routes.admin.users.create';
    case ROUTE_ADMIN_USER_STORE = 'routes.admin.users.store';
    case ROUTE_ADMIN_USER_EDIT = 'routes.admin.users.edit';
    case ROUTE_ADMIN_USER_UPDATE = 'routes.admin.users.update';
    case ROUTE_ADMIN_USER_DELETE = 'routes.admin.users.delete';
    case ROUTE_ADMIN_ROLES = 'routes.admin.roles';
    case ROUTE_ADMIN_ROLE_PERMISSIONS = 'routes.admin.roles.permissions';
    case ROUTE_ADMIN_ROLE_CREATE = 'routes.admin.roles.create';
    case ROUTE_ADMIN_ROLE_STORE = 'routes.admin.roles.store';
    case ROUTE_ADMIN_ROLE_EDIT = 'routes.admin.roles.edit';
    case ROUTE_ADMIN_ROLE_UPDATE = 'routes.admin.roles.update';
    case ROUTE_ADMIN_ROLE_DELETE = 'routes.admin.roles.delete';
    case ROUTE_ADMIN_AUDIT_LOGS = 'routes.admin.audit_logs';
    case ROUTE_ADMIN_SETTINGS = 'routes.admin.settings';
    case ROUTE_ADMIN_SETTINGS_UPDATE = 'routes.admin.settings.update';
    case ROUTE_ADMIN_LOGIN = 'routes.admin.login';
    case ROUTE_ADMIN_LOGIN_ACTION = 'routes.admin.login.action';
    case ROUTE_ADMIN_LOGOUT = 'routes.admin.logout';
    case ROUTE_ADMIN_SESSION_PING = 'routes.admin.session_ping';
    case ROUTE_ADMIN_FORGOT_PASSWORD = 'routes.admin.forgot_password';
    case ROUTE_ADMIN_FORGOT_PASSWORD_ACTION = 'routes.admin.forgot_password.action';
    case ROUTE_ADMIN_RESET_PASSWORD = 'routes.admin.reset_password';
    case ROUTE_ADMIN_RESET_PASSWORD_ACTION = 'routes.admin.reset_password.action';
    case ROUTE_ABOUT = 'routes.about';
    case ROUTE_HEALTH = 'routes.health';
    case ROUTE_INSTALL = 'routes.install';
    case ROUTE_INSTALL_RUN = 'routes.install.run';
    case ROUTE_USER_PROFILE = 'routes.user.profile';
    case ROUTE_AUTH_LOGIN = 'routes.auth.login';
    case ROUTE_AUTH_REGISTER = 'routes.auth.register';
    case ROUTE_AUTH_LOGOUT = 'routes.auth.logout';

    case COMMON_WELCOME = 'common.welcome';
    case COMMON_ABOUT_TITLE = 'common.about.title';
    case COMMON_STATUS_OK = 'common.status.ok';
    case COMMON_CONFIRM_DELETE = 'common.confirm_delete';
    case COMMON_DELETE = 'common.delete';
    case ADMIN_TITLE = 'common.admin.title';
    case ADMIN_SUBTITLE = 'common.admin.subtitle';
    case ADMIN_SIDEBAR_TOGGLE = 'common.admin.sidebar_toggle';
    case ADMIN_VIEW_SITE = 'common.admin.view_site';
    case ADMIN_EMPTY_STATE = 'common.admin.empty_state';
    case ADMIN_ACTION_DONE = 'common.admin.action_done';
    case ADMIN_STAT_USERS = 'common.admin.stat_users';
    case ADMIN_STAT_ROLES = 'common.admin.stat_roles';
    case ADMIN_STAT_EXTENSIONS = 'common.admin.stat_extensions';
    case ADMIN_STAT_AUDIT = 'common.admin.stat_audit';
    case ADMIN_EXT_ATTACH = 'common.admin.ext_attach';
    case ADMIN_EXT_DETACH = 'common.admin.ext_detach';
    case ADMIN_EXT_INSTALL = 'common.admin.ext_install';
    case ADMIN_EXT_UNINSTALL = 'common.admin.ext_uninstall';
    case ADMIN_THEME_ACTIVATE = 'common.admin.theme_activate';
    case ADMIN_THEME_ACTIVE = 'common.admin.theme_active';
    case ADMIN_SAVE = 'common.admin.save';
    case ADMIN_TABLE_SORT_LABEL = 'common.admin.sort_label';
    case ADMIN_TABLE_SORT_NEWEST = 'common.admin.sort_newest';
    case ADMIN_TABLE_SORT_OLDEST = 'common.admin.sort_oldest';
    case ADMIN_TABLE_SORT_NAME_ASC = 'common.admin.sort_name_asc';
    case ADMIN_TABLE_SORT_NAME_DESC = 'common.admin.sort_name_desc';
    case ADMIN_TABLE_VIEW_MODE = 'common.admin.view_mode';
    case ADMIN_TABLE_VIEW_TABLE = 'common.admin.view_table';
    case ADMIN_TABLE_VIEW_CARDS = 'common.admin.view_cards';
    case ADMIN_TABLE_SELECT_ALL = 'common.admin.select_all';
    case ADMIN_TABLE_ITEMS_SELECTED = 'common.admin.items_selected';
    case ADMIN_TABLE_DESELECT_ALL = 'common.admin.deselect_all';
    case ADMIN_TABLE_BULK_DELETE = 'common.admin.bulk_delete';
    case ADMIN_TABLE_BULK_DELETE_CONFIRM = 'common.admin.bulk_delete_confirm';
    case ADMIN_TABLE_BULK_ACTIONS = 'common.admin.bulk_actions';
    case MSG_SETTINGS_SAVED = 'common.msg.settings_saved';
    case ADMIN_FILTER = 'common.admin.filter';
    case ADMIN_LOGIN_TITLE = 'common.admin.login_title';
    case ADMIN_LOGIN_SUBTITLE = 'common.admin.login_subtitle';
    case ADMIN_LOGIN_BADGE = 'common.admin.login_badge';
    case ADMIN_LOGIN_EMAIL = 'common.admin.login_email';
    case ADMIN_LOGIN_PASSWORD = 'common.admin.login_password';
    case ADMIN_LOGIN_BUTTON = 'common.admin.login_button';
    case ADMIN_LOGOUT_BUTTON = 'common.admin.logout_button';
    case AUTH_REMEMBER_ME = 'common.auth.remember_me';
    case ADMIN_FORGOT_PASSWORD = 'common.admin.forgot_password';
    case ADMIN_FORGOT_PASSWORD_TITLE = 'common.admin.forgot_password_title';
    case ADMIN_FORGOT_PASSWORD_SUBTITLE = 'common.admin.forgot_password_subtitle';
    case ADMIN_FORGOT_PASSWORD_SENT = 'common.admin.forgot_password_sent';
    case ADMIN_RESET_PASSWORD_TITLE = 'common.admin.reset_password_title';
    case ADMIN_RESET_PASSWORD_SUBTITLE = 'common.admin.reset_password_subtitle';
    case ADMIN_RESET_PASSWORD_BUTTON = 'common.admin.reset_password_button';
    case ADMIN_RESET_PASSWORD_SUCCESS = 'common.admin.reset_password_success';
    case ADMIN_RESET_PASSWORD_CONFIRM = 'common.admin.reset_password_confirm';
    case ADMIN_RESET_PASSWORD_MISMATCH = 'common.admin.reset_password_mismatch';
    case ADMIN_RESET_DEV_LINK = 'common.admin.reset_dev_link';
    case COMMON_ERROR_HOME = 'common.error.home';
    case COMMON_ERROR_LOGIN = 'common.error.login';
    case COMMON_ERROR_APPEARANCE = 'common.error.appearance';
    case INSTALL_TITLE = 'common.install.title';
    case INSTALL_OPEN_WIZARD = 'common.install.open_wizard';
    case INSTALL_COMPLETED = 'common.install.completed';

    case CLI_MIGRATE_DONE = 'cli.migrate.done';
    case CLI_ROLLBACK_DONE = 'cli.rollback.done';
    case CLI_SEED_DONE = 'cli.seed.done';
    case CLI_CACHE_CLEARED = 'cli.cache.cleared';
    case CLI_ROUTE_LIST = 'cli.route.list';
    case CLI_EXTENSION_DONE = 'cli.extension.done';
    case CLI_MAKE_DONE = 'cli.make.done';
    case CLI_ASSETS_PUBLISHED = 'cli.assets.published';
    case CLI_UNKNOWN_COMMAND = 'cli.unknown_command';
    case CLI_QUEUE_WORK_DONE = 'cli.queue.work_done';
    case CLI_QUEUE_RETRY_DONE = 'cli.queue.retry_done';
    case CLI_QUEUE_FAILED_LIST = 'cli.queue.failed_list';
    case CLI_QUEUE_PRUNE_DONE = 'cli.queue.prune_done';
    case CLI_SCHEDULE_RUN_DONE = 'cli.schedule.run_done';
    case CLI_OPTIMIZE_DONE = 'cli.optimize.done';
    case CLI_OPTIMIZE_CLEARED = 'cli.optimize.cleared';

    public function label(): string
    {
        return $this->value;
    }
}
