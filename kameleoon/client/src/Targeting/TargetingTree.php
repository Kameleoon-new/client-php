<?php

declare(strict_types=1);

namespace Kameleoon\Targeting;

use Kameleoon\Logging\KameleoonLogger;

final class TargetingTree
{
    // null if the segment has no tree
    private ?TargetingTreeNode $root;

    private function __construct(?TargetingTreeNode $root)
    {
        $this->root = $root;
    }

    /**
     * A null tree is the same as no segment: it targets every visitor.
     *
     * @param mixed $conditionTree a decoded JSON value
     */
    public static function fromJson(int $segmentId, $conditionTree): TargetingTree
    {
        if ($conditionTree === null) {
            KameleoonLogger::info("Segment %s has no targeting tree: it targets every visitor", $segmentId);
            return new TargetingTree(null);
        }
        return new TargetingTree(TargetingTreeNode::fromJson($conditionTree, $segmentId));
    }

    /**
     * Only a targeted result is a match. An unsupported result is kept, as it is not inverted by a segment condition
     * which refers to this tree.
     */
    public function check(TargetingData $data): string
    {
        KameleoonLogger::debug("CALL: TargetingTree->check(data)");
        $result = ($this->root !== null) ? $this->root->check($data) : TargetingResult::TARGETED;
        KameleoonLogger::debug("RETURN: TargetingTree->check(data) -> (result: %s)", $result);
        return $result;
    }
}
