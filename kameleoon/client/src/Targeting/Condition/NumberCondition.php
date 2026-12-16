<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use InvalidArgumentException;
use Kameleoon\Helpers\JsonHelper;

/** A condition which compares a number of a visitor with its value. */
abstract class NumberCondition implements TargetingCondition
{
    private int $conditionValue;
    private string $operator;

    /**
     * @throws InvalidArgumentException if the operator is not a comparison one
     */
    protected function __construct(object $json, int $value)
    {
        $this->conditionValue = $value;
        $this->operator = TargetingOperator::comparisonFromString(JsonHelper::getString($json, "matchType"));
    }

    protected function checkTargeting(int $value): bool
    {
        return TargetingOperator::compare($this->operator, $value, $this->conditionValue);
    }
}
