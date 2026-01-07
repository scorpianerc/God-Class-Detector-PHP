<?php

declare(strict_types=1);

namespace GodClass\Metrics;

use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Property;

/**
 * Attribute Count Calculator
 * 
 * Counts the total number of properties/attributes in a class.
 */
class AttributeCountCalculator implements MetricCalculatorInterface
{
    public function calculate(Class_ $class): float
    {
        $count = 0;
        
        foreach ($class->stmts as $stmt) {
            if ($stmt instanceof Property) {
                // Each Property node can have multiple property declarations
                $count += count($stmt->props);
            }
        }
        
        return (float) $count;
    }

    public function getName(): string
    {
        return 'AttributeCount';
    }

    public function getDescription(): string
    {
        return 'Attribute Count - Total number of properties in the class';
    }
}
