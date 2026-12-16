<?php

declare(strict_types=1);

namespace Kameleoon\Targeting;

use Kameleoon\Configuration\DataFile;
use Kameleoon\Configuration\Rule;

/**
 * A check is made against the data file which is given to it, the one the rule or the segment is taken from: it is
 * not read again during the check, so a check never mixes two configurations.
 */
interface TargetingManager
{
    /**
     * Checks if the visitor is targeted by the rule. A rule without a segment targets every visitor, and a rule
     * whose segment is not in the data file targets no visitor.
     */
    public function checkRuleTargeting(DataFile $dataFile, string $visitorCode, Rule $rule): bool;

    /**
     * Checks if the visitor is in the segment, without a rule, as in audience tracking.
     */
    public function checkSegmentTargeting(
        DataFile $dataFile,
        string $visitorCode,
        TargetingSegment $targetingSegment
    ): bool;
}
