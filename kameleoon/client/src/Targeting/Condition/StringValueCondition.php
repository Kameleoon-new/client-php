<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use InvalidArgumentException;
use Kameleoon\Helpers\JsonHelper;
use Kameleoon\Helpers\StringHelper;
use Kameleoon\Targeting\TargetingResult;

/** A condition which compares a string of a visitor with its value. */
abstract class StringValueCondition implements TargetingCondition
{
    private string $conditionValue;
    private string $operator;
    private LazyPattern $pattern;

    /**
     * @throws InvalidArgumentException if the operator is not a string one
     */
    protected function __construct(object $json, string $value)
    {
        $this->conditionValue = $value;
        $this->operator = TargetingOperator::stringComparisonFromString(JsonHelper::getString($json, "matchType"));
        $this->pattern = new LazyPattern($value);
    }

    /**
     * Not targeted if the visitor has no value. Unsupported if the value of the condition is needed as a regular
     * expression and it is not a valid one, or the match fails.
     */
    protected function checkTargeting(?string $value): string
    {
        if ($value === null) {
            return TargetingResult::NOT_TARGETED;
        }
        switch ($this->operator) {
            case TargetingOperator::EXACT:
                return TargetingResult::of($value === $this->conditionValue);
            case TargetingOperator::CONTAINS:
                return TargetingResult::of(StringHelper::contains($value, $this->conditionValue));
            default:
                return $this->pattern->matchesAny([$value]);
        }
    }
}
