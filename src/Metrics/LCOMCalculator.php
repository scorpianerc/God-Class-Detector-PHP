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
 * Lack of Cohesion of Methods Calculator (LCOM)
 * 
 * Measures how cohesive the methods in a class are based on shared attribute usage.
 * Higher LCOM indicates lower cohesion (methods don't share attributes).
 * 
 * LCOM = Number of method pairs not sharing attributes - Number of method pairs sharing attributes
 * If result is negative, LCOM = 0
 */
class LCOMCalculator implements MetricCalculatorInterface
{
    public function calculate(Class_ $class): float
    {
        // Get all properties
        $properties = $this->getProperties($class);
        
        if (empty($properties)) {
            return 0.0;
        }
        
        // Get methods and their property usage
        $methodPropertyUsage = $this->getMethodPropertyUsage($class, $properties);
        $methods = array_keys($methodPropertyUsage);
        $methodCount = count($methods);
        
        if ($methodCount <= 1) {
            return 0.0;
        }
        
        // Calculate pairs sharing and not sharing attributes
        $sharingPairs = 0;
        $notSharingPairs = 0;
        
        for ($i = 0; $i < $methodCount; $i++) {
            for ($j = $i + 1; $j < $methodCount; $j++) {
                $method1Props = $methodPropertyUsage[$methods[$i]];
                $method2Props = $methodPropertyUsage[$methods[$j]];
                
                // Check if methods share any property
                $sharedProps = array_intersect($method1Props, $method2Props);
                
                if (!empty($sharedProps)) {
                    $sharingPairs++;
                } else {
                    $notSharingPairs++;
                }
            }
        }
        
        $lcom = $notSharingPairs - $sharingPairs;
        
        return (float) max(0, $lcom);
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
        return 'LCOM';
    }

    public function getDescription(): string
    {
        return 'Lack of Cohesion of Methods - Measures how related methods are through shared attributes';
    }
}
