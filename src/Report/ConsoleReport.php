<?php

declare(strict_types=1);

namespace GodClass\Report;

use GodClass\Detector\DetectionResult;

/**
 * Console report generator with colored output
 */
class ConsoleReport implements ReportGeneratorInterface
{
    private const COLOR_RED = "\033[31m";
    private const COLOR_YELLOW = "\033[33m";
    private const COLOR_GREEN = "\033[32m";
    private const COLOR_CYAN = "\033[36m";
    private const COLOR_WHITE = "\033[37m";
    private const COLOR_BOLD = "\033[1m";
    private const COLOR_RESET = "\033[0m";

    public function __construct(
        private bool $useColors = true,
        private int $minScore = 0,
    ) {}

    /**
     * Generate console report
     */
    public function generate(array $results): string
    {
        $output = [];
        
        // Header
        $output[] = $this->header();
        $output[] = '';

        // Filter results by minimum score
        $filteredResults = array_filter(
            $results,
            fn(DetectionResult $r) => $r->score >= $this->minScore
        );

        if (empty($filteredResults)) {
            $output[] = $this->color("✓ No God Classes detected!", self::COLOR_GREEN);
            $output[] = '';
            return implode(PHP_EOL, $output);
        }

        // God Classes found
        $godClasses = array_filter($filteredResults, fn(DetectionResult $r) => $r->isGodClass);
        $warnings = array_filter($filteredResults, fn(DetectionResult $r) => !$r->isGodClass && $r->score >= 30);

        if (!empty($godClasses)) {
            $output[] = $this->color(
                "⚠ Found " . count($godClasses) . " God Class(es):",
                self::COLOR_RED . self::COLOR_BOLD
            );
            $output[] = '';
            
            foreach ($godClasses as $result) {
                $output[] = $this->formatResult($result, true);
                $output[] = '';
            }
        }

        if (!empty($warnings)) {
            $output[] = $this->color(
                "⚡ Found " . count($warnings) . " class(es) with potential issues:",
                self::COLOR_YELLOW
            );
            $output[] = '';
            
            foreach ($warnings as $result) {
                $output[] = $this->formatResult($result, false);
                $output[] = '';
            }
        }

        // Summary
        $output[] = $this->separator();
        $output[] = $this->summary($results);

        return implode(PHP_EOL, $output);
    }

    private function header(): string
    {
        return $this->color(
            "╔════════════════════════════════════════════════════════════╗\n" .
            "║           PHP God Class Detection Report                   ║\n" .
            "╚════════════════════════════════════════════════════════════╝",
            self::COLOR_CYAN . self::COLOR_BOLD
        );
    }

    private function separator(): string
    {
        return $this->color(str_repeat('─', 60), self::COLOR_WHITE);
    }

    private function formatResult(DetectionResult $result, bool $isGodClass): string
    {
        $lines = [];
        $metrics = $result->classMetrics;

        // Class name and file
        $scoreColor = $this->getScoreColor($result->score);
        $lines[] = $this->color("  Class: ", self::COLOR_WHITE) . 
                   $this->color($metrics->className, self::COLOR_BOLD);
        $lines[] = $this->color("  File:  ", self::COLOR_WHITE) . 
                   $metrics->filePath . ':' . $metrics->startLine;
        $lines[] = $this->color("  Score: ", self::COLOR_WHITE) . 
                   $this->color(sprintf("%.1f/100", $result->score), $scoreColor);

        // Metrics table
        $lines[] = '';
        $lines[] = $this->color("  Metrics:", self::COLOR_CYAN);
        $lines[] = $this->formatMetricsTable($metrics->metrics, $result->violations);

        // Violations
        if (!empty($result->violations)) {
            $lines[] = '';
            $lines[] = $this->color("  Violations:", self::COLOR_RED);
            foreach ($result->violations as $name => $violation) {
                $lines[] = $this->color("    ✗ ", self::COLOR_RED) . $violation['message'] .
                          " (value: {$violation['value']}, threshold: {$violation['threshold']})";
            }
        }

        // Suggestions
        if (!empty($result->suggestions)) {
            $lines[] = '';
            $lines[] = $this->color("  Suggestions:", self::COLOR_GREEN);
            foreach ($result->suggestions as $suggestion) {
                $lines[] = $this->color("    → ", self::COLOR_GREEN) . $suggestion;
            }
        }

        return implode(PHP_EOL, $lines);
    }

    private function formatMetricsTable(array $metrics, array $violations): string
    {
        $lines = [];
        $lines[] = "    ┌─────────────────┬──────────┐";
        $lines[] = "    │ Metric          │ Value    │";
        $lines[] = "    ├─────────────────┼──────────┤";

        foreach ($metrics as $name => $value) {
            $isViolation = isset($violations[$name]);
            $valueStr = is_float($value) && $value < 10 
                ? sprintf("%.2f", $value) 
                : (string) (int) $value;
            
            $nameFormatted = str_pad($name, 15);
            $valueFormatted = str_pad($valueStr, 8);

            if ($isViolation) {
                $line = "    │ {$nameFormatted} │ " . 
                        $this->color($valueFormatted, self::COLOR_RED) . " │";
            } else {
                $line = "    │ {$nameFormatted} │ {$valueFormatted} │";
            }
            $lines[] = $line;
        }

        $lines[] = "    └─────────────────┴──────────┘";

        return implode(PHP_EOL, $lines);
    }

    private function summary(array $results): string
    {
        $total = count($results);
        $godClasses = count(array_filter($results, fn($r) => $r->isGodClass));
        $clean = $total - $godClasses;

        $lines = [];
        $lines[] = $this->color("Summary:", self::COLOR_BOLD);
        $lines[] = "  Total classes analyzed: {$total}";
        $lines[] = "  God Classes found: " . $this->color((string)$godClasses, 
            $godClasses > 0 ? self::COLOR_RED : self::COLOR_GREEN);
        $lines[] = "  Clean classes: " . $this->color((string)$clean, self::COLOR_GREEN);
        $lines[] = '';

        return implode(PHP_EOL, $lines);
    }

    private function getScoreColor(float $score): string
    {
        if ($score >= 70) {
            return self::COLOR_RED;
        } elseif ($score >= 50) {
            return self::COLOR_YELLOW;
        } else {
            return self::COLOR_GREEN;
        }
    }

    private function color(string $text, string $color): string
    {
        if (!$this->useColors) {
            return $text;
        }
        return $color . $text . self::COLOR_RESET;
    }
}
