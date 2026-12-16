<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use Kameleoon\Targeting\TargetingData;

interface TargetingCondition
{
    /**
     * Evaluates the condition step by step. It is not targeted as soon as the visitor cannot match whatever the
     * condition has, and it is unsupported only if a value or a reference which cannot be used is needed.
     *
     * @return string one of the `TargetingResult` values
     */
    public function check(TargetingData $data): string;
}
