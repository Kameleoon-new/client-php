<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use Kameleoon\Data\OperatingSystem;
use Kameleoon\Helpers\JsonHelper;
use Kameleoon\Targeting\TargetingData;
use Kameleoon\Targeting\TargetingResult;

final class OperatingSystemCondition implements TargetingCondition
{
    const TYPE = "OPERATING_SYSTEM";

    // null for an operating system which the SDK does not know: no visitor has it, so it does not match
    private ?int $osType;

    public function __construct(object $json)
    {
        $this->osType = self::parseOsType(JsonHelper::getString($json, "os"));
    }

    private static function parseOsType(string $raw): ?int
    {
        return OperatingSystem::$typeIndices[$raw] ?? null;
    }

    public function check(TargetingData $data): string
    {
        $os = $data->getVisitor()->getOperatingSystem();
        if ($os === null) {
            return TargetingResult::NOT_TARGETED;
        }
        return TargetingResult::of(($this->osType !== null) && ($os->getType() === $this->osType));
    }
}
