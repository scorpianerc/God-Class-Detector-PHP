<?php

declare(strict_types=1);

namespace GodClass\Metrics;

use PhpParser\Node;
use PhpParser\Node\Expr\BinaryOp\BooleanAnd;
use PhpParser\Node\Expr\BinaryOp\BooleanOr;
use PhpParser\Node\Expr\BinaryOp\LogicalAnd;
use PhpParser\Node\Expr\BinaryOp\LogicalOr;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Stmt\Case_;
use PhpParser\Node\Stmt\Catch_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Do_;
use PhpParser\Node\Stmt\ElseIf_;
use PhpParser\Node\Stmt\For_;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\While_;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;

/**
 * Weighted Methods Count Calculator
 * 
 * Calculates the sum of cyclomatic complexity of all methods in a class.
 * Higher WMC indicates higher complexity and harder maintainability.
 */
class WMCCalculator implements MetricCalculatorInterface
{
    public function calculate(Class_ $class): float
    {
        $totalComplexity = 0;
        
        foreach ($class->stmts as $stmt) {
            if ($stmt instanceof ClassMethod) {
                $totalComplexity += $this->calculateMethodComplexity($stmt);
            }
        }
        
        return (float) $totalComplexity;
    }

    /**
     * Calculate cyclomatic complexity of a single method
     */
    private function calculateMethodComplexity(ClassMethod $method): int
    {
        // Base complexity is 1
        $complexity = 1;
        
        if ($method->stmts === null) {
            return $complexity;
        }
        
        $traverser = new NodeTraverser();
        $visitor = new class extends NodeVisitorAbstract {
            public int $complexity = 0;
            
            public function enterNode(Node $node): ?int
            {
                // Decision points that increase complexity
                if ($node instanceof If_
                    || $node instanceof ElseIf_
                    || $node instanceof While_
                    || $node instanceof Do_
                    || $node instanceof For_
                    || $node instanceof Foreach_
                    || $node instanceof Case_
                    || $node instanceof Catch_
                    || $node instanceof Ternary
                    || $node instanceof BooleanAnd
                    || $node instanceof BooleanOr
                    || $node instanceof LogicalAnd
                    || $node instanceof LogicalOr
                ) {
                    $this->complexity++;
                }
                
                return null;
            }
        };
        
        $traverser->addVisitor($visitor);
        $traverser->traverse($method->stmts);
        
        return $complexity + $visitor->complexity;
    }

    public function getName(): string
    {
        return 'WMC';
    }

    public function getDescription(): string
    {
        return 'Weighted Methods Count - Sum of cyclomatic complexity of all methods';
    }
}
