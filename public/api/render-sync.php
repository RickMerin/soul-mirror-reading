<?php

declare(strict_types=1);

/**
 * Called by the GitHub "Render reading PDFs" workflow before and after it renders.
 * Ingests any PDFs uploaded to storage/render-done/ and queues HTML for waiting buyers.
 * Safe to call anonymously: it only processes files that FTP put there, returns counts only,
 * and is throttled to one run at a time.
 */

use App\Application\ReadingDeliveryFactory;
use App\Application\ReadingRenderQueue;
use App\Config\AppConfig;
use App\Infrastructure\DatabaseConnection;
use App\Repository\ReadingDeliveryRepository;
use GuzzleHttp\Client;

$projectRoot = dirname(__DIR__, 2);
require $projectRoot . '/vendor/autoload.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

$lock = fopen(sys_get_temp_dir() . '/smr-render-sync.lock', 'c');
if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
    http_response_code(429);
    echo json_encode(['error' => 'Busy.']);
    exit;
}

set_time_limit(170);
try {
    $config = AppConfig::load($projectRoot);
    $pdo = DatabaseConnection::fromConfig($config);
    $orchestrator = ReadingDeliveryFactory::orchestrator($config, $pdo, new Client($config->guzzleClientConfig()), $projectRoot);
    $queue = new ReadingRenderQueue($orchestrator, new ReadingDeliveryRepository($pdo), $projectRoot);
    $ingested = $queue->ingest();
    $queued = $queue->sweep(10);
    echo json_encode([
        'delivered' => count($ingested['delivered']),
        'failed' => count($ingested['failed']),
        'queued' => count($queued),
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    error_log('render-sync.php failed: ' . $e::class . ' ' . substr($e->getMessage(), 0, 200));
    echo json_encode(['error' => 'Sync failed.']);
}
