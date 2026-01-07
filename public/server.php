<?php

declare(strict_types=1);

/**
 * Web Server Entry Point
 * 
 * Start with: php -S localhost:8080 -t public public/server.php
 */

require_once __DIR__ . '/../vendor/autoload.php';

use GodClass\Analyzer\ClassAnalyzer;
use GodClass\Config\ThresholdConfig;
use GodClass\Detector\GodClassDetector;

// CORS headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Production Layout: Suppress errors to avoid invalid JSON, Log them instead
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('memory_limit', '512M'); // Increase memory for large file analysis
ini_set('max_execution_time', '300'); // 5 minutes timeout

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Parse request URI
$uri = $_SERVER['REQUEST_URI'];
$path = parse_url($uri, PHP_URL_PATH);

// Route requests
switch ($path) {
    case '/':
    case '/index.html':
        serveStaticFile(__DIR__ . '/index.html');
        break;
        
    case '/api/analyze-upload':
        handleUpload();
        break;
        
    case '/api/analyze-github':
        handleGithub();
        break;
        
    default:
        $filePath = __DIR__ . $path;
        if (file_exists($filePath) && is_file($filePath)) {
            serveStaticFile($filePath);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Not found']);
        }
}

function serveStaticFile(string $path): void
{
    $mimeTypes = [
        'html' => 'text/html',
        'css' => 'text/css',
        'js' => 'application/javascript',
        'json' => 'application/json',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'ico' => 'image/x-icon',
    ];

    $ext = pathinfo($path, PATHINFO_EXTENSION);
    header('Content-Type: ' . ($mimeTypes[$ext] ?? 'application/octet-stream'));
    readfile($path);
}

function handleUpload(): void
{
    header('Content-Type: application/json');

    if (!isset($_FILES['file'])) {
        http_response_code(400);
        echo json_encode(['error' => 'No file uploaded']);
        return;
    }

    $file = $_FILES['file'];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo json_encode(['error' => 'Upload failed']);
        return;
    }

    if (pathinfo($file['name'], PATHINFO_EXTENSION) !== 'zip') {
        http_response_code(400);
        echo json_encode(['error' => 'Only ZIP files are allowed']);
        return;
    }

    $tempDir = sys_get_temp_dir() . '/godclass_' . uniqid();
    mkdir($tempDir, 0755, true);

    try {
        $zip = new ZipArchive();
        if ($zip->open($file['tmp_name']) !== true) {
            throw new Exception('Failed to open ZIP file');
        }
        
        $zip->extractTo($tempDir);
        $zip->close();

        $results = analyzeDirectory($tempDir);
        echo json_encode($results);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    } finally {
        deleteDirectory($tempDir);
    }
}

function handleGithub(): void
{
    header('Content-Type: application/json');

    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['url']) || empty($input['url'])) {
        http_response_code(400);
        echo json_encode(['error' => 'GitHub URL is required']);
        return;
    }

    $url = $input['url'];
    $branch = $input['branch'] ?? 'main';

    // Parse GitHub URL
    if (!preg_match('#github\.com/([^/]+)/([^/]+)#', $url, $matches)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid GitHub URL format. Use: https://github.com/username/repository']);
        return;
    }

    $owner = $matches[1];
    $repo = rtrim($matches[2], '.git');

    $zipUrl = "https://github.com/{$owner}/{$repo}/archive/refs/heads/{$branch}.zip";
    
    $tempDir = sys_get_temp_dir() . '/godclass_' . uniqid();
    $tempZip = $tempDir . '.zip';
    
    mkdir($tempDir, 0755, true);

    try {
        // Use cURL for better SSL handling
        $zipContent = downloadWithCurl($zipUrl);
        
        if ($zipContent === false) {
            throw new Exception("Gagal mengunduh repository. Pastikan URL dan branch benar, serta repository bersifat public.");
        }

        file_put_contents($tempZip, $zipContent);

        $zip = new ZipArchive();
        if ($zip->open($tempZip) !== true) {
            throw new Exception('Failed to open downloaded ZIP');
        }
        
        $zip->extractTo($tempDir);
        $zip->close();

        $results = analyzeDirectory($tempDir);
        echo json_encode($results);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    } finally {
        @unlink($tempZip);
        deleteDirectory($tempDir);
    }
}

/**
 * Download URL using cURL with proper SSL handling
 */
function downloadWithCurl(string $url): string|false
{
    $ch = curl_init();
    
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_USERAGENT => 'GodClassDetector/1.0',
        CURLOPT_SSL_VERIFYPEER => false, // For development - disable SSL verification
        CURLOPT_SSL_VERIFYHOST => 0,
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    
    curl_close($ch);
    
    if ($response === false || $httpCode !== 200) {
        error_log("cURL error: $error, HTTP code: $httpCode");
        return false;
    }
    
    return $response;
}

function analyzeDirectory(string $directory): array
{
    $analyzer = new ClassAnalyzer();
    $detector = new GodClassDetector(new ThresholdConfig());

    $classes = $analyzer->analyzeDirectory($directory);
    $detectionResults = $detector->detectAll($classes);

    $godClassCount = count(array_filter($detectionResults, fn($r) => $r->isGodClass));

    return [
        'summary' => [
            'totalClassesAnalyzed' => count($classes),
            'classesInReport' => count($detectionResults),
            'godClassesFound' => $godClassCount,
            'cleanClasses' => count($classes) - $godClassCount,
            'generatedAt' => date('Y-m-d H:i:s'),
        ],
        'results' => array_map(function ($result) use ($directory) {
            $file = str_replace($directory, '', $result->classMetrics->filePath);
            $file = ltrim(str_replace('\\', '/', $file), '/');
            
            return [
                'class' => $result->classMetrics->className,
                'file' => $file,
                'location' => [
                    'startLine' => $result->classMetrics->startLine,
                    'endLine' => $result->classMetrics->endLine,
                ],
                'isGodClass' => $result->isGodClass,
                'score' => $result->score,
                'metrics' => $result->classMetrics->metrics,
                'violations' => array_map(
                    fn($v) => [
                        'message' => $v['message'],
                        'value' => $v['value'],
                        'threshold' => $v['threshold'],
                    ],
                    $result->violations
                ),
                'suggestions' => $result->suggestions,
            ];
        }, $detectionResults),
    ];
}

function deleteDirectory(string $dir): void
{
    if (!is_dir($dir)) return;
    
    foreach (scandir($dir) as $item) {
        if ($item === '.' || $item === '..') continue;
        $path = $dir . DIRECTORY_SEPARATOR . $item;
        is_dir($path) ? deleteDirectory($path) : unlink($path);
    }
    rmdir($dir);
}
