<?php

declare(strict_types=1);

namespace GodClass\Config;

/**
 * Threshold configuration for God Class detection
 */
class ThresholdConfig
{
    public function __construct(
        /** Weighted Methods Count threshold */
        public int $wmcThreshold = 47,
        
        /** Access to Foreign Data threshold */
        public int $atfdThreshold = 5,
        
        /** Tight Class Cohesion threshold (below this is concerning) */
        public float $tccThreshold = 0.33,
        
        /** Lines of Code threshold */
        public int $locThreshold = 500,
        
        /** Method count threshold */
        public int $methodCountThreshold = 20,
        
        /** Attribute count threshold */
        public int $attributeCountThreshold = 15,
        
        /** LCOM threshold */
        public int $lcomThreshold = 10,
        
        /** Minimum number of violations to flag as God Class */
        public int $minViolations = 3,
        
        /** Minimum score to report (0-100) */
        public int $minReportScore = 50,
    ) {}

    /**
     * Create config from array
     */
    public static function fromArray(array $config): self
    {
        return new self(
            wmcThreshold: $config['wmc'] ?? 47,
            atfdThreshold: $config['atfd'] ?? 5,
            tccThreshold: $config['tcc'] ?? 0.33,
            locThreshold: $config['loc'] ?? 500,
            methodCountThreshold: $config['methodCount'] ?? 20,
            attributeCountThreshold: $config['attributeCount'] ?? 15,
            lcomThreshold: $config['lcom'] ?? 10,
            minViolations: $config['minViolations'] ?? 3,
            minReportScore: $config['minReportScore'] ?? 50,
        );
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'wmc' => $this->wmcThreshold,
            'atfd' => $this->atfdThreshold,
            'tcc' => $this->tccThreshold,
            'loc' => $this->locThreshold,
            'methodCount' => $this->methodCountThreshold,
            'attributeCount' => $this->attributeCountThreshold,
            'lcom' => $this->lcomThreshold,
            'minViolations' => $this->minViolations,
            'minReportScore' => $this->minReportScore,
        ];
    }
}
