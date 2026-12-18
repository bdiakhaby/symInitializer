<?php

declare(strict_types=1);

namespace App\Generation\Application\Engine;

use App\Generation\Domain\Model\Step;

final class NullStepListener implements StepListener
{
    public function started(Step $step): void
    {
    }

    public function completed(Step $step, string $message = '', bool $warning = false): void
    {
    }

    public function skipped(Step $step, string $message): void
    {
    }
}
