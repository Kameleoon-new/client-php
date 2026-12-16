<?php

declare(strict_types=1);

namespace Kameleoon\Configuration;

use Kameleoon\Exception\DataFileInvalid;
use Kameleoon\Exception\FeatureEnvironmentDisabled;
use Kameleoon\Exception\FeatureNotFound;
use Kameleoon\Helpers\SemVersion;
use Kameleoon\Logging\KameleoonLogger;
use Kameleoon\Targeting\TargetingSegment;

class DataFile
{
    // `major`, `minor`, `patch`. A configuration of an earlier API version cannot be evaluated, and one of a later
    // major version may be incompatible
    private const MIN_API_VERSION = [4, 0, 0];

    private ?string $lastModified;
    private int $dateModified;
    private array $featureFlags;
    private array $meGroups;
    private Settings $settings;
    private ?string $environment;
    private bool $hasAnyTDRule;
    private array $segments;
    private array $audienceTrackingSegments;
    private array $featureFlagById;
    private array $ruleInfoByExpId;
    private CustomDataInfo $customDataInfo;
    private array $experimentIdsWithJsCssVariable;
    private ?Experiment $holdout;

    /**
     * @throws DataFileInvalid if the API version is not supported, as for a data file saved by an SDK version working
     * with an earlier API version, which has no `apiVersion`
     */
    public function __construct(object $jsonDataFile, ?string $environment = null)
    {
        KameleoonLogger::debug(
            "CALL: new DataFile(jsonDataFile: %s, environment: '%s')",
            $jsonDataFile,
            $environment
        );
        self::checkApiVersion($jsonDataFile);
        $this->environment = $environment;
        $this->lastModified = self::readLastModified($jsonDataFile);
        $this->dateModified = self::readDateModified($jsonDataFile);
        [$this->segments, $this->audienceTrackingSegments] = self::parseSegments($jsonDataFile);
        $this->customDataInfo = new CustomDataInfo($jsonDataFile->customData ?? null);
        $this->featureFlags = self::parseFeatureFlags($jsonDataFile, $this->customDataInfo);
        $this->meGroups = self::makeMEGroups($this->featureFlags);
        $this->settings = new Settings($jsonDataFile);
        $this->holdout = is_object($jsonDataFile->holdout ?? null) ? new Experiment($jsonDataFile->holdout) : null;
        KameleoonLogger::debug(
            "RETURN: new DataFile(jsonDataFile: %s, environment: '%s')",
            $jsonDataFile,
            $environment
        );
    }

    public function getLastModified(): ?string
    {
        return $this->lastModified;
    }

    public function getDateModified(): int
    {
        return $this->dateModified;
    }

    public function &getSegments(): array
    {
        return $this->segments;
    }

    public function &getAudienceTrackingSegments(): array
    {
        return $this->audienceTrackingSegments;
    }

    public function getFeatureFlags(): array
    {
        return $this->featureFlags;
    }

    public function &getMEGroups(): array
    {
        return $this->meGroups;
    }

    public function getSettings(): Settings
    {
        return $this->settings;
    }

    public function getCustomDataInfo(): CustomDataInfo
    {
        return $this->customDataInfo;
    }

    public function getHoldout(): ?Experiment
    {
        return $this->holdout;
    }

    public function hasAnyTargetedDeliveryRule(): bool
    {
        if (!isset($this->hasAnyTDRule)) {
            $this->hasAnyTDRule = $this->detIfHasAnyTargetedDeliveryRule();
        }
        return $this->hasAnyTDRule;
    }

    public function getFeatureFlagById(int $featureFlagId): ?FeatureFlag
    {
        KameleoonLogger::debug("CALL: DataFile->getFeatureFlagById(featureFlagId: %s)", $featureFlagId);
        if (!isset($this->featureFlagById)) {
            $this->featureFlagById = $this->collectFeatureFlagById();
        }
        $featureFlag = $this->featureFlagById[$featureFlagId] ?? null;
        KameleoonLogger::debug(
            "RETURN: DataFile->getFeatureFlagById(featureFlagId: %s) -> (featureFlag: %s)",
            $featureFlagId,
            $featureFlag
        );
        return $featureFlag;
    }

    public function getRuleInfoByExpId(int $experimentId): ?RuleInfo
    {
        KameleoonLogger::debug("CALL: DataFile->getRuleInfoByExpId(experimentId: %s)", $experimentId);
        if (!isset($this->ruleInfoByExpId)) {
            $this->ruleInfoByExpId = $this->collectRuleInfoByExpId();
        }
        $ruleInfo = $this->ruleInfoByExpId[$experimentId] ?? null;
        KameleoonLogger::debug(
            "RETURN: DataFile->getRuleInfoByExpId(experimentId: %s) -> (ruleInfo: %s)",
            $experimentId,
            $ruleInfo
        );
        return $ruleInfo;
    }

    public function hasExperimentJsCssVariable(int $experimentId): bool
    {
        if (!isset($this->experimentIdsWithJsCssVariable)) {
            $this->experimentIdsWithJsCssVariable = $this->collectExperimentIdsWithJsCssVariable();
        }
        return array_key_exists($experimentId, $this->experimentIdsWithJsCssVariable);
    }

    public static function isApiVersionSupported(SemVersion $apiVersion, SemVersion $minApiVersion): bool
    {
        return ($apiVersion->major === $minApiVersion->major) && ($apiVersion->compareTo($minApiVersion) >= 0);
    }

