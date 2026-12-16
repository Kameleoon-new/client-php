<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use Kameleoon\Helpers\JsonHelper;
use Kameleoon\Helpers\SemVersion;
use Kameleoon\Targeting\TargetingData;
use Kameleoon\Targeting\TargetingResult;

final class VersionCondition implements TargetingCondition
{
    const TYPE = "APPLICATION_VERSION";

    // null if the version is invalid: it is an error only if the versions are compared
    private ?SemVersion $version;
    private string $versionMatchType;

    public function __construct(object $json)
    {
        $this->version = SemVersion::tryParse(JsonHelper::getString($json, "version"));
        $this->versionMatchType =
            TargetingOperator::comparisonFromString(JsonHelper::getString($json, "versionMatchType"));
    }

    public function check(TargetingData $data): string
    {
        $applicationVersion = $data->getVisitor()->getApplicationVersion();
        // An application version which cannot be read is the same as no application version
        $appVersion = ($applicationVersion !== null)
            ? SemVersion::fromString($applicationVersion->getVersion()) : null;
        if ($appVersion === null) {
            return TargetingResult::NOT_TARGETED;
        }
        if ($this->version === null) {
            return TargetingResult::UNSUPPORTED;
        }
        // The sign of comparing the versions is compared with zero
        return TargetingResult::of(
            TargetingOperator::compare($this->versionMatchType, $appVersion->compareTo($this->version), 0)
        );
    }
}
