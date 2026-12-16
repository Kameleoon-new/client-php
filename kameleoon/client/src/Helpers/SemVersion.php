<?php

declare(strict_types=1);

namespace Kameleoon\Helpers;

use Kameleoon\Logging\KameleoonLogger;

class SemVersion
{
    private const NON_EXISTENT_IDENTIFIER = -1;
    // A part of a version is a signed 32-bit integer, as in the other SDKs
    private const MAX_PART = 0x7FFFFFFF;

    public int $major;
    public int $minor;
    public int $patch;

    public function __construct(
        int $major = self::NON_EXISTENT_IDENTIFIER,
        int $minor = self::NON_EXISTENT_IDENTIFIER,
        int $patch = self::NON_EXISTENT_IDENTIFIER
    ) {
        $this->major = $major;
        $this->minor = $minor;
        $this->patch = $patch;
    }

    /**
     * Compares this version to another SemVersion.
     * Returns < 0 if lower, 0 if equal, > 0 if higher.
     */
    public function compareTo(SemVersion $v): int
    {
        if ($this->major !== $v->major) {
            return $this->major <=> $v->major;
        }

        if ($this->minor !== $v->minor) {
            return $this->minor <=> $v->minor;
        }

        return $this->patch <=> $v->patch;
    }

    public function toFloat(): float
    {
        // Force dot as decimal separator
        return (float) sprintf('%d.%d', $this->major, $this->minor);
    }

    /**
     * Parses a version as the float `major.minor`: a missing minor is 0, the patch and a suffix are ignored.
     * The minor is read as it is written, so "90.01" is 90.01.
     *
     * @return ?float parsed version or `null` if the string is invalid
     */
    public static function parseFloatVersion(?string $versionString): ?float
    {
        if (self::tryParse($versionString) === null) {
            return null;
        }
        // A valid version starts with `major` or `major.minor`: the end of that part is the second dot or a suffix
        $hasDot = false;
        $end = 0;
        for ($length = strlen($versionString); $end < $length; $end++) {
            $c = $versionString[$end];
            if ($c === '.' && !$hasDot) {
                $hasDot = true;
            } elseif ($c < '0' || $c > '9') {
                break;
            }
        }
        return (float) substr($versionString, 0, $end);
    }

    /**
     * Parses `major[.minor[.patch]]`, ignoring a pre-release (-) or build (+) suffix. Logs an error if the version
     * is invalid.
     *
     * @return ?SemVersion parsed version or `null` if the string is invalid
     */
    public static function fromString(?string $versionString): ?SemVersion
    {
        $version = self::tryParse($versionString);
        if (($version === null) && ($versionString !== null)) {
            KameleoonLogger::error("Failed to parse version '%s'", $versionString);
        }
        return $version;
    }

    /**
     * Does the same as `fromString` without logging: an invalid version of a targeting condition is reported by the
     * targeting tree.
     */
    public static function tryParse(?string $versionString): ?SemVersion
    {
        if ($versionString === null) {
            return null;
        }
        $versions = [0, 0, 0];
        $index = 0;
        $hasDigits = false;
        $valid = true;
        // Single pass without splitting, stops at pre-release (-) or build (+) suffix
        for ($i = 0, $length = strlen($versionString); $i < $length; $i++) {
            $c = $versionString[$i];
            $digit = ord($c) - 48;
            if ($digit >= 0 && $digit <= 9 && $versions[$index] <= intdiv(self::MAX_PART - $digit, 10)) {
                $versions[$index] = $versions[$index] * 10 + $digit;
                $hasDigits = true;
            } elseif ($c === '.' && $hasDigits && $index < 2) {
                $index++;
                $hasDigits = false;
            } else {
                $valid = $c === '.' || $c === '-' || $c === '+';
                break;
            }
        }
        // Each parsed component must have at least one digit
        if (!$valid || !$hasDigits) {
            return null;
        }
        return new SemVersion($versions[0], $versions[1], $versions[2]);
    }
}
