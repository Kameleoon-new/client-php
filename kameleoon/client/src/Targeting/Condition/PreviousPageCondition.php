<?php

declare(strict_types=1);

namespace Kameleoon\Targeting\Condition;

use Kameleoon\Helpers\JsonHelper;
use Kameleoon\Targeting\TargetingData;

final class PreviousPageCondition extends StringValueCondition
{
    const TYPE = "PREVIOUS_PAGE";

    public function __construct(object $json)
    {
        parent::__construct($json, JsonHelper::getString($json, "url"));
    }

    public function check(TargetingData $data): string
    {
        $mostRecentVisit = null;
        $secondMostRecentVisit = null;
        foreach ($data->getVisitor()->getPageViewVisits() as $visit) {
            if (($mostRecentVisit === null) || ($visit->getLastTimestamp() > $mostRecentVisit->getLastTimestamp())) {
                $secondMostRecentVisit = $mostRecentVisit;
                $mostRecentVisit = $visit;
            } elseif (
                ($secondMostRecentVisit === null)
                || ($visit->getLastTimestamp() > $secondMostRecentVisit->getLastTimestamp())
            ) {
                $secondMostRecentVisit = $visit;
            }
        }
        $url = ($secondMostRecentVisit !== null) ? $secondMostRecentVisit->getPageView()->getUrl() : null;
        return $this->checkTargeting($url);
    }
}
