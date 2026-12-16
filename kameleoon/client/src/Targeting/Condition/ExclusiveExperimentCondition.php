<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use InvalidArgumentException;
use Kameleoon\Data\Manager\Visitor;
use Kameleoon\Helpers\JsonHelper;
use Kameleoon\Targeting\TargetingData;
use Kameleoon\Targeting\TargetingResult;

final class ExclusiveExperimentCondition extends VisitorScopeCondition
{
    const TYPE = "EXCLUSIVE_EXPERIMENT";

    private const CAMPAIGN_TYPE_EXPERIMENT = "EXPERIMENT";
    private const CAMPAIGN_TYPE_PERSONALIZATION = "PERSONALIZATION";
    private const CAMPAIGN_TYPE_ANY = "ANY";

    private string $campaignType;

    /**
     * @throws InvalidArgumentException if the campaign type is unknown
     */
    public function __construct(object $json)
    {
        parent::__construct($json, VisitorScopeCondition::VISIT_SCOPE_VISITOR);
        // The names are case-sensitive
        $this->campaignType = JsonHelper::getString($json, "campaignType");
        switch ($this->campaignType) {
            case self::CAMPAIGN_TYPE_EXPERIMENT:
            case self::CAMPAIGN_TYPE_PERSONALIZATION:
            case self::CAMPAIGN_TYPE_ANY:
                break;
            default:
                throw new InvalidArgumentException("Unknown campaign type: '$this->campaignType'");
        }
    }

    private static function checkExperiment(int $experimentId, Visitor $visitor, int $threshold): bool
    {
        foreach ($visitor->getAssignedVariations() as $variation) {
            if (
                ($variation->getExperimentId() !== $experimentId)
                && ($variation->getAssignmentDateMillis() >= $threshold)
            ) {
                return false;
            }
        }
        return true;
    }

    private static function checkPersonalization(Visitor $visitor, int $threshold): bool
    {
        foreach ($visitor->getPersonalizations() as $personalization) {
            if ($personalization->getAssignmentDateMillis() >= $threshold) {
                return false;
            }
        }
        return true;
    }

    public function check(TargetingData $data): string
    {
        // Without a campaign, as in audience tracking, nothing can be exclusive to it
        $experimentId = $data->getCampaignId();
        if ($experimentId === null) {
            return TargetingResult::NOT_TARGETED;
        }
        $visitor = $data->getVisitor();
        $threshold = $this->getAssignmentThresholdMillis($data);
        switch ($this->campaignType) {
            case self::CAMPAIGN_TYPE_EXPERIMENT:
                $targeting = self::checkExperiment($experimentId, $visitor, $threshold);
                break;
            case self::CAMPAIGN_TYPE_PERSONALIZATION:
                $targeting = self::checkPersonalization($visitor, $threshold);
                break;
            default:
                $targeting = self::checkPersonalization($visitor, $threshold)
                    && self::checkExperiment($experimentId, $visitor, $threshold);
                break;
        }
        return TargetingResult::of($targeting);
    }
}
