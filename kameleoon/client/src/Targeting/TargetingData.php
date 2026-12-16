<?php

declare(strict_types=1);

namespace Kameleoon\Targeting;

use Kameleoon\Configuration\DataFile;
use Kameleoon\Data\Manager\Visitor;
use Kameleoon\Helpers\SemVersion;

/**
 * What the conditions of a targeting tree are checked against. It is made once for a check and given as it is to
 * every condition, the conditions of a nested segment included, so a check uses one data file.
 */
final class TargetingData
{
    private DataFile $dataFile;
    private string $visitorCode;
    // An empty visitor if the visitor has no data. A condition reads from it only the data which it needs
    private Visitor $visitor;
    // null if the check is not made for a campaign, as in audience tracking
    private ?int $campaignId;
    private string $sdkName;
    // null if the version of the SDK could not be read
    private ?SemVersion $sdkVersion;
    // The segments of the segment conditions which are being checked, the last one is the innermost. It is the
    // state of the check, not a part of the data. Most checks have none, and a segment condition normally leads
    // to one segment
    /** @var int[] */
    private array $segmentsInCheck = [];

    public function __construct(
        DataFile $dataFile,
        string $visitorCode,
        Visitor $visitor,
        ?int $campaignId,
        string $sdkName,
        ?SemVersion $sdkVersion
    ) {
        $this->dataFile = $dataFile;
        $this->visitorCode = $visitorCode;
        $this->visitor = $visitor;
        $this->campaignId = $campaignId;
        $this->sdkName = $sdkName;
        $this->sdkVersion = $sdkVersion;
    }

    public function getDataFile(): DataFile
    {
        return $this->dataFile;
    }

    public function getVisitorCode(): string
    {
        return $this->visitorCode;
    }

    public function getVisitor(): Visitor
    {
        return $this->visitor;
    }

    public function getCampaignId(): ?int
    {
        return $this->campaignId;
    }

    public function getSdkName(): string
    {
        return $this->sdkName;
    }

    public function getSdkVersion(): ?SemVersion
    {
        return $this->sdkVersion;
    }

    /**
     * Marks that the tree of the segment is being checked. Returns false if it is being checked already: then the
     * segment refers to itself, directly or through other segments, and its check must not be started again.
     */
    public function enterSegment(int $segmentId): bool
    {
        if (in_array($segmentId, $this->segmentsInCheck, true)) {
            return false;
        }
        $this->segmentsInCheck[] = $segmentId;
        return true;
    }

    /** Ends the check which the last successful `enterSegment` started. */
    public function leaveSegment(): void
    {
        array_pop($this->segmentsInCheck);
    }
}
