<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use Kameleoon\Data\VisitorVisits;
use Kameleoon\Helpers\JsonHelper;
use Kameleoon\Targeting\TargetingData;
use Kameleoon\Targeting\TargetingResult;

final class VisitNumberTotalCondition extends NumberCondition
{
    const TYPE = "VISITS";

    public function __construct(object $json)
    {
        parent::__construct($json, JsonHelper::getUInt($json, "visitCount"));
    }

    public function check(TargetingData $data): string
    {
        // +1 for the current visit
        $prevVisits = VisitorVisits::getVisitorVisits($data->getVisitor()->getVisitorVisits())->getPrevVisits();
        return TargetingResult::of($this->checkTargeting(count($prevVisits) + 1));
    }
}
