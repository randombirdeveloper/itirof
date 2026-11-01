<?php

declare(strict_types=1);

namespace Extensions\Ship\Enums;

enum ShipLang: string
{
    case ADMIN_NAV_LABEL = 'ext.ship.admin.nav_label';
    case ADMIN_TITLE = 'ext.ship.admin.title';
    case ADMIN_SUBTITLE = 'ext.ship.admin.subtitle';
    case ADMIN_SETTINGS_TITLE = 'ext.ship.admin.settings_title';
    case ADMIN_ENABLED = 'ext.ship.admin.enabled';
    case ADMIN_REQUIRE_MODERATION = 'ext.ship.admin.require_moderation';
    case ADMIN_SAVE_SETTINGS_BTN = 'ext.ship.admin.save_settings_btn';
    case ADMIN_PAIRS_TITLE = 'ext.ship.admin.pairs_title';
    case ADMIN_NAMES_TITLE = 'ext.ship.admin.names_title';
    case ADMIN_UPDATE_STATUS_BTN = 'ext.ship.admin.update_status_btn';
    case ADMIN_DELETE_BTN = 'ext.ship.admin.delete_btn';
    case ADMIN_ADD_NAME_BTN = 'ext.ship.admin.add_name_btn';
    case ADMIN_UPDATE_NAME_BTN = 'ext.ship.admin.update_name_btn';
    case ADMIN_NAME_LABEL = 'ext.ship.admin.name_label';
    case ADMIN_RANK_LABEL = 'ext.ship.admin.rank_label';
    case ADMIN_NICKNAME_LABEL = 'ext.ship.admin.nickname_label';
    case ADMIN_SCORE_LABEL = 'ext.ship.admin.score_label';
    case ADMIN_TOGGLE_NAME_BTN = 'ext.ship.admin.toggle_name_btn';
    case PUBLIC_TITLE = 'ext.ship.public.title';
    case PUBLIC_SUBTITLE = 'ext.ship.public.subtitle';
    case PUBLIC_PRIVACY_NOTICE = 'ext.ship.public.privacy_notice';
    case PUBLIC_MALE_LABEL = 'ext.ship.public.male_label';
    case PUBLIC_FEMALE_LABEL = 'ext.ship.public.female_label';
    case PUBLIC_NOTE_LABEL = 'ext.ship.public.note_label';
    case PUBLIC_NOTE_PLACEHOLDER = 'ext.ship.public.note_placeholder';
    case PUBLIC_CREATE_BTN = 'ext.ship.public.create_btn';
    case PUBLIC_VOTE_BTN = 'ext.ship.public.vote_btn';
    case PUBLIC_Compatibility = 'ext.ship.public.compatibility';
    case PUBLIC_VIEW_ALL = 'ext.ship.public.view_all';
    case GENDER_MALE = 'ext.ship.gender.male';
    case GENDER_FEMALE = 'ext.ship.gender.female';
    case STATUS_APPROVED = 'ext.ship.status.approved';
    case STATUS_PENDING = 'ext.ship.status.pending';
    case STATUS_REJECTED = 'ext.ship.status.rejected';
    case MSG_CREATED = 'ext.ship.msg.created';
    case MSG_VOTE_TOGGLED = 'ext.ship.msg.vote_toggled';
    case MSG_STATUS_UPDATED = 'ext.ship.msg.status_updated';
    case MSG_PAIR_DELETED = 'ext.ship.msg.pair_deleted';
    case MSG_NAME_CREATED = 'ext.ship.msg.name_created';
    case MSG_NAME_UPDATED = 'ext.ship.msg.name_updated';
    case MSG_NAME_DELETED = 'ext.ship.msg.name_deleted';
    case MSG_NAME_TOGGLED = 'ext.ship.msg.name_toggled';
    case MSG_SETTINGS_SAVED = 'ext.ship.msg.settings_saved';
    case ERROR_INVALID_NAME = 'ext.ship.error.invalid_name';
    case ROUTE_INDEX = 'ext.ship.route.index';
    case ROUTE_CREATE = 'ext.ship.route.create';
    case ROUTE_VOTE = 'ext.ship.route.vote';
    case ROUTE_ADMIN_INDEX = 'ext.ship.route.admin_index';
    case ROUTE_ADMIN_STATUS = 'ext.ship.route.admin_status';
    case ROUTE_ADMIN_PAIR_DELETE = 'ext.ship.route.admin_pair_delete';
    case ROUTE_ADMIN_NAME_STORE = 'ext.ship.route.admin_name_store';
    case ROUTE_ADMIN_NAME_UPDATE = 'ext.ship.route.admin_name_update';
    case ROUTE_ADMIN_NAME_DELETE = 'ext.ship.route.admin_name_delete';
    case ROUTE_ADMIN_NAME_TOGGLE = 'ext.ship.route.admin_name_toggle';
    case ROUTE_ADMIN_SETTINGS = 'ext.ship.route.admin_settings';

    public function label(): string
    {
        return $this->value;
    }
}
