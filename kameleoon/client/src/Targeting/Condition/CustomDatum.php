<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use InvalidArgumentException;
use Kameleoon\Helpers\JsonHelper;
use Kameleoon\Helpers\StringHelper;
use Kameleoon\Logging\KameleoonLogger;
use Kameleoon\Targeting\TargetingData;
use Kameleoon\Targeting\TargetingResult;

final class CustomDatum implements TargetingCondition
{
    const TYPE = "CUSTOM_DATUM";

    private int $index;
    private string $operator;
    private ?string $value;
    private ?LazyPattern $valuePattern;
    // false until the values are parsed from the value on the first use. null if the value is not a valid list
    /** @var array|null|false */
    private $valueMatches = false;

    public function getIndex(): int
    {
        return $this->index;
    }

    public function getOperator(): string
    {
        return $this->operator;
    }

    public function getValue(): ?string
    {
        return $this->value;
    }

    // Returns null until the values are parsed on the first use
    public function getAmongValues(): ?array
    {
        return ($this->valueMatches !== false) ? $this->valueMatches : null;
    }

    /**
     * @throws InvalidArgumentException if the index is not a non-negative integer, or the operator is not supported
     */
    public function __construct(object $json)
    {
        $this->index = self::parseIndex(JsonHelper::getString($json, "customDataIndex"));
        $this->operator = self::parseOperator(JsonHelper::getString($json, "valueMatchType"));
        $this->value = JsonHelper::optString($json, "value");
        $this->valuePattern = ($this->value !== null) ? new LazyPattern($this->value) : null;
    }

    private static function parseIndex(string $raw): int
    {
        // The index is sent as a string of digits. It is a signed 32-bit integer
        if (!ctype_digit($raw) || ((int) $raw > 0x7FFFFFFF)) {
            throw new InvalidArgumentException("Invalid custom data index: '$raw'");
        }
        return (int) $raw;
    }

    private static function parseOperator(string $raw): string
    {
        $operator = TargetingOperator::fromString($raw);
        if (TargetingOperator::isComparison($operator) || TargetingOperator::isStringComparison($operator)) {
            return $operator;
        }
        switch ($operator) {
            case TargetingOperator::UNDEFINED:
            case TargetingOperator::IS_TRUE:
            case TargetingOperator::IS_FALSE:
            case TargetingOperator::AMONG_VALUES:
                return $operator;
            default:
                throw new InvalidArgumentException("Unsupported operator of a custom data condition: '$raw'");
        }
    }

    public function check(TargetingData $data): string
    {
        $customData = $data->getVisitor()->getCustomData()[$this->index] ?? null;
        if ($customData === null) {
            // A visitor without the custom data does not match any value, so the value is not read
            return TargetingResult::of($this->operator === TargetingOperator::UNDEFINED);
        }
        return $this->checkTargeting($customData->getValues());
    }

    /**
     * Checks the values of the custom data which the visitor has. Unsupported if the value of the condition is needed
     * and it is missing or invalid.
     */
    private function checkTargeting(array $values): string
    {
        // Custom data without values does not match any value, so the value of the condition is not read
        if (empty($values)) {
            return TargetingResult::NOT_TARGETED;
        }
        if (TargetingOperator::isComparison($this->operator)) {
            return $this->checkNumberValues($values);
        }
        switch ($this->operator) {
            case TargetingOperator::UNDEFINED:
                // The custom data is defined, so the condition is not met
                return TargetingResult::NOT_TARGETED;
            case TargetingOperator::IS_TRUE:
            case TargetingOperator::IS_FALSE:
                return TargetingResult::of($this->checkBooleanValues($values));
            default:
                break;
        }
        // The other operators need the value
        if ($this->value === null) {
            KameleoonLogger::error("Missing value for CustomDatum");
            return TargetingResult::UNSUPPORTED;
        }
        return ($this->operator === TargetingOperator::AMONG_VALUES)
            ? $this->checkAmongValues($this->value, $values)
            : $this->checkStringValues($this->value, $values);
    }

    private function checkNumberValues(array $values): string
    {
        // A non-numeric value is skipped, so it does not hide the other values
        $numbers = [];
        foreach ($values as $value) {
            $number = self::parseNumber($value);
            if ($number !== null) {
                $numbers[] = $number;
            }
        }
        // Without a number the visitor does not match any value, so the value of the condition is not read
        if (empty($numbers)) {
            return TargetingResult::NOT_TARGETED;
        }
        $conditionNumber = self::parseNumber($this->value);
        if ($conditionNumber === null) {
            KameleoonLogger::error("Invalid value for CustomDatum: %s", $this->value);
            return TargetingResult::UNSUPPORTED;
        }
        // NaN never matches, and -0.0 is equal to 0.0
        foreach ($numbers as $number) {
            if (TargetingOperator::compare($this->operator, $number, $conditionNumber)) {
                return TargetingResult::TARGETED;
            }
        }
        return TargetingResult::NOT_TARGETED;
    }

    private function checkStringValues(string $conditionValue, array $values): string
    {
        switch ($this->operator) {
            case TargetingOperator::EXACT:
                return TargetingResult::of(in_array($conditionValue, $values, true));
            case TargetingOperator::CONTAINS:
                foreach ($values as $value) {
                    if (StringHelper::contains($value, $conditionValue)) {
                        return TargetingResult::TARGETED;
                    }
                }
                return TargetingResult::NOT_TARGETED;
            default:
                return $this->valuePattern->matchesAny($values);
        }
    }

    private function checkBooleanValues(array $values): bool
    {
        // The name of the operator is `TRUE` or `FALSE`
        foreach ($values as $value) {
            if (strcasecmp($this->operator, $value) === 0) {
                return true;
            }
        }
        return false;
    }

    private function checkAmongValues(string $conditionValues, array $values): string
    {
        if ($this->valueMatches === false) {
            $this->valueMatches = JsonHelper::readStrings($conditionValues);
            if ($this->valueMatches === null) {
                KameleoonLogger::error("Failed to parse matches '%s' for CustomDatum", $conditionValues);
            }
        }
        if ($this->valueMatches === null) {
            return TargetingResult::UNSUPPORTED;
        }
        foreach ($values as $value) {
            if (in_array($value, $this->valueMatches, true)) {
                return TargetingResult::TARGETED;
            }
        }
        return TargetingResult::NOT_TARGETED;
    }

    private static function parseNumber(?string $value): ?float
    {
        if ($value === null) {
            return null;
        }
        // is_numeric accepts trailing whitespace only since PHP 8
        $value = trim($value);
        if (is_numeric($value)) {
            return (float) $value;
        }
        // `NaN` is a number which never matches
        return ($value === "NaN") ? NAN : null;
    }
}
