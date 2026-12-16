<?php

declare(strict_types=1);

namespace Kameleoon\Targeting;

/** The result of a targeting condition, of a group and of a whole targeting tree. */
final class TargetingResult
{
    public const TARGETED = "TARGETED";
    public const NOT_TARGETED = "NOT_TARGETED";
    // The result needs something this SDK version cannot read
    public const UNSUPPORTED = "UNSUPPORTED";

    public static function of(bool $targeted): string
    {
        return $targeted ? self::TARGETED : self::NOT_TARGETED;
    }

    /** Only a targeted result is a match: an unsupported one is not. */
    public static function isTargeted(string $result): bool
    {
        return $result === self::TARGETED;
    }

    /**
     * Applies `isInclude: false`. An unsupported result is kept: what cannot be evaluated must not become a match.
     */
    public static function inverted(string $result): string
    {
        switch ($result) {
            case self::TARGETED:
                return self::NOT_TARGETED;
            case self::NOT_TARGETED:
                return self::TARGETED;
            default:
                return self::UNSUPPORTED;
        }
    }
}
