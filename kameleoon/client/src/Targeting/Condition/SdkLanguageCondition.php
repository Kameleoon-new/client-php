<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use Kameleoon\Helpers\JsonHelper;
use Kameleoon\Helpers\SemVersion;
use Kameleoon\Targeting\TargetingData;
use Kameleoon\Targeting\TargetingResult;

final class SdkLanguageCondition implements TargetingCondition
{
    const TYPE = "SDK_LANGUAGE";

    private string $sdkLanguage;
    private bool $hasVersion;
    // null if the version is invalid: it is an error only if the versions are compared
    private ?SemVersion $sdkVersion;
    // The operator matters only with a version
    private string $versionMatchType;

    public function __construct(object $json)
    {
        $this->sdkLanguage = JsonHelper::getString($json, "sdkLanguage");
        $rawVersion = JsonHelper::optString($json, "version");
        $rawVersionMatchType = JsonHelper::optString($json, "versionMatchType");
        $this->hasVersion = $rawVersion !== null;
        if ($this->hasVersion) {
            $this->sdkVersion = SemVersion::tryParse($rawVersion);
            $this->versionMatchType = TargetingOperator::comparisonFromString($rawVersionMatchType);
        } else {
            $this->sdkVersion = null;
            $this->versionMatchType = TargetingOperator::UNKNOWN;
        }
    }

    public function check(TargetingData $data): string
    {
        if ($this->sdkLanguage !== $data->getSdkName()) {
            return TargetingResult::NOT_TARGETED;
        }
        if (!$this->hasVersion) {
            return TargetingResult::TARGETED;
        }
        // An SDK whose version could not be read does not match any version
        $version = $data->getSdkVersion();
        if ($version === null) {
            return TargetingResult::NOT_TARGETED;
        }
        if ($this->sdkVersion === null) {
            return TargetingResult::UNSUPPORTED;
        }
        // The sign of comparing the versions is compared with zero
        return TargetingResult::of(
            TargetingOperator::compare($this->versionMatchType, $version->compareTo($this->sdkVersion), 0)
        );
    }
}
