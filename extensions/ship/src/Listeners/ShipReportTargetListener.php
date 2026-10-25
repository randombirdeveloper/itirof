<?php

declare(strict_types=1);

namespace Extensions\Ship\Listeners;

use App\Hooks\HookContext;
use Extensions\Ship\Entities\ShipPair;
use Extensions\Ship\Enums\ShipColumn;
use Extensions\Ship\Enums\ShipStatus;
use Extensions\Ship\Repositories\ShipPairRepository;

final readonly class ShipReportTargetListener
{
    public function __construct(
        private ShipPairRepository $pairs = new ShipPairRepository(),
    ) {}

    public function resolveTarget(mixed $current, HookContext $context): mixed
    {
        if (is_array($current)) {
            return $current;
        }
        $type = $context->get('target_type');
        $id = $context->get('target_id');
        if ($type !== 'ship' || !is_numeric($id)) {
            return $current;
        }

        $pair = $this->pairs->findById((int) $id);
        if (!$pair instanceof ShipPair) {
            return null;
        }

        return [
            'exists' => true,
            'target_type' => 'ship',
            'target_id' => $pair->id() ?? (int) $id,
            'title' => $pair->maleNameText() . ' x ' . $pair->femaleNameText() . ' (' . $pair->shipNickname() . ')',
            'excerpt' => $pair->note() !== '' ? $pair->note() : $pair->shipNickname(),
            'status' => $pair->status(),
            'url' => '',
        ];
    }

    public function moderateTarget(mixed $current, HookContext $context): mixed
    {
        if ($current === true) {
            return true;
        }
        $type = $context->get('target_type');
        $id = $context->get('target_id');
        $action = $context->get('action');
        if ($type !== 'ship' || !is_numeric($id) || !is_string($action)) {
            return $current;
        }

        $pair = $this->pairs->findById((int) $id);
        if (!$pair instanceof ShipPair) {
            return false;
        }

        $newStatus = $action === 'remove' ? ShipStatus::REJECTED->value : ShipStatus::PENDING->value;
        $pair->fill([ShipColumn::STATUS->value => $newStatus]);
        $this->pairs->save($pair);

        return true;
    }
}
