<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use InvalidArgumentException;

class TargetingOperator
{
    public const UNDEFINED = "UNDEFINED";
    public const CONTAINS = "CONTAINS";
    public const EXACT = "EXACT";
    public const REGULAR_EXPRESSION = "REGULAR_EXPRESSION";
    public const LOWER = "LOWER";
    public const EQUAL = "EQUAL";
    public const GREATER = "GREATER";
    public const LOWER_OR_EQUAL = "LOWER_OR_EQUAL";
    public const GREATER_OR_EQUAL = "GREATER_OR_EQUAL";
    public const IS_TRUE = "TRUE";
    public const IS_FALSE = "FALSE";
    public const AMONG_VALUES = "AMONG_VALUES";
    public const ANY = "ANY";
    public const UNKNOWN = "UNKNOWN";

    private const OPERATORS = [
        self::UNDEFINED => true,
        self::CONTAINS => true,
        self::EXACT => true,
        self::REGULAR_EXPRESSION => true,
        self::LOWER => true,
        self::EQUAL => true,
        self::GREATER => true,
        self::LOWER_OR_EQUAL => true,
        self::GREATER_OR_EQUAL => true,
        self::IS_TRUE => true,
        self::IS_FALSE => true,
        self::AMONG_VALUES => true,
        self::ANY => true,
    ];

    public static function fromString(?string $raw): string
    {
        // Not an error: a configuration may contain an operator which this SDK version does not know.
        // Nothing is logged here: the targeting tree reports the condition it cannot read, once
        return (($raw !== null) && isset(self::OPERATORS[$raw])) ? $raw : self::UNKNOWN;
    }

    /**
     * @throws InvalidArgumentException if it is not a comparison operator
     */
    public static function comparisonFromString(?string $raw): string
    {
        $operator = self::fromString($raw);
        if (!self::isComparison($operator)) {
            throw new InvalidArgumentException("Not a comparison operator: " . json_encode($raw));
        }
        return $operator;
    }

    /**
     * @throws InvalidArgumentException if it is not a string operator
     */
    public static function stringComparisonFromString(?string $raw): string
    {
        $operator = self::fromString($raw);
        if (!self::isStringComparison($operator)) {
            throw new InvalidArgumentException("Not a string operator: " . json_encode($raw));
        }
        return $operator;
    }

    public static function isComparison(?string $operator): bool
    {
        switch ($operator) {
            case self::LOWER:
            case self::GREATER:
            case self::EQUAL:
            case self::LOWER_OR_EQUAL:
            case self::GREATER_OR_EQUAL:
                return true;
            default:
                return false;
        }
    }

    public static function isStringComparison(?string $operator): bool
    {
        switch ($operator) {
            case self::EXACT:
            case self::CONTAINS:
            case self::REGULAR_EXPRESSION:
                return true;
            default:
                return false;
        }
    }

    /**
     * Checks `value <operator> conditionValue`.
     *
     * @return bool `false` if the operator is not a comparison one or any of the values is `NAN`
     */
    public static function compare(?string $operator, $value, $conditionValue): bool
    {
        switch ($operator) {
            case self::LOWER:
                return $value < $conditionValue;
            case self::GREATER:
                return $value > $conditionValue;
            case self::EQUAL:
                return $value == $conditionValue;
            case self::LOWER_OR_EQUAL:
                return $value <= $conditionValue;
            case self::GREATER_OR_EQUAL:
                return $value >= $conditionValue;
            default:
                return false;
        }
    }
}
