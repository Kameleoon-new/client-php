<?php

declare(strict_types=1);

namespace Kameleoon\Helpers;

use InvalidArgumentException;

// Imported so that they compile to type check opcodes instead of function calls
use function is_array;
use function is_bool;
use function is_float;
use function is_int;
use function is_string;

/**
 * Reads the fields of a decoded JSON object. The getters do not round, wrap or convert a value: a field of a wrong
 * JSON type is an error. In any field `null` is the same as a missing field.
 */
final class JsonHelper
{
    private const MAX_UINT = 0xFFFFFFFF;
    // 2^63 and 2^64: a JSON integer above `PHP_INT_MAX` is decoded as a float
    private const MIN_FLOAT_ULONG = 9223372036854775808.0;
    private const END_FLOAT_ULONG = 18446744073709551616.0;

    // The getters do not call each other: a data file parse reads hundreds of fields, and a nested call costs more
    // than the check itself. A helper is called only to build an error

    /** Checks that the key is present, with any value, `null` included. */
    public static function has(object $json, string $key): bool
    {
        return property_exists($json, $key);
    }

    /**
     * @throws InvalidArgumentException if the field is missing or is not a string
     */
    public static function getString(object $json, string $key): string
    {
        $value = $json->{$key} ?? null;
        if (is_string($value)) {
            return $value;
        }
        throw self::invalid($key, "a string", $value);
    }

    /**
     * Does the same as `getString`, but returns the fallback if the field is missing or null.
     *
     * @throws InvalidArgumentException if the field is not a string
     */
    public static function optString(object $json, string $key, ?string $fallback = null): ?string
    {
        $value = $json->{$key} ?? null;
        if (is_string($value)) {
            return $value;
        }
        if ($value === null) {
            return $fallback;
        }
        throw self::invalid($key, "a string", $value);
    }

    /**
     * @throws InvalidArgumentException if the field is not a Boolean
     */
    public static function optBoolean(object $json, string $key, bool $defaultValue): bool
    {
        $value = $json->{$key} ?? null;
        if (is_bool($value)) {
            return $value;
        }
        if ($value === null) {
            return $defaultValue;
        }
        throw self::invalid($key, "a Boolean", $value);
    }

    /**
     * Reads an unsigned 32-bit integer: an identifier or a count. It does not round, wrap, limit or accept a negative
     * number, so an identifier is compared as it is written.
     *
     * @throws InvalidArgumentException if the field is missing, is not a number, or the number is not an unsigned
     *         32-bit integer
     */
    public static function getUInt(object $json, string $key): int
    {
        $value = $json->{$key} ?? null;
        // A number with a fraction or an exponent is decoded as a float: it is not an integer, even if its value is
        // a whole one
        if (is_int($value) && ($value >= 0) && ($value <= self::MAX_UINT)) {
            return $value;
        }
        throw self::invalid($key, "an unsigned 32-bit integer", $value);
    }

    /**
     * Does the same as `getUInt`, but returns `null` if the field is missing or null.
     *
     * @throws InvalidArgumentException if the field is not an unsigned 32-bit integer
     */
    public static function optUInt(object $json, string $key): ?int
    {
        $value = $json->{$key} ?? null;
        if (is_int($value) && ($value >= 0) && ($value <= self::MAX_UINT)) {
            return $value;
        }
        if ($value === null) {
            return null;
        }
        throw self::invalid($key, "an unsigned 32-bit integer", $value);
    }

    /**
     * Reads an unsigned 64-bit integer: a time. A value above `PHP_INT_MAX` is limited to it: no time of the SDK
     * reaches it.
     *
     * @throws InvalidArgumentException if the field is missing, is not a number, or the number is not an unsigned
     *         64-bit integer
     */
    public static function getULong(object $json, string $key): int
    {
        $value = $json->{$key} ?? null;
        if (is_int($value) && ($value >= 0)) {
            return $value;
        }
        // An integer above `PHP_INT_MAX` cannot be told from a float of the same value after decoding
        if (is_float($value) && ($value >= self::MIN_FLOAT_ULONG) && ($value < self::END_FLOAT_ULONG)) {
            return PHP_INT_MAX;
        }
        throw self::invalid($key, "an unsigned 64-bit integer", $value);
    }

    /**
     * @throws InvalidArgumentException if the field is missing or is not a number
     */
    public static function getDouble(object $json, string $key): float
    {
        $value = $json->{$key} ?? null;
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }
        throw self::invalid($key, "a number", $value);
    }

    /**
     * Reads a JSON array of strings, numbers and Booleans as strings.
     *
     * @return ?array `null` if the string is not such an array, or it has anything but whitespace after the array
     */
    public static function readStrings(string $jsonArrayString): ?array
    {
        $arrayValues = json_decode($jsonArrayString);
        // A JSON object is decoded as an object, so only a JSON array is an array here
        if (!is_array($arrayValues)) {
            return null;
        }
        $result = [];
        foreach ($arrayValues as $value) {
            if (!is_string($value) && !is_int($value) && !is_float($value) && !is_bool($value)) {
                return null;
            }
            $result[] = StringHelper::strval($value);
        }
        return $result;
    }

    /**
     * @param mixed $value the value of the field: `null` if it is missing
     */
    private static function invalid(string $key, string $expected, $value): InvalidArgumentException
    {
        return ($value === null)
            ? new InvalidArgumentException("Field '$key' is missing")
            : new InvalidArgumentException("Field '$key' is not $expected: " . json_encode($value));
    }
}
