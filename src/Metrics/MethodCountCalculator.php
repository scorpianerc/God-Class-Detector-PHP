<?php

declare(strict_types=1);

namespace GodClass\Metrics;

use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;

/**
 * Method Count Calculator
 * 
 * Counts the total number of methods in a class.
 */
class MethodCountCalculator implements MetricCalculatorInterface
{
    public function calculate(Class_ $class): float
    {
        $count = 0;
        
        foreach ($class->stmts as $stmt) {
            if ($stmt instanceof ClassMethod) {
                $count++;
            }
        }
        
        return (float) $count;
    }

    public function getName(): string
    {
        return 'MethodCount';
    }

    public function getDescription(): string
    {
        return 'Method Count - Total number of methods in the class';
    }
}
