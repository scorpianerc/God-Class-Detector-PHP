<?php

declare(strict_types=1);

namespace GodClass\Report;

use GodClass\Detector\DetectionResult;

/**
 * JSON report generator
 */
class JsonReport implements ReportGeneratorInterface
{
    public function __construct(
        private bool $prettyPrint = true,
        private int $minScore = 0,
    ) {}

    /**
     * Generate JSON report
     */
    public function generate(array $results): string
    {
        // Filter by minimum score
        $filteredResults = array_filter(
            $results,
            fn(DetectionResult $r) => $r->score >= $this->minScore
        );

        $data = [
            'summary' => $this->buildSummary($results, $filteredResults),
            'results' => array_map(
                fn(DetectionResult $r) => $this->formatResult($r),
                array_values($filteredResults)
            ),
        ];

        $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
        if ($this->prettyPrint) {
            $flags |= JSON_PRETTY_PRINT;
        }

        return json_encode($data, $flags);
    }

    private function buildSummary(array $allResults, array $filteredResults): array
    {
        $godClasses = count(array_filter($filteredResults, fn($r) => $r->isGodClass));

        return [
            'totalClassesAnalyzed' => count($allResults),
            'classesInReport' => count($filteredResults),
            'godClassesFound' => $godClasses,
            'cleanClasses' => count($allResults) - $godClasses,
            'generatedAt' => date('Y-m-d H:i:s'),
        ];
    }

    private function formatResult(DetectionResult $result): array
    {
        return [
            'class' => $result->classMetrics->className,
            'file' => $result->classMetrics->filePath,
            'location' => [
                'startLine' => $result->classMetrics->startLine,
                'endLine' => $result->classMetrics->endLine,
            ],
            'isGodClass' => $result->isGodClass,
            'score' => $result->score,
            'metrics' => $result->classMetrics->metrics,
            'violations' => array_map(
                fn($v) => [
                    'message' => $v['message'],
                    'value' => $v['value'],
                    'threshold' => $v['threshold'],
                ],
                $result->violations
            ),
            'suggestions' => $result->suggestions,
        ];
    }
}
