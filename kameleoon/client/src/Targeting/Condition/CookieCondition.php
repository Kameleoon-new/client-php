<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use Kameleoon\Helpers\JsonHelper;
use Kameleoon\Helpers\StringHelper;
use Kameleoon\Targeting\TargetingData;
use Kameleoon\Targeting\TargetingResult;

final class CookieCondition implements TargetingCondition
{
    const TYPE = "COOKIE";

    // Empty for `OPTIONAL`, which does not read the name
    private string $name;
    // null for `OPTIONAL`: a cookie of any name
    private ?string $nameMatchType;
    private LazyPattern $namePattern;
    // null matches any value
    private ?string $value;
    private string $valueMatchType;
    private ?LazyPattern $valuePattern;

    public function __construct(object $json)
    {
        $rawNameMatchType = JsonHelper::getString($json, "nameMatchType");
        $this->nameMatchType = ($rawNameMatchType !== "OPTIONAL")
            ? TargetingOperator::stringComparisonFromString($rawNameMatchType)
            : null;
        $this->name = ($this->nameMatchType !== null) ? JsonHelper::getString($json, "name") : "";
        $this->namePattern = new LazyPattern($this->name);
        $this->value = JsonHelper::optString($json, "value");
        $this->valueMatchType =
            TargetingOperator::stringComparisonFromString(JsonHelper::getString($json, "valueMatchType"));
        $this->valuePattern = ($this->value !== null) ? new LazyPattern($this->value) : null;
    }

    /**
     * Returns the values of the cookies whose names match. `$unknown` is set if it is not known for a name: the name
     * of the condition is needed as a regular expression and it is not a valid one, or the match fails.
     */
    private function selectValues(array $cookies, bool &$unknown): array
    {
        $unknown = false;
        if ($this->nameMatchType === null) {
            return array_values($cookies);
        }
        switch ($this->nameMatchType) {
            case TargetingOperator::EXACT:
                $cookieValue = $cookies[$this->name] ?? null;
                return ($cookieValue !== null) ? [$cookieValue] : [];
            case TargetingOperator::CONTAINS:
                $values = [];
                foreach ($cookies as $name => $value) {
                    if (StringHelper::contains((string) $name, $this->name)) {
                        $values[] = $value;
                    }
                }
                return $values;
            default:
                $values = [];
                foreach ($cookies as $name => $value) {
                    $matched = $this->namePattern->matches((string) $name);
                    if ($matched === true) {
                        $values[] = $value;
                    } elseif ($matched === null) {
                        $unknown = true;
                    }
                }
                return $values;
        }
    }

    /** `$values` is not empty. */
    private function checkValues(array $values): string
    {
        if ($this->value === null) {
            return TargetingResult::TARGETED;
        }
        switch ($this->valueMatchType) {
            case TargetingOperator::EXACT:
                return TargetingResult::of(in_array($this->value, $values, true));
            case TargetingOperator::CONTAINS:
                foreach ($values as $value) {
                    if (StringHelper::contains($value, $this->value)) {
                        return TargetingResult::TARGETED;
                    }
                }
                return TargetingResult::NOT_TARGETED;
            default:
                return $this->valuePattern->matchesAny($values);
        }
    }

    public function check(TargetingData $data): string
    {
        $cookie = $data->getVisitor()->getCookie();
        $cookies = ($cookie !== null) ? $cookie->getCookies() : [];
        // A visitor without cookies does not match any name, so the name of the condition is not read
        if (empty($cookies)) {
            return TargetingResult::NOT_TARGETED;
        }
        $unknownName = false;
        $values = $this->selectValues($cookies, $unknownName);
        // A visitor without such a cookie does not match any value
        $result = empty($values) ? TargetingResult::NOT_TARGETED : $this->checkValues($values);
        // A cookie whose name is not known to match might have matched
        return (($result === TargetingResult::NOT_TARGETED) && $unknownName) ? TargetingResult::UNSUPPORTED : $result;
    }
}
