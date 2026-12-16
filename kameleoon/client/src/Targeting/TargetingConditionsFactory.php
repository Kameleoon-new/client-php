<?php

declare(strict_types=1);

namespace Kameleoon\Targeting;

use InvalidArgumentException;
use Kameleoon\Helpers\JsonHelper;
use Kameleoon\Targeting\Condition\BrowserCondition;
use Kameleoon\Targeting\Condition\ConversionCondition;
use Kameleoon\Targeting\Condition\CookieCondition;
use Kameleoon\Targeting\Condition\CustomDatum;
use Kameleoon\Targeting\Condition\DeviceCondition;
use Kameleoon\Targeting\Condition\ExclusiveExperimentCondition;
use Kameleoon\Targeting\Condition\GeolocationCondition;
use Kameleoon\Targeting\Condition\KcsHeatRangeCondition;
use Kameleoon\Targeting\Condition\OperatingSystemCondition;
use Kameleoon\Targeting\Condition\PageTitleCondition;
use Kameleoon\Targeting\Condition\PageUrlCondition;
use Kameleoon\Targeting\Condition\PageViewNumberCondition;
use Kameleoon\Targeting\Condition\PreviousPageCondition;
use Kameleoon\Targeting\Condition\SdkLanguageCondition;
use Kameleoon\Targeting\Condition\SegmentCondition;
use Kameleoon\Targeting\Condition\TargetExperimentCondition;
use Kameleoon\Targeting\Condition\TargetFeatureFlagCondition;
use Kameleoon\Targeting\Condition\TargetPersonalizationCondition;
use Kameleoon\Targeting\Condition\TargetingCondition;
use Kameleoon\Targeting\Condition\TimeElapsedSinceVisitCondition;
use Kameleoon\Targeting\Condition\VersionCondition;
use Kameleoon\Targeting\Condition\VisitNumberTodayCondition;
use Kameleoon\Targeting\Condition\VisitNumberTotalCondition;
use Kameleoon\Targeting\Condition\VisitorCodeCondition;
use Kameleoon\Targeting\Condition\VisitorNewReturnCondition;

final class TargetingConditionsFactory
{
    /**
     * Creates a condition of a targeting tree.
     *
     * @throws \Throwable if the condition cannot be read: a field is missing or has a wrong JSON type, or the type,
     *         an operator or a value of the condition is not supported
     */
    public static function fromJson(object $json): TargetingCondition
    {
        $type = JsonHelper::getString($json, "targetingType");
        switch ($type) {
            case CustomDatum::TYPE:
                return new CustomDatum($json);
            case TargetFeatureFlagCondition::TYPE:
                return new TargetFeatureFlagCondition($json);
            case TargetExperimentCondition::TYPE:
                return new TargetExperimentCondition($json);
            case TargetPersonalizationCondition::TYPE:
                return new TargetPersonalizationCondition($json);
            case ExclusiveExperimentCondition::TYPE:
                return new ExclusiveExperimentCondition($json);
            case BrowserCondition::TYPE:
                return new BrowserCondition($json);
            case DeviceCondition::TYPE:
                return new DeviceCondition($json);
            case VisitorCodeCondition::TYPE:
                return new VisitorCodeCondition($json);
            case SdkLanguageCondition::TYPE:
                return new SdkLanguageCondition($json);
            case PageTitleCondition::TYPE:
                return new PageTitleCondition($json);
            case PageUrlCondition::TYPE:
                return new PageUrlCondition($json);
            case PageViewNumberCondition::TYPE:
                return new PageViewNumberCondition($json);
            case PreviousPageCondition::TYPE:
                return new PreviousPageCondition($json);
            case ConversionCondition::TYPE:
                return new ConversionCondition($json);
            case CookieCondition::TYPE:
                return new CookieCondition($json);
            case OperatingSystemCondition::TYPE:
                return new OperatingSystemCondition($json);
            case GeolocationCondition::TYPE:
                return new GeolocationCondition($json);
            case SegmentCondition::TYPE:
                return new SegmentCondition($json);
            case TimeElapsedSinceVisitCondition::FIRST_VISIT_TYPE:
                return new TimeElapsedSinceVisitCondition(true, $json);
            case TimeElapsedSinceVisitCondition::LAST_VISIT_TYPE:
                return new TimeElapsedSinceVisitCondition(false, $json);
            case VisitNumberTotalCondition::TYPE:
                return new VisitNumberTotalCondition($json);
            case VisitNumberTodayCondition::TYPE:
                return new VisitNumberTodayCondition($json);
            case VisitorNewReturnCondition::TYPE:
                return new VisitorNewReturnCondition($json);
            case KcsHeatRangeCondition::TYPE:
                return new KcsHeatRangeCondition($json);
            case VersionCondition::TYPE:
                return new VersionCondition($json);
            default:
                // A targeting type which this SDK version does not know
                throw new InvalidArgumentException("Unknown targeting type: '$type'");
        }
    }
}
