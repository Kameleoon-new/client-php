<?php

declare(strict_types=1);

namespace Kameleoon\Targeting;

use Kameleoon\Helpers\JsonHelper;
use Kameleoon\Logging\KameleoonLogger;
use Kameleoon\Targeting\Condition\TargetingCondition;
use Throwable;

final class ConditionWrapper
{
    // Only names the condition in log messages
    private ?int $id;
    private bool $inverted;
    private TargetingCondition $condition;

    /**
     * @throws \Throwable if the condition cannot be read: a field is missing or has a wrong JSON type, or the type,
     *         an operator or a value of the condition is not supported
     */
    public function __construct(object $json)
    {
        $this->id = JsonHelper::optUInt($json, "id");
        $this->inverted = !JsonHelper::optBoolean($json, "isInclude", true);
        $this->condition = TargetingConditionsFactory::fromJson($json);
    }

    public function check(TargetingData $data): string
    {
        try {
            $conditionResult = $this->condition->check($data);

            if ($conditionResult === TargetingResult::UNSUPPORTED) {
                KameleoonLogger::error(
                    "Targeting condition %s is unsupported: it has a value or a reference which cannot be used",
                    $this->name(),
                );
            }
        } catch (Throwable $exception) {
            // Visitor data of an unexpected type must not break the request of the application
            KameleoonLogger::error(
                "Failed to check targeting condition %s: %s",
                $this->name(),
                $exception->getMessage(),
            );
            $conditionResult = TargetingResult::UNSUPPORTED;
        }
        $result = $this->inverted ? TargetingResult::inverted($conditionResult) : $conditionResult;
        KameleoonLogger::debug(
            "Targeting condition %s is %s for '%s' visitor",
            $this->name(),
            $result,
            $data->getVisitorCode(),
        );
        return $result;
    }

    private function name(): string
    {
        return $this->id !== null ? (string) $this->id : "without id";
    }
}
