<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use Kameleoon\Helpers\JsonHelper;
use Kameleoon\Targeting\TargetingData;

final class PageUrlCondition extends StringValueCondition
{
    const TYPE = "PAGE_URL";

    public function __construct(object $json)
    {
        parent::__construct($json, JsonHelper::getString($json, "url"));
    }

    public function check(TargetingData $data): string
    {
        $latest = null;
        foreach ($data->getVisitor()->getPageViewVisits() as $visit) {
            if (($latest === null) || ($visit->getLastTimestamp() > $latest->getLastTimestamp())) {
                $latest = $visit;
            }
        }
        $url = ($latest !== null) ? $latest->getPageView()->getUrl() : null;
        return $this->checkTargeting($url);
    }
}
