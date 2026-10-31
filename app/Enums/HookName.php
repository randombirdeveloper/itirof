<?php

declare(strict_types=1);

namespace App\Enums;

enum HookName: string
{
    case HEAD_END = 'head.end';
    case BODY_START = 'body.start';
    case HEADER_BEFORE = 'header.before';
    case HEADER_AFTER = 'header.after';
    case MAIN_BEFORE = 'main.before';
    case MAIN_AFTER = 'main.after';
    case SIDEBAR_BEFORE = 'sidebar.before';
    case SIDEBAR_AFTER = 'sidebar.after';
    case FOOTER_BEFORE = 'footer.before';
    case FOOTER_AFTER = 'footer.after';
    case BODY_END = 'body.end';
    case USER_LOADED = 'user.loaded';
    case USER_REGISTERED = 'user.registered';
    case ROUTE_REGISTERED = 'route.registered';
    case PAGE_TITLE = 'page.title';
    case LAYOUT_SLOT = 'layout.slot';
    case CONTENT_SCREEN = 'content.screen';
    case SITE_RESOLVE = 'site.resolve';
    case AUTH_BEFORE_REGISTER = 'auth.before_register';
    case AUTH_BEFORE_LOGIN = 'auth.before_login';
    case QUEUE_JOB_FAILED = 'queue.job_failed';
    case CONTENT_SCREEN_RESOLVED = 'content.screen.resolved';
    case ADMIN_DASHBOARD_WIDGETS = 'admin.dashboard.widgets';
    case NOTIFICATION_DISPATCH = 'notification.dispatch';
    case AUTH_CHALLENGE = 'auth.challenge';
    case SEO_META_BUILD = 'seo.meta_build';
    case SEO_SITEMAP_ENTRIES = 'seo.sitemap_entries';
    case FEED_ITEMS = 'feed.items';
    case MAIL_SEND = 'mail.send';

    public function label(): string
    {
        return $this->value;
    }
}
