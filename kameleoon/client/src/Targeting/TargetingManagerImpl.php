<?php

declare(strict_types=1);

namespace Kameleoon\Targeting;

use Kameleoon\Configuration\DataFile;
use Kameleoon\Configuration\Rule;
use Kameleoon\Data\Manager\VisitorImpl;
use Kameleoon\Data\Manager\VisitorManager;
use Kameleoon\Helpers\SdkVersion;
use Kameleoon\Helpers\SemVersion;
use Kameleoon\Logging\KameleoonLogger;

class TargetingManagerImpl implements TargetingManager
{
    private VisitorManager $visitorManager;
    private string $sdkName;
    // null if the version of the SDK could not be read
    private ?SemVersion $sdkVersion;

    /**
     * @param ?string $sdkName the name of this SDK if it is null; the version is given only with a name
     */
    public function __construct(VisitorManager $visitorManager, ?string $sdkName = null, ?SemVersion $sdkVersion = null)
    {
        $this->visitorManager = $visitorManager;
        if ($sdkName === null) {
            $this->sdkName = SdkVersion::getName();
            $this->sdkVersion = SemVersion::fromString(SdkVersion::getVersion());
        } else {
            $this->sdkName = $sdkName;
            $this->sdkVersion = $sdkVersion;
        }
    }

    public function checkRuleTargeting(DataFile $dataFile, string $visitorCode, Rule $rule): bool
    {
        KameleoonLogger::debug(
            "CALL: TargetingManager->checkRuleTargeting(dataFile, visitorCode: '%s', rule: %s)",
            $visitorCode,
            $rule
        );
        $segmentId = $rule->segmentId;
        if ($segmentId === null) {
            $targeting = true;
        } else {
            $targetingSegment = $dataFile->getSegments()[$segmentId] ?? null;
            if ($targetingSegment === null) {
                // The rule has a filter which is not in the data file, so it cannot target anyone
                KameleoonLogger::error(
                    "Segment %s of the rule %s is not in the data file, the rule is not targeted",
                    $segmentId,
                    $rule->id
                );
                $targeting = false;
            } else {
                // Assigned variations are stored by experiment id, so the campaign is the experiment of the rule
                $targeting = $this->checkSegment($dataFile, $visitorCode, $rule->experiment->id, $targetingSegment);
            }
        }
        KameleoonLogger::debug(
            "RETURN: TargetingManager->checkRuleTargeting(dataFile, visitorCode: '%s', rule: %s) -> (targeted: %s)",
            $visitorCode,
            $rule,
            $targeting
        );
        return $targeting;
    }

    public function checkSegmentTargeting(
        DataFile $dataFile,
        string $visitorCode,
        TargetingSegment $targetingSegment
    ): bool {
        KameleoonLogger::debug(
            "CALL: TargetingManager->checkSegmentTargeting(dataFile, visitorCode: '%s', targetingSegment: %s)",
            $visitorCode,
            $targetingSegment
        );
        $targeting = $this->checkSegment($dataFile, $visitorCode, null, $targetingSegment);
        KameleoonLogger::debug(
            "RETURN: TargetingManager->checkSegmentTargeting(dataFile, visitorCode: '%s', targetingSegment: %s)" .
                " -> (targeted: %s)",
            $visitorCode,
            $targetingSegment,
            $targeting
        );
        return $targeting;
    }

    private function checkSegment(
        DataFile $dataFile,
        string $visitorCode,
        ?int $campaignId,
        TargetingSegment $targetingSegment
    ): bool {
        // A visitor without data is an empty visitor
        $visitor = $this->visitorManager->getVisitor($visitorCode) ?? new VisitorImpl();
        $data = new TargetingData(
            $dataFile,
            $visitorCode,
            $visitor,
            $campaignId,
            $this->sdkName,
            $this->sdkVersion
        );
        // An unsupported result is not a match
        $targeting = TargetingResult::isTargeted($targetingSegment->getTargetingTree()->check($data));
        if ($targeting) {
            KameleoonLogger::info("Visitor '%s' has been targeted for %s", $visitorCode, $targetingSegment);
        }
        return $targeting;
    }
}
