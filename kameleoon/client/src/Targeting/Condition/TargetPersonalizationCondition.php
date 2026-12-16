<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use Kameleoon\Helpers\JsonHelper;
use Kameleoon\Targeting\TargetingData;
use Kameleoon\Targeting\TargetingResult;

final class TargetPersonalizationCondition extends VisitorScopeCondition
{
    const TYPE = "TARGET_PERSONALIZATION";

    private int $personalizationId;

    public function __construct(object $json)
    {
        parent::__construct($json, VisitorScopeCondition::VISIT_SCOPE_CURRENT_VISIT);
        $this->personalizationId = JsonHelper::getUInt($json, "personalizationId");
    }

    public function check(TargetingData $data): string
    {
        $personalization = $data->getVisitor()->getPersonalizations()[$this->personalizationId] ?? null;
        if ($personalization === null) {
            return TargetingResult::NOT_TARGETED;
        }
        $threshold = $this->getAssignmentThresholdMillis($data);
        return TargetingResult::of($personalization->getAssignmentDateMillis() >= $threshold);
    }
}
