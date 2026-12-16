<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use InvalidArgumentException;
use Kameleoon\Data\VisitorVisits;
use Kameleoon\Helpers\JsonHelper;
use Kameleoon\Targeting\TargetingData;
use Kameleoon\Targeting\TargetingResult;

final class VisitorNewReturnCondition implements TargetingCondition
{
    const TYPE = "NEW_VISITORS";

    const VISITOR_TYPE_NEW = "NEW";
    const VISITOR_TYPE_RETURN = "RETURNING";

    private string $visitorType;

    /**
     * @throws InvalidArgumentException if the visitor type is unknown
     */
    public function __construct(object $json)
    {
        $this->visitorType = JsonHelper::getString($json, "visitorType");
        if (($this->visitorType !== self::VISITOR_TYPE_NEW) && ($this->visitorType !== self::VISITOR_TYPE_RETURN)) {
            throw new InvalidArgumentException("Unknown visitor type: '$this->visitorType'");
        }
    }

    public function check(TargetingData $data): string
    {
        $visitCount =
            count(VisitorVisits::getVisitorVisits($data->getVisitor()->getVisitorVisits())->getPrevVisits());
        $targeting = ($this->visitorType === self::VISITOR_TYPE_NEW) ? ($visitCount === 0) : ($visitCount > 0);
        return TargetingResult::of($targeting);
    }
}
