<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use Kameleoon\Configuration\Rule;
use Kameleoon\Helpers\JsonHelper;
use Kameleoon\Logging\KameleoonLogger;
use Kameleoon\Targeting\TargetingData;
use Kameleoon\Targeting\TargetingResult;

final class TargetFeatureFlagCondition extends VisitorScopeCondition
{
    const TYPE = "TARGET_FEATURE_FLAG";

    private int $featureFlagId;
    // null if any variation matches
    private ?string $variationKey;
    // null if any rule of the feature flag matches
    private ?int $ruleId;

    public function __construct(object $json)
    {
        parent::__construct($json, VisitorScopeCondition::VISIT_SCOPE_CURRENT_VISIT);
        $this->featureFlagId = JsonHelper::getUInt($json, "featureFlagId");
        $this->variationKey = JsonHelper::optString($json, "variationKey");
        $this->ruleId = JsonHelper::optUInt($json, "ruleId");
    }

    private function checkRule(TargetingData $data, Rule $rule): bool
    {
        if (($this->ruleId !== null) && ($this->ruleId !== $rule->id)) {
            return false;
        }
        $variation = $data->getVisitor()->getAssignedVariations()[$rule->experiment->id] ?? null;
        if (
            ($variation === null)
            || ($variation->getAssignmentDateMillis() < $this->getAssignmentThresholdMillis($data))
        ) {
            return false;
        }
        if ($this->variationKey === null) {
            return true;
        }
        $varByExp = $rule->experiment->getVariationById($variation->getVariationId());
        return ($varByExp !== null) && ($this->variationKey === $varByExp->variationKey);
    }

    public function check(TargetingData $data): string
    {
        // A visitor without assigned variations is not targeted, whatever the feature flag is
        if (empty($data->getVisitor()->getAssignedVariations())) {
            return TargetingResult::NOT_TARGETED;
        }
        $featureFlag = $data->getDataFile()->getFeatureFlagById($this->featureFlagId);
        if ($featureFlag === null) {
            // The feature flag is needed to know the result
            KameleoonLogger::error(
                "Feature flag %s of a target feature flag condition is not in the data file",
                $this->featureFlagId
            );
            return TargetingResult::UNSUPPORTED;
        }
        foreach ($featureFlag->rules as $rule) {
            if ($this->checkRule($data, $rule)) {
                return TargetingResult::TARGETED;
            }
        }
        return TargetingResult::NOT_TARGETED;
    }
}
