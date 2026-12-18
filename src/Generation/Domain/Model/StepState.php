<?php

declare(strict_types=1);

namespace App\Generation\Domain\Model;

enum StepState: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Done = 'done';
    case Warning = 'warning';
    case Skipped = 'skipped';
    case Failed = 'failed';
}
