<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use Kameleoon\Helpers\JsonHelper;
use Kameleoon\Targeting\TargetingData;

final class VisitorCodeCondition extends StringValueCondition
{
    const TYPE = "VISITOR_CODE";

    public function __construct(object $json)
    {
        parent::__construct($json, JsonHelper::getString($json, "visitorCode"));
    }

    public function check(TargetingData $data): string
    {
        return $this->checkTargeting($data->getVisitorCode());
    }
}
