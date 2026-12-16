<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use InvalidArgumentException;
use Kameleoon\Helpers\JsonHelper;
use Kameleoon\Targeting\TargetingData;
use Kameleoon\Targeting\TargetingResult;

final class TargetExperimentCondition extends VisitorScopeCondition
{
    const TYPE = "TARGET_EXPERIMENT";

    private const VARIATION_MATCH_TYPE_ANY = "ANY";
    private const VARIATION_MATCH_TYPE_EXACT = "EXACT";

    private int $experimentId;
    // null if any variation of the experiment matches
    private ?int $variationId;

    /**
     * @throws InvalidArgumentException if the variation match type is unknown, or it needs a variation which the
     *         condition does not have
     */
    public function __construct(object $json)
    {
        parent::__construct($json, VisitorScopeCondition::VISIT_SCOPE_CURRENT_VISIT);
        $this->experimentId = JsonHelper::getUInt($json, "experimentId");
        $rawVariationId = JsonHelper::optUInt($json, "variationId");
        $variationMatchType = JsonHelper::getString($json, "variationMatchType");
        switch ($variationMatchType) {
            case self::VARIATION_MATCH_TYPE_ANY:
                $this->variationId = null;
                break;
            case self::VARIATION_MATCH_TYPE_EXACT:
                if ($rawVariationId === null) {
                    throw new InvalidArgumentException("An exact variation match needs a variation");
                }
                $this->variationId = $rawVariationId;
                break;
            default:
                throw new InvalidArgumentException("Unknown variation match type: '$variationMatchType'");
        }
    }

    public function check(TargetingData $data): string
    {
        $variation = $data->getVisitor()->getAssignedVariations()[$this->experimentId] ?? null;
        if (
            ($variation === null)
            || ($variation->getAssignmentDateMillis() < $this->getAssignmentThresholdMillis($data))
        ) {
            return TargetingResult::NOT_TARGETED;
        }
        return TargetingResult::of(
            ($this->variationId === null) || ($variation->getVariationId() === $this->variationId)
        );
    }
}
