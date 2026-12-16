<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use Kameleoon\Helpers\JsonHelper;
use Kameleoon\Logging\KameleoonLogger;
use Kameleoon\Targeting\TargetingData;
use Kameleoon\Targeting\TargetingResult;

final class SegmentCondition implements TargetingCondition
{
    const TYPE = "SEGMENT";

    private int $segmentId;

    public function __construct(object $json)
    {
        $this->segmentId = JsonHelper::getUInt($json, "segmentId");
    }

    public function check(TargetingData $data): string
    {
        $segment = $data->getDataFile()->getSegments()[$this->segmentId] ?? null;
        if ($segment === null) {
            // The segment is needed to know the result
            KameleoonLogger::error("Segment %s of a segment condition is not in the data file", $this->segmentId);
            return TargetingResult::UNSUPPORTED;
        }
        // Without this a segment which refers to itself would be checked without end
        if (!$data->enterSegment($this->segmentId)) {
            KameleoonLogger::error("Segment %s of a segment condition refers to itself", $this->segmentId);
            return TargetingResult::UNSUPPORTED;
        }
        try {
            return $segment->getTargetingTree()->check($data);
        } finally {
            $data->leaveSegment();
        }
    }
}
