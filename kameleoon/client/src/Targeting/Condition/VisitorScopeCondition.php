<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use Kameleoon\Data\VisitorVisits;
use Kameleoon\Helpers\JsonHelper;
use Kameleoon\Targeting\TargetingData;

/** A condition which takes into account only a part of the visits of a visitor. */
abstract class VisitorScopeCondition implements TargetingCondition
{
    public const VISIT_SCOPE_CURRENT_VISIT = "CURRENT_VISIT";
    public const VISIT_SCOPE_VISITOR = "VISITOR";

    private const MIN_VISITOR_COUNT = 2; // cur (1) + prev visits (1)
    private const MAX_VISITOR_COUNT = 25;

    private string $visitScope;
    private int $visitCount;

    protected function __construct(object $json, string $defaultVisitScope)
    {
        $this->visitScope = self::parseVisitScope(JsonHelper::optString($json, "visitScope"), $defaultVisitScope);
        $this->visitCount = JsonHelper::optUInt($json, "visitCount") ?? self::MAX_VISITOR_COUNT;
    }

    public function getVisitScope(): string
    {
        return $this->visitScope;
    }

    public function getVisitCount(): int
    {
        return $this->visitCount;
    }

    protected function getAssignmentThresholdMillis(TargetingData $data): int
    {
        return $this->getAssignmentThresholdMillisOfVisits($data->getVisitor()->getVisitorVisits());
    }

    protected function getAssignmentThresholdMillisOfVisits(?VisitorVisits $visitorVisits): int
    {
        if ($visitorVisits === null) {
            return 0;
        }
        $prevVisits = $visitorVisits->getPrevVisits();
        if (
            ($this->visitScope === self::VISIT_SCOPE_CURRENT_VISIT)
            || ($this->visitCount < self::MIN_VISITOR_COUNT)
            || empty($prevVisits)
        ) {
            return $visitorVisits->getTimeStarted();
        }
        $visitIndex = min($this->visitCount - self::MIN_VISITOR_COUNT, count($prevVisits) - 1);
        return $prevVisits[$visitIndex]->getTimeStarted();
    }

    private static function parseVisitScope(?string $value, string $defaultVisitScope): string
    {
        switch ($value) {
            case self::VISIT_SCOPE_CURRENT_VISIT:
                return self::VISIT_SCOPE_CURRENT_VISIT;
            case self::VISIT_SCOPE_VISITOR:
                return self::VISIT_SCOPE_VISITOR;
            default:
                return $defaultVisitScope;
        }
    }
}
