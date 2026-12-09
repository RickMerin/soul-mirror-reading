<?php

declare(strict_types=1);

namespace App\Application;

use App\Repository\ReadingDeliveryRepository;
use Throwable;

/**
 * File-based hand-off between the site and the GitHub "Render reading PDFs" workflow.
 *
 * The live host cannot render PDFs itself (no Chrome, exec() disabled) and the paid PDF API is
 * suspended. So the site writes each waiting buyer's personalized HTML to storage/render-queue/,
 * the workflow fetches it over FTPS, renders it with headless Chrome and uploads the PDF to
 * storage/render-done/, and {@see ingest()} stores it and notifies the buyer.
 * Both folders are blocked from web access by a deny-all .htaccess; only FTP can write PDFs in.
 */
final class ReadingRenderQueue
{
    /** Only purchases on or after this date are queued (earlier buyers are a separate decision). */
    public const QUEUE_SINCE = '2026-12-05 00:00:00';

    private const PRINT_CSS = '<style id="smr-print">@page{size:A4;margin:0}'
        . '@media print{body{padding:0!important;background:#0c0a08}'
        . '.page{break-after:page;margin:24px auto 0!important;box-shadow:none!important}}</style>';

    private readonly string $queueDir;

    private readonly string $doneDir;

    public function __construct(
        private readonly ReadingDeliveryOrchestrator $orchestrator,
        private readonly ReadingDeliveryRepository $deliveries,
        string $projectRoot,
    ) {
        $storage = $projectRoot . DIRECTORY_SEPARATOR . 'storage';
        $this->queueDir = $storage . DIRECTORY_SEPARATOR . 'render-queue';
        $this->doneDir = $storage . DIRECTORY_SEPARATOR . 'render-done';
    }

    /**
     * Stores every rendered PDF waiting in render-done/.
     *
     * @return array{delivered: list<int>, failed: list<int>}
     */
    public function ingest(): array
    {
        $result = ['delivered' => [], 'failed' => []];
        if (!is_dir($this->doneDir)) {
            return $result;
        }
        foreach (glob($this->doneDir . DIRECTORY_SEPARATOR . '*.pdf') ?: [] as $pdf) {
            $purchaseId = (int) basename($pdf, '.pdf');
            if ($purchaseId < 1 || (string) $purchaseId . '.pdf' !== basename($pdf)) {
                @unlink($pdf);
                continue;
            }
            try {
                $head = (string) file_get_contents($pdf, false, null, 0, 5);
                if ($head !== '%PDF-' || filesize($pdf) < 50_000) {
                    throw new \RuntimeException('Rendered file is not a complete PDF.');
                }
                $row = $this->deliveries->findPurchaseRowForDelivery($purchaseId);
                if ($row === null) {
                    throw new \RuntimeException('Purchase not found.');
                }
                $this->orchestrator->completeWithPdf($row, $pdf);
                $result['delivered'][] = $purchaseId;
                @unlink($this->queueDir . DIRECTORY_SEPARATOR . $purchaseId . '.html');
            } catch (Throwable $e) {
                $result['failed'][] = $purchaseId;
                error_log('render_queue: ingest purchase=' . $purchaseId . ' ' . $e::class . ' ' . substr($e->getMessage(), 0, 200));
            }
            @unlink($pdf);
        }

        return $result;
    }

    /**
     * Writes personalized HTML for buyers still waiting for their reading.
     *
     * @return list<int> purchase ids now in the queue
     */
    public function sweep(int $limit = 10): array
    {
        $this->ensureDir($this->queueDir);
        $this->ensureDir($this->doneDir);
        $queued = [];
        // Ask for more rows than we queue: a lead without three cards is skipped below and must not block others.
        foreach ($this->deliveries->findPurchasesNeedingDeliverySince(self::QUEUE_SINCE, $limit * 5) as $row) {
            if (count($queued) >= $limit) {
                break;
            }
            $purchaseId = (int) ($row['purchase_id'] ?? 0);
            $file = $this->queueDir . DIRECTORY_SEPARATOR . $purchaseId . '.html';
            if (is_file($file)) {
                $queued[] = $purchaseId;
                continue;
            }
            try {
                $prepared = $this->orchestrator->prepareFilledHtml($row);
                if ($prepared === null) {
                    continue;
                }
                $html = str_replace('</head>', self::PRINT_CSS . '</head>', $prepared['html']);
                if (file_put_contents($file, $html) !== false) {
                    @chmod($file, 0640);
                    $queued[] = $purchaseId;
                }
            } catch (Throwable $e) {
                error_log('render_queue: sweep purchase=' . $purchaseId . ' ' . $e::class . ' ' . substr($e->getMessage(), 0, 200));
            }
        }

        return $queued;
    }

    private function ensureDir(string $dir): void
    {
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new \RuntimeException('Unable to create ' . basename($dir) . ' directory.');
        }
        if (!is_file($dir . DIRECTORY_SEPARATOR . '.htaccess')) {
            file_put_contents($dir . DIRECTORY_SEPARATOR . '.htaccess', "Require all denied\nDeny from all\n");
        }
    }
}
