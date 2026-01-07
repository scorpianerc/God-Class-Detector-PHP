<?php

declare(strict_types=1);

namespace GodClass\Metrics;

use PhpParser\Node\Stmt\Class_;

/**
 * Interface for all metric calculators
 */
interface MetricCalculatorInterface
{
    /**
     * Calculate the metric value for a given class
     */
    public function calculate(Class_ $class): float;

    /**
     * Get the name of this metric
     */
    public function getName(): string;

    /**
     * Get a description of what this metric measures
     */
    public function getDescription(): string;
}
