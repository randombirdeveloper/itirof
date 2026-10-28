<?php

declare(strict_types=1);

namespace App\Enums;

enum CommandName: string
{
    case MIGRATE = 'migrate';
    case MIGRATE_ROLLBACK = 'migrate:rollback';
    case DB_SEED = 'db:seed';
    case CACHE_CLEAR = 'cache:clear';
    case ROUTE_LIST = 'route:list';
    case EXTENSION_INSTALL = 'extension:install';
    case EXTENSION_UNINSTALL = 'extension:uninstall';
    case EXTENSION_ATTACH = 'extension:attach';
    case EXTENSION_DETACH = 'extension:detach';
    case MAKE_ENTITY = 'make:entity';
    case MAKE_SERVICE = 'make:service';
    case MAKE_EXTENSION = 'make:extension';
    case ASSETS_PUBLISH = 'assets:publish';
    case QUEUE_WORK = 'queue:work';
    case QUEUE_RETRY = 'queue:retry';
    case QUEUE_FAILED = 'queue:failed';
    case QUEUE_PRUNE = 'queue:prune';
    case SCHEDULE_RUN = 'schedule:run';
    case OPTIMIZE = 'optimize';
    case CACHE_WARMUP = 'cache:warmup';
    case OPTIMIZE_CLEAR = 'optimize:clear';

    public function label(): string
    {
        return $this->value;
    }
}