    private static function checkApiVersion(object $json): void
    {
        $rawApiVersion = $json->apiVersion ?? null;
        // An API version of another JSON type is not read
        $apiVersion = is_string($rawApiVersion) ? SemVersion::tryParse($rawApiVersion) : null;
        $minApiVersion = new SemVersion(...self::MIN_API_VERSION);
        if (($apiVersion === null) || !self::isApiVersionSupported($apiVersion, $minApiVersion)) {
            throw new DataFileInvalid(sprintf(
                "Unsupported data file API version %s, >= %s and < %d.0.0 is expected",
                json_encode($rawApiVersion),
                implode(".", self::MIN_API_VERSION),
                $minApiVersion->major + 1
            ));
        }
    }

    private static function readLastModified($json): ?string
    {
        $lastModified = $json->phpsdk_datafile_lastmod ?? null;
        return is_string($lastModified) ? $lastModified : null;
    }

    private static function readDateModified($json): int
    {
        $dateModified = $json->dateModified ?? null;
        return is_numeric($dateModified) ? (int) $dateModified : 0;
    }

    private static function parseSegments($json): array
    {
        $segments = [];
        $audienceTrackingSegments = [];
        foreach ($json->segments ?? [] as $obj) {
            $segment = TargetingSegment::fromJson($obj);
            $segments[$segment->getId()] = $segment;
            if ($segment->getAudienceTracking()) {
                $audienceTrackingSegments[] = $segment;
            }
        }
        return [$segments, $audienceTrackingSegments];
    }

    private static function parseFeatureFlags($json, CustomDataInfo $cdi): array
    {
        $ffs = [];
        foreach ($json->featureFlags as $obj) {
            $ffs[$obj->featureKey] = new FeatureFlag($obj, $cdi);
        }
        return $ffs;
    }

    public function getFeatureFlag(string $featureKey): FeatureFlag
    {
        KameleoonLogger::debug("CALL: DataFile->getFeatureFlag(featureKey: '%s')", $featureKey);
        $featureFlag = $this->featureFlags[$featureKey] ?? null;
        if ($featureFlag === null) {
            throw new FeatureNotFound("Feature {$featureKey} not found");
        }
        KameleoonLogger::debug("RETURN: DataFile->getFeatureFlag(featureKey: '%s') -> (featureFlag: %s)",
            $featureKey, $featureFlag);
        return $featureFlag;
    }

    public function ensureEnvironmentEnabled(FeatureFlag $featureFlag): void
    {
        if (!$featureFlag->getEnvironmentEnabled()) {
            $environment = $this->environment ?? 'default';
            throw new FeatureEnvironmentDisabled("Feature '{$featureFlag->featureKey}' is disabled for {$environment} environment");
        }
    }

    private static function makeMEGroups(array $featureFlags): array
    {
        $meGroupLists = [];
        foreach ($featureFlags as $featureFlag) {
            if ($featureFlag->meGroupName !== null) {
                if (array_key_exists($featureFlag->meGroupName, $meGroupLists)) {
                    $meGroupLists[$featureFlag->meGroupName][] = $featureFlag;
                } else {
                    $meGroupLists[$featureFlag->meGroupName] = [$featureFlag];
                }
            }
        }
        $meGroups = [];
        foreach ($meGroupLists as $meGroupName => $meGroupList) {
            $meGroups[$meGroupName] = new MEGroup($meGroupList);
        }
        return $meGroups;
    }

    private function detIfHasAnyTargetedDeliveryRule(): bool
    {
        foreach ($this->featureFlags as $featureFlag) {
            if ($featureFlag->getEnvironmentEnabled()) {
                foreach ($featureFlag->rules as $rule) {
                    if ($rule->isTargetedDelivery()) {
                        return true;
                    }
                }
            }
        }
        return false;
    }

    private function collectFeatureFlagById(): array
    {
        $featureFlagById = [];
        foreach ($this->featureFlags as $ffKey => $ff) {
            $featureFlagById[$ff->id] = $ff;
        }
        return $featureFlagById;
    }

    private function collectRuleInfoByExpId(): array
    {
        $ruleInfoByExpId = [];
        foreach ($this->featureFlags as $ffKey => $ff) {
            foreach ($ff->rules as $ruleKey => $rule) {
                $ruleInfoByExpId[$rule->experiment->id] = new RuleInfo($ff, $rule);
            }
        }
        return $ruleInfoByExpId;
    }

    private function collectExperimentIdsWithJsCssVariable(): array
    {
        $experimentIdsWithJSOrCSS = [];
        foreach ($this->featureFlags as $featureFlag) {
            $hasFeatureFlagVariableJsCss = $this->hasFeatureFlagVariableJsCss($featureFlag);
            foreach ($featureFlag->rules as $rule) {
                if ($hasFeatureFlagVariableJsCss) {
                    $experimentIdsWithJSOrCSS[$rule->experiment->id] = true;
                }
            }
        }
        return $experimentIdsWithJSOrCSS;
    }

    private function hasFeatureFlagVariableJsCss(FeatureFlag $featureFlag): bool
    {
        $variations = $featureFlag->getVariations();
        if (!empty($variations)) {
            $firstVariation = $variations[0];
            foreach ($firstVariation->variables as $variable) {
                if ($variable->type === "JS" || $variable->type === "CSS") {
                    return true;
                }
            }
        }
        return false;
    }

    public function __toString(): string
    {
        return sprintf(
            "DataFile{timestamp:%d,environment:'%s',featureFlags:%d,settings:%s}",
            $this->timestamp ?? 0,
            $this->environment,
            count($this->featureFlags),
            (string) $this->settings,
        );
    }
}
