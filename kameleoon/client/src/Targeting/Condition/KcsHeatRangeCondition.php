<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use Kameleoon\Helpers\JsonHelper;
use Kameleoon\Targeting\TargetingData;
use Kameleoon\Targeting\TargetingResult;

final class KcsHeatRangeCondition implements TargetingCondition
{
    const TYPE = "HEAT_SLICE";

    private int $goalId;
    private int $keyMomentId;
    private float $lowerBound;
    private float $upperBound;

    public function __construct(object $json)
    {
        $this->goalId = JsonHelper::getUInt($json, "goalId");
        $this->keyMomentId = JsonHelper::getUInt($json, "keyMomentId");
        $this->lowerBound = JsonHelper::getDouble($json, "lowerBound");
        $this->upperBound = JsonHelper::getDouble($json, "upperBound");
    }

    public function check(TargetingData $data): string
    {
        $kcsHeat = $data->getVisitor()->getKcsHeat();
        if ($kcsHeat === null) {
            return TargetingResult::NOT_TARGETED;
        }
        $goalScores = $kcsHeat->getValues()[$this->keyMomentId] ?? null;
        $score = is_array($goalScores) ? ($goalScores[$this->goalId] ?? null) : null;
        return TargetingResult::of(
            (is_float($score) || is_int($score)) && ($score >= $this->lowerBound) && ($score <= $this->upperBound)
        );
    }
}
