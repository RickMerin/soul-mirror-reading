<?php

declare(strict_types=1);

namespace App\Services;

use App\Application\ReadingDeliveryFactory;
use App\Config\AppConfig;
use App\Domain\ReadingProductSkus;
use App\Infrastructure\DatabaseConnection;
use GuzzleHttp\Client;
use Throwable;

/**
 * Queues personalized PDF generation without blocking the caller's response.
 *
 * Prefers a background CLI process. On hosts where exec() is disabled (the live cPanel host,
 * PHP-FPM, where PHP_BINARY is php-fpm and cannot run a script), the delivery runs in this same
 * request after the response has been sent to the client (fastcgi_finish_request).
 */
final class ReadingDeliveryTrigger
{
    public function __construct(private readonly string $projectRoot) {}

    public function queuePurchaseDelivery(int $purchaseId): void
    {
        if ($purchaseId < 1) {
            return;
        }

        if (!self::canSpawnCliProcess()) {
            $this->deliverAfterResponse($purchaseId);

            return;
        }

        $php = PHP_BINARY;
        $script = $this->projectRoot . DIRECTORY_SEPARATOR . 'scripts' . DIRECTORY_SEPARATOR . 'deliver-reading-one.php';
        if (!is_readable($script)) {
            error_log('ReadingDeliveryTrigger: deliver-reading-one.php missing');

            return;
        }

        $cmd = escapeshellarg($php)
            . ' ' . escapeshellarg($script)
            . ' --purchase-id=' . (string) $purchaseId;

        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            pclose(popen('start /B "" ' . $cmd, 'r'));

            return;
        }

        exec($cmd . ' > /dev/null 2>&1 &');
    }

    public static function canSpawnCliProcess(): bool
    {
        if (!function_exists('exec')) {
            return false;
        }
        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
        if (in_array('exec', $disabled, true)) {
            return false;
        }

        // Under PHP-FPM / LiteSpeed, PHP_BINARY is the FPM/LSAPI binary, not a CLI interpreter.
        return PHP_SAPI === 'cli' || !preg_match('/(php-fpm|lsphp)[0-9.]*$/', PHP_BINARY);
    }

    private function deliverAfterResponse(int $purchaseId): void
    {
        $projectRoot = $this->projectRoot;
        register_shutdown_function(static function () use ($purchaseId, $projectRoot): void {
            if (function_exists('fastcgi_finish_request')) {
                @fastcgi_finish_request();
            }
            ignore_user_abort(true);
            @set_time_limit(300);
            try {
                $config = AppConfig::load($projectRoot);
                if (!$config->hasDatabaseConfig()) {
                    return;
                }
                $pdo = DatabaseConnection::fromConfig($config);
                $http = new Client($config->guzzleClientConfig());
                ReadingDeliveryFactory::orchestrator($config, $pdo, $http, $projectRoot)
                    ->deliverForPurchaseId($purchaseId);
            } catch (Throwable $e) {
                error_log('ReadingDeliveryTrigger: in-process delivery failed purchase=' . $purchaseId . ' ' . $e::class . ' ' . substr($e->getMessage(), 0, 300));
            }
        });
    }

    /**
     * @param array<int, array<string, mixed>> $lineItems
     */
    public static function shouldDeliverForApprovedPurchase(string $status, array $lineItems): bool
    {
        if (!in_array(strtolower(trim($status)), ['approved', 'complete', 'completed', 'active'], true)) {
            return false;
        }

        return ReadingProductSkus::purchaseIncludesMainReading($lineItems);
    }
}
