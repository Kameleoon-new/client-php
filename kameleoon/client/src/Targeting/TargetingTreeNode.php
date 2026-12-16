<?php

declare(strict_types=1);

namespace Kameleoon\Targeting;

use Exception;
use Kameleoon\Logging\KameleoonLogger;
use Throwable;

abstract class TargetingTreeNode
{
    private const LOGICAL_OPERATOR = "logicalOperator";
    private const CONDITION_DATA_TREE = "conditionDataTree";
    private const TARGETING_TYPE = "targetingType";

    // The names are case-sensitive
    private const LOGICAL_OPERATOR_AND = "AND";
    private const LOGICAL_OPERATOR_OR = "OR";

    abstract public function check(TargetingData $data): string;

    /**
     * @param mixed $node a decoded JSON value
     */
    public static function fromJson($node, int $segmentId): TargetingTreeNode
    {
        // A null child of a group. A null tree of a segment is not a node: see `TargetingTree`
        if ($node === null) {
            KameleoonLogger::info("Null targeting node in segment %s: it targets no visitor", $segmentId);
            return EmptyNode::instance();
        }
        try {
            return self::parse($node, $segmentId);
        } catch (UnsupportedNodeException $exception) {
            $reason = "segment " . $segmentId . ": " . $exception->getMessage();
            // Not an error: a data file may contain what this SDK version does not know.
            // The error is logged when such a node is evaluated
            KameleoonLogger::info("Unsupported targeting node: %s", $reason);
            return new UnsupportedNode($reason);
        }
    }

    /**
     * @throws UnsupportedNodeException
     */
    private static function parse($node, int $segmentId): TargetingTreeNode
    {
        if (!is_object($node)) {
            throw new UnsupportedNodeException("neither a group nor a condition");
        }
        // Only two fields decide what a node is: a node with a logical operator is a group, whatever else it has
        if (property_exists($node, self::LOGICAL_OPERATOR)) {
            return self::parseGroup($node, $segmentId);
        }
        if (!is_string($node->{self::TARGETING_TYPE} ?? null)) {
            throw new UnsupportedNodeException("neither a group nor a condition");
        }
        try {
            return new ConditionNode(new ConditionWrapper($node));
        } catch (Throwable $exception) {
            // A field is missing or has a wrong JSON type, or the type, an operator or a value is not supported
            throw new UnsupportedNodeException(
                "unsupported condition " . json_encode($node) . ": " . $exception->getMessage()
            );
        }
    }

    /**
     * @throws UnsupportedNodeException
     */
    private static function parseGroup(object $group, int $segmentId): TargetingTreeNode
    {
        $operator = $group->{self::LOGICAL_OPERATOR};
        if (!is_string($operator)) {
            throw new UnsupportedNodeException("logical operator " . json_encode($operator) . " is not a string");
        }
        // The operator is checked before the children: a group with an unknown operator is not read further
        if (($operator !== self::LOGICAL_OPERATOR_AND) && ($operator !== self::LOGICAL_OPERATOR_OR)) {
            throw new UnsupportedNodeException(
                "malformed group: unknown logical operator " . json_encode($operator)
            );
        }
        // A missing field is an error, unlike null
        if (!property_exists($group, self::CONDITION_DATA_TREE)) {
            throw new UnsupportedNodeException("malformed group: it has no children");
        }
        // null is a group without children, the same as `[]`
        $jsonChildren = $group->{self::CONDITION_DATA_TREE};
        if (($jsonChildren !== null) && !is_array($jsonChildren)) {
            throw new UnsupportedNodeException("malformed group: its children are not an array");
        }
        if (empty($jsonChildren)) {
            KameleoonLogger::info(
                "Targeting group without children in segment %s: it targets no visitor",
                $segmentId
            );
            return EmptyNode::instance();
        }
        $children = [];
        foreach ($jsonChildren as $child) {
            $children[] = self::fromJson($child, $segmentId);
        }
        return ($operator === self::LOGICAL_OPERATOR_AND) ? new AndNode($children) : new OrNode($children);
    }

    /**
     * Stops at the first child which is not targeted. An unsupported child does not stop it: a later child may
     * still decide that the group is not targeted.
     *
     * @param TargetingTreeNode[] $children
     */
    protected static function checkAnd(array $children, TargetingData $data): string
    {
        $result = TargetingResult::TARGETED;
        foreach ($children as $child) {
            switch ($child->check($data)) {
                case TargetingResult::NOT_TARGETED:
                    return TargetingResult::NOT_TARGETED;
                case TargetingResult::UNSUPPORTED:
                    $result = TargetingResult::UNSUPPORTED;
                    break;
                default:
                    break;
            }
        }
        return $result;
    }

    /**
     * Stops at the first targeted child. An unsupported child does not stop it: a later child may still decide
     * that the group is targeted.
     *
     * @param TargetingTreeNode[] $children
     */
    protected static function checkOr(array $children, TargetingData $data): string
    {
        $result = TargetingResult::NOT_TARGETED;
        foreach ($children as $child) {
            switch ($child->check($data)) {
                case TargetingResult::TARGETED:
                    return TargetingResult::TARGETED;
                case TargetingResult::UNSUPPORTED:
                    $result = TargetingResult::UNSUPPORTED;
                    break;
                default:
                    break;
            }
        }
        return $result;
    }
}

final class AndNode extends TargetingTreeNode
{
    /** @var TargetingTreeNode[] */
    private array $children;

    public function __construct(array $children)
    {
        $this->children = $children;
    }

    public function check(TargetingData $data): string
    {
        return self::checkAnd($this->children, $data);
    }
}

final class OrNode extends TargetingTreeNode
{
    /** @var TargetingTreeNode[] */
    private array $children;

    public function __construct(array $children)
    {
        $this->children = $children;
    }

    public function check(TargetingData $data): string
    {
        return self::checkOr($this->children, $data);
    }
}

final class ConditionNode extends TargetingTreeNode
{
    private ConditionWrapper $condition;

    public function __construct(ConditionWrapper $condition)
    {
        $this->condition = $condition;
    }

    public function check(TargetingData $data): string
    {
        return $this->condition->check($data);
    }
}

// A null child of a group or a group without children: a filter without conditions targets no visitor
final class EmptyNode extends TargetingTreeNode
{
    private static ?EmptyNode $instance = null;

    private function __construct()
    {
    }

    public static function instance(): EmptyNode
    {
        if (self::$instance === null) {
            self::$instance = new EmptyNode();
        }
        return self::$instance;
    }

    public function check(TargetingData $data): string
    {
        return TargetingResult::NOT_TARGETED;
    }
}

// A node this SDK version cannot read, with the reason. `isInclude` is not applied to it
final class UnsupportedNode extends TargetingTreeNode
{
    private string $reason;

    public function __construct(string $reason)
    {
        $this->reason = $reason;
    }

    public function check(TargetingData $data): string
    {
        KameleoonLogger::error("Unsupported targeting node is evaluated: %s", $this->reason);
        return TargetingResult::UNSUPPORTED;
    }
}

// A node which cannot be read, with the reason
final class UnsupportedNodeException extends Exception
{
}
