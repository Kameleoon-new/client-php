<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use Kameleoon\Helpers\JsonHelper;
use Kameleoon\Targeting\TargetingData;

final class PageTitleCondition extends StringValueCondition
{
    const TYPE = "PAGE_TITLE";

    public function __construct(object $json)
    {
        parent::__construct($json, JsonHelper::getString($json, "title"));
    }

    public function check(TargetingData $data): string
    {
        $latest = null;
        foreach ($data->getVisitor()->getPageViewVisits() as $visit) {
            if (($latest === null) || ($visit->getLastTimestamp() > $latest->getLastTimestamp())) {
                $latest = $visit;
            }
        }
        $title = ($latest !== null) ? $latest->getPageView()->getTitle() : null;
        return $this->checkTargeting($title);
    }
}
