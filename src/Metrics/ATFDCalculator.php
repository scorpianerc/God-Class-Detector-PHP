<?php

declare(strict_types=1);

namespace GodClass\Metrics;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;

/**
 * Access to Foreign Data Calculator (ATFD)
 * 
 * Counts the number of external classes from which attributes are accessed.
 * High ATFD indicates strong coupling to other classes (violates encapsulation).
 */
class ATFDCalculator implements MetricCalculatorInterface
{
    public function calculate(Class_ $class): float
    {
        $foreignAccesses = [];
        
        $traverser = new NodeTraverser();
        $visitor = new class extends NodeVisitorAbstract {
            public array $foreignAccesses = [];
            
            public function enterNode(Node $node): ?int
            {
                // Property access on non-$this objects: $object->property
                if ($node instanceof PropertyFetch) {
                    if (!$this->isThisAccess($node->var)) {
                        $this->foreignAccesses[] = $this->getAccessKey($node);
                    }
                }
                
                // Getter method calls: $object->getProperty()
                if ($node instanceof MethodCall) {
                    if (!$this->isThisAccess($node->var)) {
                        $methodName = $node->name instanceof Node\Identifier 
                            ? $node->name->toString() 
                            : '';
                        
                        // Check if it's a getter (starts with get, is, has)
                        if (preg_match('/^(get|is|has)[A-Z]/', $methodName)) {
                            $this->foreignAccesses[] = $this->getAccessKey($node);
                        }
                    }
                }
                
                return null;
            }
            
            private function isThisAccess(Node $node): bool
            {
                return $node instanceof Variable && $node->name === 'this';
            }
            
            private function getAccessKey(Node $node): string
            {
                $startLine = $node->getStartLine();
                $endLine = $node->getEndLine();
                return "{$startLine}:{$endLine}";
            }
        };
        
        $traverser->addVisitor($visitor);
        $traverser->traverse($class->stmts);
        
        // Count unique accesses
        return (float) count(array_unique($visitor->foreignAccesses));
    }

    public function getName(): string
    {
        return 'ATFD';
    }

    public function getDescription(): string
    {
        return 'Access to Foreign Data - Number of external class attribute accesses';
    }
}
