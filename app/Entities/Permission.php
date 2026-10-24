<?php

declare(strict_types=1);

namespace App\Entities;

use App\Attributes\Fillable;
use App\Attributes\Table;
use App\Enums\PermissionColumn;
use App\Enums\TableName;

#[Table(TableName::PERMISSIONS)]
#[Fillable(PermissionColumn::KEY_NAME, PermissionColumn::EXTENSION)]
final class Permission extends BaseEntity {}
