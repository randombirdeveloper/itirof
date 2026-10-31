<?php

declare(strict_types=1);

namespace Extensions\Confession\Listeners;

use App\Hooks\HookContext;
use Extensions\Confession\Services\ConfessionAdminService;

final readonly class ConfessionReportTargetListener
{
    public function __construct(
        private ConfessionAdminService $adminService,
    ) {}

    public function resolveTarget(mixed $value, HookContext $context): mixed
    {
        if (is_array($value) && ($value['exists'] ?? false) === true) {
            return $value;
        }
        $type = $context->get('target_type', '');
        $rawId = $context->get('target_id', 0);
        $targetId = is_int($rawId) ? $rawId : (is_numeric($rawId) ? (int) $rawId : 0);
        if (!is_string($type) || $targetId <= 0) {
            return $value;
        }

        return $this->adminService->resolveReportTarget($type, $targetId) ?? $value;
    }

    public function moderateTarget(mixed $value, HookContext $context): mixed
    {
        if ($value === true) {
            return true;
        }
        $type = $context->get('target_type', '');
        $rawId = $context->get('target_id', 0);
        $action = $context->get('action', '');
        $targetId = is_int($rawId) ? $rawId : (is_numeric($rawId) ? (int) $rawId : 0);
        if (!is_string($type) || !is_string($action) || $targetId <= 0) {
            return $value;
        }

        return $this->adminService->moderateReportTarget($type, $targetId, $action) ? true : $value;
    }

    public function onScreenResolved(HookContext $context): void
    {
        $screenContext = $context->getString('context', '');
        $fields = $context->get('fields', []);
        $decision = $context->getString('decision', '');
        $rawId = $context->get('target_id');
        $targetId = is_int($rawId) ? $rawId : (is_numeric($rawId) ? (int) $rawId : null);

        if ($screenContext !== '' && is_array($fields) && $decision !== '') {
            $this->adminService->applyScreenResolution($screenContext, $fields, $decision, $targetId);
        }
    }
}
