<?php

declare(strict_types=1);

/**
 * Owner-only delivery health check for the reading PDF pipeline.
 *
 * GET /api/delivery-status.php?t=TOKEN                       read-only report (no buyer emails or names)
 * GET /api/delivery-status.php?t=TOKEN&deliver=PURCHASE_ID   run one delivery synchronously and report the result
 *
 * The token itself is never stored here: only its SHA-256 hash.
 */

use App\Application\ReadingDeliveryFactory;
use App\Config\AppConfig;
use App\Infrastructure\DatabaseConnection;
use App\Services\PdfGeneratorApiClient;
use App\Services\S3ReadingStorage;
use GuzzleHttp\Client;

const DELIVERY_STATUS_TOKEN_SHA256 = '1c0430b2973aface988eea833fa33f6a0e655a8362120c372506c5987ed7179c';

$projectRoot = dirname(__DIR__, 2);
require $projectRoot . '/vendor/autoload.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

$token = isset($_GET['t']) && is_string($_GET['t']) ? $_GET['t'] : '';
if ($token === '' || !hash_equals(DELIVERY_STATUS_TOKEN_SHA256, hash('sha256', $token))) {
    http_response_code(404);
    echo json_encode(['error' => 'Not found.']);
    exit;
}

set_time_limit(180);
$out = [];

// Owner QA: stream one stored reading PDF (?pdf=PURCHASE_ID).
$pdfId = isset($_GET['pdf']) ? (int) $_GET['pdf'] : 0;
if ($pdfId > 0) {
    $cfg = AppConfig::load($projectRoot);
    $db = DatabaseConnection::fromConfig($cfg);
    $st = $db->prepare("SELECT s3_object_key FROM reading_deliveries WHERE purchase_id = ? AND status IN ('generated','emailed')");
    $st->execute([$pdfId]);
    $key = (string) $st->fetchColumn();
    $path = $key !== '' ? (new S3ReadingStorage($cfg))->localPathFor($key) : null;
    if ($path === null) {
        http_response_code(404);
        echo json_encode(['error' => 'No stored PDF for that purchase.']);
        exit;
    }
    header('Content-Type: application/pdf');
    header('Content-Length: ' . (string) filesize($path));
    readfile($path);
    exit;
}

$disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
$out['php'] = [
    'version' => PHP_VERSION,
    'sapi' => PHP_SAPI,
    'binary' => PHP_BINARY,
    'exec_available' => function_exists('exec') && !in_array('exec', $disabled, true),
    'max_execution_time' => ini_get('max_execution_time'),
];

$config = AppConfig::load($projectRoot);
$out['config'] = [
    'database' => $config->hasDatabaseConfig(),
    's3' => (new S3ReadingStorage($config))->usesS3(),
    'pdf_storage_ready' => (new S3ReadingStorage($config))->isConfigured(),
    'background_process' => \App\Services\ReadingDeliveryTrigger::canSpawnCliProcess(),
    'kit_api_key' => $config->kitApiKey !== '',
    'delivery_cron_key' => $config->deliveryCronKey !== '',
    'kit_tag_reading_delivered' => $config->kitTagNameReadingDelivered,
];
try {
    $out['config']['pdf_generator_api'] = (new PdfGeneratorApiClient($config, new Client()))->isConfigured();
} catch (Throwable $e) {
    $out['config']['pdf_generator_api'] = 'error: ' . $e::class;
}

$template = $projectRoot . '/storage/templates/Soul-Mirror-Reading-FINAL.html';
$work = $projectRoot . '/storage/pdf-work';
$out['files'] = [
    'template_readable' => is_readable($template),
    'template_has_clearing_practice' => is_readable($template) && str_contains((string) file_get_contents($template), 'Clearing Practice'),
    'worker_script_readable' => is_readable($projectRoot . '/scripts/deliver-reading-one.php'),
    'pdf_work_dir_exists' => is_dir($work),
    'pdf_work_dir_writable' => is_dir($work) ? is_writable($work) : is_writable($projectRoot . '/storage'),
];

try {
    $pdo = DatabaseConnection::fromConfig($config);
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $out['db']['tables'] = $tables;
    $cols = $pdo->query('SHOW COLUMNS FROM leads')->fetchAll(PDO::FETCH_COLUMN);
    $out['db']['leads_has_mirror_block_slug'] = in_array('mirror_block_slug', $cols, true);

    $out['recent_purchases'] = [];
    $hasDeliveries = in_array('reading_deliveries', $tables, true);
    $sql = 'SELECT p.id, p.clickbank_receipt, p.status, p.items_json, p.created_at, '
        . 'JSON_LENGTH(l.cards_json) AS cards, l.mirror_block_slug'
        . ($hasDeliveries ? ', d.status AS delivery_status, LEFT(d.error_message, 400) AS delivery_error, d.generated_at, d.emailed_at' : '')
        . ' FROM purchases p INNER JOIN leads l ON l.id = p.lead_id'
        . ($hasDeliveries ? ' LEFT JOIN reading_deliveries d ON d.purchase_id = p.id' : '')
        . ' WHERE p.created_at >= NOW() - INTERVAL 10 DAY ORDER BY p.id DESC LIMIT 40';
    foreach ($pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $items = json_decode((string) $row['items_json'], true);
        $skus = [];
        foreach (is_array($items) ? $items : [] as $it) {
            if (is_array($it)) {
                $skus[] = $it['sku'] ?? $it['item'] ?? $it['itemNo'] ?? $it['productSku'] ?? '?';
            }
        }
        unset($row['items_json']);
        $row['skus'] = $skus;
        $row['item_keys'] = array_map(static fn ($it) => is_array($it) ? array_keys($it) : gettype($it), is_array($items) ? $items : []);
        $row['main_reading'] = \App\Domain\ReadingProductSkus::purchaseIncludesMainReading(is_array($items) ? $items : []);
        $out['recent_purchases'][] = $row;
    }
    if ($hasDeliveries) {
        $out['delivery_counts'] = $pdo->query('SELECT status, COUNT(*) AS n, MAX(created_at) AS last FROM reading_deliveries GROUP BY status')->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Throwable $e) {
    $out['db_error'] = $e::class . ': ' . substr($e->getMessage(), 0, 400);
}

$deliver = isset($_GET['deliver']) ? (int) $_GET['deliver'] : 0;
if ($deliver > 0 && isset($pdo)) {
    try {
        $orchestrator = ReadingDeliveryFactory::orchestrator($config, $pdo, new Client($config->guzzleClientConfig()), $projectRoot);
        $out['deliver'] = ['purchase_id' => $deliver, 'result' => $orchestrator->deliverForPurchaseId($deliver) ? 'delivered' : 'skipped (not eligible or already delivered)'];
    } catch (Throwable $e) {
        $out['deliver'] = ['purchase_id' => $deliver, 'error' => $e::class . ': ' . substr($e->getMessage(), 0, 600)];
    }
}

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
