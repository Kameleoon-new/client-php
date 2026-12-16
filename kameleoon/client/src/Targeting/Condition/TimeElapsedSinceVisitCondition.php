<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use Kameleoon\Helpers\JsonHelper;
use Kameleoon\Helpers\TimeHelper;
use Kameleoon\Targeting\TargetingData;
use Kameleoon\Targeting\TargetingResult;

final class TimeElapsedSinceVisitCondition extends NumberCondition
{
    const FIRST_VISIT_TYPE = "FIRST_VISIT";
    const LAST_VISIT_TYPE = "LAST_VISIT";

    private bool $isFirstVisit;

    public function __construct(bool $isFirstVisit, object $json)
    {
        parent::__construct($json, JsonHelper::getULong($json, "countInMillis"));
        $this->isFirstVisit = $isFirstVisit;
    }

    public function check(TargetingData $data): string
    {
        $visitorVisits = $data->getVisitor()->getVisitorVisits();
        if ($visitorVisits === null) {
            return TargetingResult::NOT_TARGETED;
        }
        $prevVisits = $visitorVisits->getPrevVisits();
        $prevVisitCount = count($prevVisits);
        if ($prevVisitCount === 0) {
            return TargetingResult::NOT_TARGETED;
        }
        $now = TimeHelper::nowInMilliseconds();
        $visit = $prevVisits[$this->isFirstVisit ? $prevVisitCount - 1 : 0];
        $millisSinceVisit = max(0, $now - $visit->getTimeStarted());
        return TargetingResult::of($this->checkTargeting($millisSinceVisit));
    }
}
