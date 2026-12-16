<?php

declare(strict_types=1);

namespace Kameleoon\Targeting;

use InvalidArgumentException;
use Kameleoon\Helpers\JsonHelper;
use stdClass;

final class TargetingSegment
{
    private const ID = "id";
    private const CONDITION_DATA_TREE = "conditionDataTree";
    private const AUDIENCE_TRACKING = "audienceTracking";

    private int $id;
    private bool $audienceTracking;
    // The tree is built from JSON on the first use: a data file is parsed for every request,
    // and a request checks only a few of its segments
    private ?TargetingTree $targetingTree = null;
    /** @var mixed */
    private $conditionTree;

    /**
     * @param mixed $conditionTree a decoded JSON value: null if the segment does not filter visitors
     */
    public function __construct(int $id, $conditionTree, bool $audienceTracking)
    {
        $this->id = $id;
        $this->conditionTree = $conditionTree;
        $this->audienceTracking = $audienceTracking;
    }

    /**
     * @throws InvalidArgumentException if the segment has no id which a rule or a segment condition can refer to
     */
    public static function fromJson(object $json): TargetingSegment
    {
        // A segment is referenced by its id: without it the whole data file is refused. The id is read as the id of
        // a segment condition is, so a segment which is in the data file can be referred to
        $id = JsonHelper::getUInt($json, self::ID);
        // null if the segment does not filter visitors. A missing tree is an undefined filter, the same as `{}`
        $conditionTree = property_exists($json, self::CONDITION_DATA_TREE)
            ? $json->{self::CONDITION_DATA_TREE} : new stdClass();
        $audienceTracking = ($json->{self::AUDIENCE_TRACKING} ?? false) === true;
        return new TargetingSegment($id, $conditionTree, $audienceTracking);
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getTargetingTree(): TargetingTree
    {
        if ($this->targetingTree === null) {
            $this->targetingTree = TargetingTree::fromJson($this->id, $this->conditionTree);
            $this->conditionTree = null;
        }
        return $this->targetingTree;
    }

    public function getAudienceTracking(): bool
    {
        return $this->audienceTracking;
    }

    public function __toString(): string
    {
        return "TargetingSegment{id:" . $this->id .
            ",audienceTracking:" . ($this->audienceTracking ? "true" : "false") . "}";
    }
}
