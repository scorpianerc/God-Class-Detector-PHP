<?php

declare(strict_types=1);

namespace GodClass\Metrics;

use PhpParser\Node;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Property;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;

/**
 * Tight Class Cohesion Calculator (TCC)
 * 
 * Measures the relative number of directly connected method pairs.
 * Two methods are connected if they both access at least one common attribute.
 * 
 * TCC = Number of directly connected method pairs / Total number of method pairs
 * Value ranges from 0 to 1 (1 = highly cohesive)
 */
class TCCCalculator implements MetricCalculatorInterface
{
    public function calculate(Class_ $class): float
    {
        // Get all properties
        $properties = $this->getProperties($class);
        
        if (empty($properties)) {
            return 1.0; // No properties means we can't measure cohesion this way
        }
        
        // Get methods and their property usage
        $methodPropertyUsage = $this->getMethodPropertyUsage($class, $properties);
        $methods = array_keys($methodPropertyUsage);
        $methodCount = count($methods);
        
        if ($methodCount <= 1) {
            return 1.0; // Single method or no methods = cohesive by default
        }
        
        // Calculate total possible pairs and connected pairs
        $totalPairs = ($methodCount * ($methodCount - 1)) / 2;
        $connectedPairs = 0;
        
        for ($i = 0; $i < $methodCount; $i++) {
            for ($j = $i + 1; $j < $methodCount; $j++) {
                $method1Props = $methodPropertyUsage[$methods[$i]];
                $method2Props = $methodPropertyUsage[$methods[$j]];
                
                // Check if methods share any property
                $sharedProps = array_intersect($method1Props, $method2Props);
                
                if (!empty($sharedProps)) {
                    $connectedPairs++;
                }
            }
        }
        
        if ($totalPairs === 0) {
            return 1.0;
        }
        
        return round($connectedPairs / $totalPairs, 4);
    }

    /**
     * Get all property names in the class
     */
    private function getProperties(Class_ $class): array
    {
        $properties = [];
        
        foreach ($class->stmts as $stmt) {
            if ($stmt instanceof Property) {
                foreach ($stmt->props as $prop) {
                    $properties[] = $prop->name->toString();
                }
            }
        }
        
        return $properties;
    }

    /**
     * Get property usage for each method
     */
    private function getMethodPropertyUsage(Class_ $class, array $properties): array
    {
        $usage = [];
        
        foreach ($class->stmts as $stmt) {
            if ($stmt instanceof ClassMethod) {
                $methodName = $stmt->name->toString();
                $usage[$methodName] = $this->findPropertyAccesses($stmt, $properties);
            }
        }
        
        return $usage;
    }

    /**
     * Find all property accesses in a method
     */
    private function findPropertyAccesses(ClassMethod $method, array $properties): array
    {
        $usedProperties = [];
        
        if ($method->stmts === null) {
            return $usedProperties;
        }
        
        $traverser = new NodeTraverser();
        $visitor = new class($properties) extends NodeVisitorAbstract {
            public array $usedProperties = [];
            private array $classProperties;
            
            public function __construct(array $classProperties)
            {
                $this->classProperties = $classProperties;
            }
            
            public function enterNode(Node $node): ?int
            {
                // Check for $this->property access
                if ($node instanceof PropertyFetch
                    && $node->var instanceof Variable
                    && $node->var->name === 'this'
                    && $node->name instanceof Node\Identifier
                ) {
                    $propName = $node->name->toString();
                    if (in_array($propName, $this->classProperties, true)) {
                        $this->usedProperties[$propName] = true;
                    }
                }
                
                return null;
            }
        };
        
        $traverser->addVisitor($visitor);
        $traverser->traverse($method->stmts);
        
        return array_keys($visitor->usedProperties);
    }

    public function getName(): string
    {
        return 'TCC';
    }

    public function getDescription(): string
    {
        return 'Tight Class Cohesion - Ratio of directly connected method pairs (0-1)';
    }
}
