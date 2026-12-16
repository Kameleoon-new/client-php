<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use Kameleoon\Helpers\JsonHelper;
use Kameleoon\Targeting\TargetingData;
use Kameleoon\Targeting\TargetingResult;

final class GeolocationCondition implements TargetingCondition
{
    const TYPE = "GEOLOCATION";

    private string $country;
    private ?string $region;
    private ?string $city;

    public function __construct(object $json)
    {
        $this->country = JsonHelper::getString($json, "country");
        $this->region = JsonHelper::optString($json, "region");
        $this->city = JsonHelper::optString($json, "city");
    }

    public function check(TargetingData $data): string
    {
        $geolocation = $data->getVisitor()->getGeolocation();
        if ($geolocation === null) {
            return TargetingResult::NOT_TARGETED;
        }
        $targeting = (strcasecmp($this->country, $geolocation->getCountry()) === 0) &&
            (($this->region === null) || (strcasecmp($this->region, $geolocation->getRegion() ?? "") === 0)) &&
            (($this->city === null) || (strcasecmp($this->city, $geolocation->getCity() ?? "") === 0));
        return TargetingResult::of($targeting);
    }
}
