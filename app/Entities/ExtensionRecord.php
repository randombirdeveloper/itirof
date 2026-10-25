<?php

declare(strict_types=1);

namespace App\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Enums\ExtensionColumn;
use App\Enums\ExtensionStatus;
use App\Enums\TableName;

#[Table(TableName::EXTENSIONS)]
#[Fillable(
    ExtensionColumn::NAME,
    ExtensionColumn::EXTENSION_VERSION,
    ExtensionColumn::STATUS,
)]
#[Hidden]
final class ExtensionRecord extends BaseEntity
{
    public function name(): string
    {
        $raw = $this->get(ExtensionColumn::NAME);

        return is_string($raw) ? $raw : '';
    }

    public function extensionVersion(): string
    {
        $raw = $this->get(ExtensionColumn::EXTENSION_VERSION);

        return is_string($raw) ? $raw : '0.0.0';
    }

    public function status(): ExtensionStatus
    {
        $raw = $this->get(ExtensionColumn::STATUS);

        return is_string($raw) ? (ExtensionStatus::tryFrom($raw) ?? ExtensionStatus::AVAILABLE) : ExtensionStatus::AVAILABLE;
    }
}
