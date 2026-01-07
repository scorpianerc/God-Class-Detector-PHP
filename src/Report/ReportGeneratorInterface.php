<?php

declare(strict_types=1);

namespace GodClass\Report;

use GodClass\Detector\DetectionResult;

/**
 * Interface for report generators
 */
interface ReportGeneratorInterface
{
    /**
     * Generate a report from detection results
     * 
     * @param DetectionResult[] $results
     */
    public function generate(array $results): string;
}
