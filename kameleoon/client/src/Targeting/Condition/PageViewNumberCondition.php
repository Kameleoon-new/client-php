<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use Kameleoon\Helpers\JsonHelper;
use Kameleoon\Targeting\TargetingData;
use Kameleoon\Targeting\TargetingResult;

final class PageViewNumberCondition extends NumberCondition
{
    const TYPE = "PAGE_VIEWS";

    public function __construct(object $json)
    {
        parent::__construct($json, JsonHelper::getUInt($json, "pageCount"));
    }

    public function check(TargetingData $data): string
    {
        $count = 0;
        foreach ($data->getVisitor()->getPageViewVisits() as $pageViewVisit) {
            $count += $pageViewVisit->getCount();
        }
        return TargetingResult::of($this->checkTargeting($count));
    }
}
