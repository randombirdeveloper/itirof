<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTO\ContentScreeningResult;
use App\DTO\ContentScreeningSubject;

interface ContentScreenerInterface
{
    public function screen(ContentScreeningSubject $subject): ContentScreeningResult;
}
