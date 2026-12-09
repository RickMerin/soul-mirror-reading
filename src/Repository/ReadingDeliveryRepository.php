<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\ReadingProductSkus;
use PDO;

final class ReadingDeliveryRepository
{
    /** Rows scanned per call before filtering to main-reading orders. */
    private const SCAN_LIMIT = 500;

    public function __construct(private readonly PDO $pdo) {}

    public function hasCompletedDelivery(int $purchaseId): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT id FROM reading_deliveries
             WHERE purchase_id = :purchase_id AND status IN ('generated', 'emailed')
             LIMIT 1"
        );
        $stmt->execute([':purchase_id' => $purchaseId]);

        return $stmt->fetchColumn() !== false;
    }

    public function clearRetryableDelivery(int $purchaseId): void
    {
        $stmt = $this->pdo->prepare(
            "DELETE FROM reading_deliveries
             WHERE purchase_id = :purchase_id AND status IN ('failed', 'pending')"
        );
        $stmt->execute([':purchase_id' => $purchaseId]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findPurchaseRowForDelivery(int $purchaseId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT p.id AS purchase_id, p.lead_id, p.clickbank_receipt, p.items_json, p.status,
                    l.email, l.name, l.gender, l.cards_json, l.mirror_block_slug
             FROM purchases p
             INNER JOIN leads l ON l.id = p.lead_id
             WHERE p.id = :purchase_id
             LIMIT 1"
        );
        $stmt->execute([':purchase_id' => $purchaseId]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByLeadId(int $leadId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM reading_deliveries
             WHERE lead_id = :lead_id AND status IN ('generated', 'emailed')
             ORDER BY generated_at DESC
             LIMIT 1"
        );
        $stmt->execute([':lead_id' => $leadId]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return list<string>
     */
    public function findS3ObjectKeysByLeadId(int $leadId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT s3_object_key FROM reading_deliveries WHERE lead_id = :lead_id'
        );
        $stmt->execute([':lead_id' => $leadId]);

        $keys = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            $key = $row['s3_object_key'] ?? '';
            if (is_string($key) && $key !== '') {
                $keys[] = $key;
            }
        }

        return $keys;
    }

    /**
     * Seconds left in a release window (e.g. 7200 = 2h) measured from when the
     * reading became ready (generated_at). Computed entirely DB-side via NOW()
     * so it is timezone-safe. Returns 0 once the reading has been ready longer
     * than the window (i.e. existing buyers see no countdown).
     */
    public function unlockSecondsRemaining(int $leadId, int $windowSeconds): int
    {
        $window = max(0, $windowSeconds);
        $stmt = $this->pdo->prepare(
            "SELECT GREATEST(0, " . $window . " - TIMESTAMPDIFF(SECOND, generated_at, NOW())) AS s
             FROM reading_deliveries
             WHERE lead_id = :lead_id AND status IN ('generated', 'emailed') AND generated_at IS NOT NULL
             ORDER BY generated_at DESC
             LIMIT 1"
        );
        $stmt->execute([':lead_id' => $leadId]);
        $value = $stmt->fetchColumn();

        return $value === false ? 0 : (int) $value;
    }

    public function createPending(int $purchaseId, int $leadId, string $s3ObjectKey): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO reading_deliveries (purchase_id, lead_id, s3_object_key, status)
             VALUES (:purchase_id, :lead_id, :s3_object_key, :status)'
        );
        $stmt->execute([
            ':purchase_id' => $purchaseId,
            ':lead_id' => $leadId,
            ':s3_object_key' => $s3ObjectKey,
            ':status' => 'pending',
        ]);
    }

    public function markGenerated(int $purchaseId): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE reading_deliveries
             SET status = 'generated', generated_at = CURRENT_TIMESTAMP, error_message = NULL
             WHERE purchase_id = :purchase_id"
        );
        $stmt->execute([':purchase_id' => $purchaseId]);
    }

    public function markEmailed(int $purchaseId): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE reading_deliveries
             SET status = 'emailed', emailed_at = CURRENT_TIMESTAMP
             WHERE purchase_id = :purchase_id"
        );
        $stmt->execute([':purchase_id' => $purchaseId]);
    }

    public function markFailed(int $purchaseId, string $errorMessage): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE reading_deliveries
             SET status = 'failed', error_message = :error_message
             WHERE purchase_id = :purchase_id"
        );
        $stmt->execute([
            ':purchase_id' => $purchaseId,
            ':error_message' => substr($errorMessage, 0, 2000),
        ]);
    }

    /**
     * Approved main-reading purchases without a delivery row yet.
     *
     * @return list<array<string, mixed>>
     */
    public function findPurchasesAwaitingDelivery(int $limit = 50): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT p.id AS purchase_id, p.lead_id, p.clickbank_receipt, p.items_json,
                    l.email, l.name, l.gender, l.cards_json, l.mirror_block_slug
             FROM purchases p
             INNER JOIN leads l ON l.id = p.lead_id
             LEFT JOIN reading_deliveries d ON d.purchase_id = p.id
             WHERE d.id IS NULL
               AND p.status IN ('approved', 'complete', 'completed', 'active')
             ORDER BY p.created_at ASC
             LIMIT :limit"
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        return is_array($rows) ? $rows : [];
    }

    /**
     * Approved purchases created on or after $since with no completed delivery (no row, or a
     * pending/failed row). Used by the render queue; eligibility is checked by the caller.
     *
     * @return list<array<string, mixed>>
     */
    /**
     * Purchases that still need their reading PDF: main-reading orders only.
     *
     * Upsell, bump and rebill rows have no delivery row and never get one, so filtering them in
     * PHP (after a wide SQL scan) keeps them from filling the LIMIT and starving real buyers.
     * Fix 2026-12-10: the old LIMIT 10 was taken up by such rows and no buyer was queued after 2026-12-07.
     *
     * @return list<array<string, mixed>>
     */
    public function findPurchasesNeedingDeliverySince(string $since, int $limit = 20): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT p.id AS purchase_id, p.lead_id, p.clickbank_receipt, p.items_json,
                    l.email, l.name, l.gender, l.cards_json, l.mirror_block_slug
             FROM purchases p
             INNER JOIN leads l ON l.id = p.lead_id
             LEFT JOIN reading_deliveries d ON d.purchase_id = p.id
             WHERE (d.id IS NULL OR d.status IN ('pending', 'failed'))
               AND p.status IN ('approved', 'complete', 'completed', 'active')
               AND p.created_at >= :since
             ORDER BY p.created_at ASC
             LIMIT :scan"
        );
        $stmt->bindValue(':since', $since);
        $stmt->bindValue(':scan', self::SCAN_LIMIT, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();
        if (!is_array($rows)) {
            return [];
        }

        $out = [];
        foreach ($rows as $row) {
            $items = json_decode((string) ($row['items_json'] ?? ''), true);
            if (!is_array($items) || !ReadingProductSkus::purchaseIncludesMainReading($items)) {
                continue;
            }
            $out[] = $row;
            if (count($out) >= $limit) {
                break;
            }
        }

        return $out;
    }
}
