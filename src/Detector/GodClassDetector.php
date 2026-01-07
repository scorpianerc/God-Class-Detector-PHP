<?php

declare(strict_types=1);

namespace GodClass\Detector;

use GodClass\Analyzer\ClassMetrics;
use GodClass\Config\ThresholdConfig;

/**
 * Result of God Class detection
 */
class DetectionResult
{
    public function __construct(
        public ClassMetrics $classMetrics,
        public bool $isGodClass,
        public float $score,
        public array $violations,
        public array $suggestions,
    ) {}
}

/**
 * God Class Detector - evaluates metrics against thresholds
 */
class GodClassDetector
{
    public function __construct(
        private ThresholdConfig $config = new ThresholdConfig()
    ) {}

    /**
     * Detect if a class is a God Class
     */
    public function detect(ClassMetrics $classMetrics): DetectionResult
    {
        $violations = $this->checkViolations($classMetrics);
        $score = $this->calculateScore($classMetrics, $violations);
        $suggestions = $this->generateSuggestions($classMetrics, $violations);
        
        $isGodClass = count($violations) >= $this->config->minViolations
                      && $score >= $this->config->minReportScore;

        return new DetectionResult(
            classMetrics: $classMetrics,
            isGodClass: $isGodClass,
            score: $score,
            violations: $violations,
            suggestions: $suggestions,
        );
    }

    /**
     * Detect God Classes in multiple classes
     * 
     * @param ClassMetrics[] $classes
     * @return DetectionResult[]
     */
    public function detectAll(array $classes): array
    {
        $results = [];
        
        foreach ($classes as $classMetrics) {
            $result = $this->detect($classMetrics);
            $results[] = $result;
        }

        // Sort by score descending
        usort($results, fn($a, $b) => $b->score <=> $a->score);

        return $results;
    }

    /**
     * Check which thresholds are violated
     */
    private function checkViolations(ClassMetrics $classMetrics): array
    {
        $violations = [];
        $metrics = $classMetrics->metrics;

        if (($metrics['WMC'] ?? 0) >= $this->config->wmcThreshold) {
            $violations['WMC'] = [
                'value' => $metrics['WMC'],
                'threshold' => $this->config->wmcThreshold,
                'message' => 'High complexity (WMC)',
            ];
        }

        if (($metrics['ATFD'] ?? 0) > $this->config->atfdThreshold) {
            $violations['ATFD'] = [
                'value' => $metrics['ATFD'],
                'threshold' => $this->config->atfdThreshold,
                'message' => 'Too many external data accesses (ATFD)',
            ];
        }

        // TCC is different - lower is worse
        if (($metrics['TCC'] ?? 1) < $this->config->tccThreshold) {
            $violations['TCC'] = [
                'value' => $metrics['TCC'],
                'threshold' => $this->config->tccThreshold,
                'message' => 'Low class cohesion (TCC)',
            ];
        }

        if (($metrics['LOC'] ?? 0) > $this->config->locThreshold) {
            $violations['LOC'] = [
                'value' => $metrics['LOC'],
                'threshold' => $this->config->locThreshold,
                'message' => 'Too many lines of code (LOC)',
            ];
        }

        if (($metrics['MethodCount'] ?? 0) > $this->config->methodCountThreshold) {
            $violations['MethodCount'] = [
                'value' => $metrics['MethodCount'],
                'threshold' => $this->config->methodCountThreshold,
                'message' => 'Too many methods',
            ];
        }

        if (($metrics['AttributeCount'] ?? 0) > $this->config->attributeCountThreshold) {
            $violations['AttributeCount'] = [
                'value' => $metrics['AttributeCount'],
                'threshold' => $this->config->attributeCountThreshold,
                'message' => 'Too many attributes',
            ];
        }

        if (($metrics['LCOM'] ?? 0) > $this->config->lcomThreshold) {
            $violations['LCOM'] = [
                'value' => $metrics['LCOM'],
                'threshold' => $this->config->lcomThreshold,
                'message' => 'Low cohesion between methods (LCOM)',
            ];
        }

        return $violations;
    }

    /**
     * Calculate a God Class score (0-100)
     */
    private function calculateScore(ClassMetrics $classMetrics, array $violations): float
    {
        $metrics = $classMetrics->metrics;
        $score = 0;
        $weights = [
            'WMC' => 20,
            'ATFD' => 15,
            'TCC' => 20,
            'LOC' => 10,
            'MethodCount' => 15,
            'AttributeCount' => 10,
            'LCOM' => 10,
        ];

        // WMC score
        $wmcRatio = min(($metrics['WMC'] ?? 0) / $this->config->wmcThreshold, 2);
        $score += $wmcRatio * $weights['WMC'];

        // ATFD score
        $atfdRatio = min(($metrics['ATFD'] ?? 0) / $this->config->atfdThreshold, 2);
        $score += $atfdRatio * $weights['ATFD'];

        // TCC score (inverted - lower TCC = higher score)
        $tcc = $metrics['TCC'] ?? 1;
        $tccScore = $tcc < $this->config->tccThreshold 
            ? (1 - $tcc / $this->config->tccThreshold) * 2 
            : 0;
        $score += $tccScore * $weights['TCC'];

        // LOC score
        $locRatio = min(($metrics['LOC'] ?? 0) / $this->config->locThreshold, 2);
        $score += $locRatio * $weights['LOC'];

        // Method count score
        $methodRatio = min(($metrics['MethodCount'] ?? 0) / $this->config->methodCountThreshold, 2);
        $score += $methodRatio * $weights['MethodCount'];

        // Attribute count score
        $attrRatio = min(($metrics['AttributeCount'] ?? 0) / $this->config->attributeCountThreshold, 2);
        $score += $attrRatio * $weights['AttributeCount'];

        // LCOM score
        $lcomRatio = min(($metrics['LCOM'] ?? 0) / $this->config->lcomThreshold, 2);
        $score += $lcomRatio * $weights['LCOM'];

        return round(min($score, 100), 2);
    }

    /**
     * Generate refactoring suggestions
     */
    private function generateSuggestions(ClassMetrics $classMetrics, array $violations): array
    {
        $suggestions = [];

        if (isset($violations['WMC']) || isset($violations['MethodCount'])) {
            $suggestions[] = 'Consider extracting related methods into separate classes (Extract Class refactoring)';
        }

        if (isset($violations['LCOM']) || isset($violations['TCC'])) {
            $suggestions[] = 'Methods in this class operate on different data sets. Consider splitting based on data usage patterns.';
        }

        if (isset($violations['ATFD'])) {
            $suggestions[] = 'This class accesses too much external data. Consider moving methods to the classes that own the data (Move Method refactoring)';
        }

        if (isset($violations['AttributeCount'])) {
            $suggestions[] = 'Too many attributes suggest multiple responsibilities. Consider grouping related attributes into separate classes.';
        }

        if (isset($violations['LOC'])) {
            $suggestions[] = 'Long classes are hard to maintain. Break down into smaller, focused classes.';
        }

        if (empty($suggestions) && !empty($violations)) {
            $suggestions[] = 'Review the class design and consider applying Single Responsibility Principle.';
        }

        return $suggestions;
    }

    /**
     * Get the threshold config
     */
    public function getConfig(): ThresholdConfig
    {
        return $this->config;
    }
}
