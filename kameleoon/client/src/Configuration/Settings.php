<?php

declare(strict_types=1);

namespace Kameleoon\Configuration;

use Kameleoon\Logging\KameleoonLogger;
use stdClass;

class Settings
{
    const CONSENT_POLICY_REQUIRED = "REQUIRED";
    const CONSENT_POLICY_NOT_REQUIRED = "NOT_REQUIRED";
    const PARTIALLY_BLOCKED_BY_CONSENT = "PARTIALLY_BLOCK";
    const COMPLETELY_BLOCKED_BY_CONSENT = "FULLY_BLOCK";
    // Also sent by the service: it is handled as a partial block
    private const DO_NOT_BLOCK_BY_CONSENT = "DO_NOT_BLOCK";

    private bool $consentRequired;
    private bool $isCompletelyBlockedByConsent;
    private string $dataApiHost;
    private string $accessTokenHost;

    public function __construct(object $json)
    {
        $settings = $json->configuration ?? null;
        if (!is_object($settings)) {
            // Each field is missing then, so each one gets its default value
            KameleoonLogger::error("Configuration object is missing in the data file: the defaults are used");
            $settings = new stdClass();
        }
        $this->consentRequired =
            self::isConsentRequiredByPolicy(self::stringOrEmpty($settings->consentPolicy ?? null));
        $this->isCompletelyBlockedByConsent =
            self::isCompletelyBlockedByBehavior(self::stringOrEmpty($settings->consentOptOutBehavior ?? null));
        $this->dataApiHost = self::stringOrEmpty($settings->dataApiHost ?? null);
        $this->accessTokenHost = self::stringOrEmpty($settings->accessTokenHost ?? null);
    }

    // A missing field, null and a value which is not a string are read as an empty value
    private static function stringOrEmpty($raw): string
    {
        return is_string($raw) ? $raw : "";
    }

    // The values are compared as they are, without changing the letter case.
    // An empty or unknown value is replaced by the default one with a warning

    private static function isConsentRequiredByPolicy(string $consentPolicy): bool
    {
        switch ($consentPolicy) {
            case self::CONSENT_POLICY_REQUIRED:
                return true;
            case self::CONSENT_POLICY_NOT_REQUIRED:
                return false;
            default:
                // A missing or unknown policy must not turn tracking on without consent
                KameleoonLogger::warning(
                    "Unexpected consentPolicy '%s': %s is used",
                    $consentPolicy,
                    self::CONSENT_POLICY_REQUIRED
                );
                return true;
        }
    }

    private static function isCompletelyBlockedByBehavior(string $consentOptOutBehavior): bool
    {
        switch ($consentOptOutBehavior) {
            case self::COMPLETELY_BLOCKED_BY_CONSENT:
                return true;
            case self::PARTIALLY_BLOCKED_BY_CONSENT:
            case self::DO_NOT_BLOCK_BY_CONSENT:
                return false;
            default:
                // A missing or unknown behavior must not let through what the visitor may have opted out of
                KameleoonLogger::warning(
                    "Unexpected consentOptOutBehavior '%s': %s is used",
                    $consentOptOutBehavior,
                    self::COMPLETELY_BLOCKED_BY_CONSENT
                );
                return true;
        }
    }

    public function isConsentRequired(): bool
    {
        return $this->consentRequired;
    }

    public function isCompletelyBlockedByConsent(): bool
    {
        return $this->isCompletelyBlockedByConsent;
    }

    public function getDataApiHost(): string
    {
        return $this->dataApiHost;
    }

    public function getAccessTokenHost(): string
    {
        return $this->accessTokenHost;
    }

    public function __toString(): string
    {
        return sprintf(
            "Settings{consentRequired:%s,dataApiHost:'%s',accessTokenHost:'%s'}",
            $this->consentRequired ? "true" : "false",
            $this->dataApiHost,
            $this->accessTokenHost,
        );
    }
}
