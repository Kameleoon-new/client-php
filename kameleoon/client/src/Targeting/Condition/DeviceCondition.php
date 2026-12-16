<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use Kameleoon\Data\Device;
use Kameleoon\Helpers\JsonHelper;
use Kameleoon\Targeting\TargetingData;
use Kameleoon\Targeting\TargetingResult;

final class DeviceCondition implements TargetingCondition
{
    const TYPE = "DEVICE_TYPE";

    private const DEVICE_TYPES = [Device::PHONE => true, Device::TABLET => true, Device::DESKTOP => true];

    // null for a device which the SDK does not know: no visitor has it, so it does not match
    private ?string $deviceType;

    public function __construct(object $json)
    {
        $this->deviceType = self::parseDeviceType(JsonHelper::getString($json, "device"));
    }

    private static function parseDeviceType(string $raw): ?string
    {
        return isset(self::DEVICE_TYPES[$raw]) ? $raw : null;
    }

    public function check(TargetingData $data): string
    {
        $device = $data->getVisitor()->getDevice();
        if ($device === null) {
            return TargetingResult::NOT_TARGETED;
        }
        return TargetingResult::of(($this->deviceType !== null) && ($device->getType() === $this->deviceType));
    }
}
