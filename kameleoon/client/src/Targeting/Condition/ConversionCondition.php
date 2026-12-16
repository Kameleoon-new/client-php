<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use Kameleoon\Helpers\JsonHelper;
use Kameleoon\Targeting\TargetingData;
use Kameleoon\Targeting\TargetingResult;

final class ConversionCondition extends VisitorScopeCondition
{
    const TYPE = "CONVERSIONS";

    // null if a conversion of any goal matches
    private ?int $goalId;

    public function __construct(object $json)
    {
        parent::__construct($json, VisitorScopeCondition::VISIT_SCOPE_VISITOR);
        $this->goalId = JsonHelper::optUInt($json, "goalId");
    }

    public function check(TargetingData $data): string
    {
        $threshold = $this->getAssignmentThresholdMillis($data);
        foreach ($data->getVisitor()->getConversions() as $conversion) {
            if (
                (($this->goalId === null) || ($this->goalId === $conversion->getGoalId()))
                && ($conversion->getAssignmentDateMillis() >= $threshold)
            ) {
                return TargetingResult::TARGETED;
            }
        }
        return TargetingResult::NOT_TARGETED;
    }
}
