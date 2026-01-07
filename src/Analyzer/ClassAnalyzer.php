<?php

declare(strict_types=1);

namespace GodClass\Analyzer;

use GodClass\Metrics\ATFDCalculator;
use GodClass\Metrics\AttributeCountCalculator;
use GodClass\Metrics\LCOMCalculator;
use GodClass\Metrics\LOCCalculator;
use GodClass\Metrics\MethodCountCalculator;
use GodClass\Metrics\MetricCalculatorInterface;
use GodClass\Metrics\TCCCalculator;
use GodClass\Metrics\WMCCalculator;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;
use PhpParser\ParserFactory;
use PhpParser\Error;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Result of class analysis
 */
class ClassMetrics
{
    public function __construct(
        public string $className,
        public string $filePath,
        public int $startLine,
        public int $endLine,
        public array $metrics,
    ) {}
}

/**
 * Main class analyzer - parses PHP files and calculates metrics
 */
class ClassAnalyzer
{
    /** @var MetricCalculatorInterface[] */
    private array $calculators;

    public function __construct()
    {
        $this->calculators = [
            new WMCCalculator(),
            new LCOMCalculator(),
            new ATFDCalculator(),
            new TCCCalculator(),
            new LOCCalculator(),
            new MethodCountCalculator(),
            new AttributeCountCalculator(),
        ];
    }

    /**
     * Analyze a single PHP file
     * 
     * @return ClassMetrics[]
     */
    public function analyzeFile(string $filePath): array
    {
        if (!file_exists($filePath)) {
            throw new \InvalidArgumentException("File not found: {$filePath}");
        }

        $code = file_get_contents($filePath);
        
        return $this->analyzeCode($code, $filePath);
    }

    /**
     * Analyze PHP code string
     * 
     * @return ClassMetrics[]
     */
    public function analyzeCode(string $code, string $filePath = 'unknown'): array
    {
        $parser = (new ParserFactory())->createForNewestSupportedVersion();
        
        try {
            $ast = $parser->parse($code);
        } catch (Error $e) {
            throw new \RuntimeException("Parse error in {$filePath}: " . $e->getMessage());
        }

        if ($ast === null) {
            return [];
        }

        // Extract all class nodes
        $classes = $this->extractClasses($ast);
        
        $results = [];
        foreach ($classes as $classInfo) {
            $results[] = $this->analyzeClass($classInfo['node'], $classInfo['namespace'], $filePath);
        }

        return $results;
    }

    /**
     * Analyze a directory of PHP files
     * 
     * @return ClassMetrics[]
     */
    public function analyzeDirectory(string $directory): array
    {
        if (!is_dir($directory)) {
            throw new \InvalidArgumentException("Directory not found: {$directory}");
        }

        $results = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory)
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                try {
                    $fileResults = $this->analyzeFile($file->getPathname());
                    $results = array_merge($results, $fileResults);
                } catch (\Exception $e) {
                    // Skip files that can't be parsed
                    continue;
                }
            }
        }

        return $results;
    }

    /**
     * Extract class nodes from AST
     */
    private function extractClasses(array $ast): array
    {
        $classes = [];
        
        $traverser = new NodeTraverser();
        $visitor = new class extends NodeVisitorAbstract {
            public array $classes = [];
            private ?string $currentNamespace = null;

            public function enterNode($node): ?int
            {
                if ($node instanceof Namespace_) {
                    $this->currentNamespace = $node->name?->toString();
                }

                if ($node instanceof Class_) {
                    $this->classes[] = [
                        'node' => $node,
                        'namespace' => $this->currentNamespace,
                    ];
                }

                return null;
            }

            public function leaveNode($node): ?int
            {
                if ($node instanceof Namespace_) {
                    $this->currentNamespace = null;
                }
                return null;
            }
        };

        $traverser->addVisitor($visitor);
        $traverser->traverse($ast);

        return $visitor->classes;
    }

    /**
     * Analyze a single class node
     */
    private function analyzeClass(Class_ $class, ?string $namespace, string $filePath): ClassMetrics
    {
        $className = $class->name?->toString() ?? 'Anonymous';
        if ($namespace) {
            $className = $namespace . '\\' . $className;
        }

        $metrics = [];
        foreach ($this->calculators as $calculator) {
            $metrics[$calculator->getName()] = $calculator->calculate($class);
        }

        return new ClassMetrics(
            className: $className,
            filePath: $filePath,
            startLine: $class->getStartLine(),
            endLine: $class->getEndLine(),
            metrics: $metrics,
        );
    }
}
