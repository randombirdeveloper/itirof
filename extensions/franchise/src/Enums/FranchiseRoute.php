<?php

declare(strict_types=1);

namespace Extensions\Franchise\Enums;

enum FranchiseRoute: string
{
    case DIRECTORY = 'ext.franchise.directory';
    case APPLY = 'ext.franchise.apply';
    case SSO_CONSUME = 'ext.franchise.sso_consume';
    case ADMIN_INDEX = 'ext.franchise.admin.index';
    case ADMIN_SETUP = 'ext.franchise.admin.setup';
    case ADMIN_SITE_STORE = 'ext.franchise.admin.site_store';
    case ADMIN_SITE_UPDATE = 'ext.franchise.admin.site_update';
    case ADMIN_SITE_DELETE = 'ext.franchise.admin.site_delete';
    case ADMIN_SITE_STATUS = 'ext.franchise.admin.site_status';
    case ADMIN_APPLICATION_REVIEW = 'ext.franchise.admin.application_review';
    case ADMIN_APPLICATION_DELETE = 'ext.franchise.admin.application_delete';
    case ADMIN_SSO = 'ext.franchise.admin.sso';

    public function label(): string
    {
        return $this->value;
    }

    public function icon(): string
    {
        return 'fa-solid fa-sitemap';
    }
}
