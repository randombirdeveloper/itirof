<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Entities\EntityCollection;
use App\Entities\ExtensionRecord;

interface ExtensionRepositoryInterface
{
    public function findByName(string $name): ?ExtensionRecord;

    public function findAllAttached(): EntityCollection;

    public function save(ExtensionRecord $record): ExtensionRecord;

    public function deleteByName(string $name): void;
}
