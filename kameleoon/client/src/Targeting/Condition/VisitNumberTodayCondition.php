<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use Kameleoon\Data\VisitorVisits;
use Kameleoon\Helpers\JsonHelper;
use Kameleoon\Helpers\TimeHelper;
use Kameleoon\Targeting\TargetingData;
use Kameleoon\Targeting\TargetingResult;

final class VisitNumberTodayCondition extends NumberCondition
{
    const TYPE = "SAME_DAY_VISITS";

    public function __construct(object $json)
    {
        parent::__construct($json, JsonHelper::getUInt($json, "visitCount"));
    }

    public function check(TargetingData $data): string
    {
        $startOfDay = TimeHelper::todayStartInMilliseconds();
        $prevVisits = VisitorVisits::getVisitorVisits($data->getVisitor()->getVisitorVisits())->getPrevVisits();
        $numberOfVisitsToday = 0;
        while (
            ($numberOfVisitsToday < count($prevVisits))
            && ($prevVisits[$numberOfVisitsToday]->getTimeStarted() >= $startOfDay)
        ) {
            $numberOfVisitsToday++;
        }
        if ($data->getVisitor()->getTimeStarted() >= $startOfDay) {
            $numberOfVisitsToday++;
        }
        return TargetingResult::of($this->checkTargeting($numberOfVisitsToday));
    }
}
