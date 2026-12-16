<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use Kameleoon\Logging\KameleoonLogger;
use Kameleoon\Targeting\TargetingResult;

/** A regular expression of a condition, which is checked when a value of a visitor is matched with it. */
final class LazyPattern
{
    // A control character is not expected in a regular expression of a condition, so the expression is used as it
    // is written, with any `/` in it
    private const DELIMITER = "\x01";

    private string $regex;
    private string $pattern;

    public function __construct(string $regex)
    {
        $this->regex = $regex;
        $this->pattern = self::DELIMITER . $regex . self::DELIMITER;
    }

    /**
     * Checks if the expression matches a part of the subject. Returns `null` if the result is not known: the value is
     * not a valid regular expression, or the match fails, for example at the backtracking limit.
     */
    public function matches(string $subject): ?bool
    {
        // The expression is not checked with another subject before: a valid one may fail on it and match the value
        // of the visitor. The warning of an invalid expression is replaced with the error below
        $result = @preg_match($this->pattern, $subject);
        if ($result === false) {
            KameleoonLogger::error("Failed to match regular expression '%s'", $this->regex);
            return null;
        }
        return $result === 1;
    }

    /**
     * Targeted if the expression matches any of the subjects. Unsupported if none matches and the result is not
     * known for one of them.
     *
     * @param string[] $subjects
     */
    public function matchesAny(array $subjects): string
    {
        $result = TargetingResult::NOT_TARGETED;
        foreach ($subjects as $subject) {
            $matched = $this->matches($subject);
            if ($matched === true) {
                return TargetingResult::TARGETED;
            }
            if ($matched === null) {
                $result = TargetingResult::UNSUPPORTED;
            }
        }
        return $result;
    }
}
