<?php

declare(strict_types=1);

namespace App\Generation\Application\Engine;

use App\Generation\Domain\Model\Step;
use RuntimeException;
use Throwable;

final class StepFailed extends RuntimeException
{
    public function __construct(public readonly Step $step, string $message, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
