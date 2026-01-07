<?php

declare(strict_types=1);

namespace GodClass\Metrics;

use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;

/**
 * Lines of Code Calculator
 * 
 * Counts the number of lines in a class definition.
 */
class LOCCalculator implements MetricCalculatorInterface
{
    public function calculate(Class_ $class): float
    {
        $startLine = $class->getStartLine();
        $endLine = $class->getEndLine();
        
        if ($startLine === -1 || $endLine === -1) {
            return 0.0;
        }
        
        return (float) ($endLine - $startLine + 1);
    }

    public function getName(): string
    {
        return 'LOC';
    }

    public function getDescription(): string
    {
        return 'Lines of Code - Total number of lines in the class';
    }
}
