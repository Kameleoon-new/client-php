<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use Kameleoon\Data\Browser;
use Kameleoon\Helpers\JsonHelper;
use Kameleoon\Helpers\SemVersion;
use Kameleoon\Logging\KameleoonLogger;
use Kameleoon\Targeting\TargetingData;
use Kameleoon\Targeting\TargetingResult;

final class BrowserCondition implements TargetingCondition
{
    const TYPE = "BROWSER";

    const CHROME = "CHROME";
    const INTERNET_EXPLORER = "IE";
    const FIREFOX = "FIREFOX";
    const SAFARI = "SAFARI";
    const OPERA = "OPERA";

    // null for a browser which the SDK does not know: no visitor has it, so it does not match
    private ?int $browserType;
    private bool $hasVersion;
    // null if the version is invalid: it is an error only if the versions are compared
    private ?float $version;
    // The operator matters only with a version
    private string $versionMatchType;

    public function __construct(object $json)
    {
        $this->browserType = self::browserTypeFromBrowser(JsonHelper::getString($json, "browser"));
        $rawVersion = JsonHelper::optString($json, "version");
        $rawVersionMatchType = JsonHelper::optString($json, "versionMatchType");
        $this->hasVersion = $rawVersion !== null;
        if ($this->hasVersion) {
            $this->version = SemVersion::parseFloatVersion($rawVersion);
            $this->versionMatchType = TargetingOperator::comparisonFromString($rawVersionMatchType);
        } else {
            $this->version = null;
            $this->versionMatchType = TargetingOperator::UNKNOWN;
        }
    }

    public function check(TargetingData $data): string
    {
        $browser = $data->getVisitor()->getBrowser();
        if (
            ($browser === null) || ($this->browserType === null)
            || ($browser->getBrowserType() != $this->browserType)
        ) {
            return TargetingResult::NOT_TARGETED;
        }
        if (!$this->hasVersion) {
            return TargetingResult::TARGETED;
        }
        $browserVersion = $browser->getVersion();
        // A browser without a version does not match any version
        if (is_nan($browserVersion)) {
            return TargetingResult::NOT_TARGETED;
        }
        if ($this->version === null) {
            return TargetingResult::UNSUPPORTED;
        }
        return TargetingResult::of(
            TargetingOperator::compare($this->versionMatchType, $browserVersion, $this->version)
        );
    }

    private static function browserTypeFromBrowser(string $browserType): ?int
    {
        $name = ($browserType === self::INTERNET_EXPLORER) ? "INTERNET_EXPLORER" : $browserType;
        $type = Browser::$browsers[$name] ?? null;
        if ($type === null) {
            KameleoonLogger::warning("Unexpected browser type: '%s'", $browserType);
        }
        return $type;
    }
}
