<?php

declare(strict_types=1);

namespace App\Tests;

use App\Repository\LeadRepository;
use App\Repository\PurchaseRepository;
use App\Repository\ReadingDeliveryRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class ReadingDeliveryRepositoryTest extends TestCase
{
    public function testExistsForPurchaseAndFindByLeadId(): void
    {
        $pdo = $this->createDatabase();
        $leads = new LeadRepository($pdo);
        $purchases = new PurchaseRepository($pdo);
        $deliveries = new ReadingDeliveryRepository($pdo);

        $leadId = $leads->findOrCreateMinimalByEmail('buyer@example.com', 'Buyer');
        $purchases->upsertByReceipt(
            $leadId,
            'CB-DEL-1',
            'SALE',
            'approved',
            'USD',
            37.00,
            [['sku' => 'smr-1']],
            [],
        );

        $purchaseId = (int) $pdo->query('SELECT id FROM purchases LIMIT 1')->fetchColumn();
        self::assertFalse($deliveries->hasCompletedDelivery($purchaseId));

        $deliveries->createPending($purchaseId, $leadId, 'readings/test.pdf');
        $deliveries->markGenerated($purchaseId);

        self::assertTrue($deliveries->hasCompletedDelivery($purchaseId));
        $row = $deliveries->findByLeadId($leadId);
        self::assertIsArray($row);
        self::assertSame('readings/test.pdf', $row['s3_object_key'] ?? null);
    }

    public function testNeedingDeliverySkipsUpsellRowsSoTheyCannotStarveBuyers(): void
    {
        $pdo = $this->createDatabase();
        $leads = new LeadRepository($pdo);
        $purchases = new PurchaseRepository($pdo);
        $deliveries = new ReadingDeliveryRepository($pdo);

        $leadId = $leads->findOrCreateMinimalByEmail('upsell@example.com', 'Upsell');
        for ($i = 1; $i <= 12; $i++) {
            $purchases->upsertByReceipt($leadId, 'CB-UP-' . $i, 'SALE', 'approved', 'USD', 27.00, [['sku' => 'mm-1-ds']], []);
        }
        $buyerId = $leads->findOrCreateMinimalByEmail('buyer@example.com', 'Buyer');
        $purchases->upsertByReceipt($buyerId, 'CB-FE-1', 'SALE', 'approved', 'USD', 19.00, [['sku' => 'smr-call-1']], []);
        $pdo->exec("UPDATE purchases SET created_at = '2026-12-08 10:00:00'");
        $pdo->exec("UPDATE purchases SET created_at = '2026-12-09 10:00:00' WHERE clickbank_receipt = 'CB-FE-1'");

        $rows = $deliveries->findPurchasesNeedingDeliverySince('2026-12-05 00:00:00', 10);

        self::assertCount(1, $rows);
        self::assertSame('CB-FE-1', $rows[0]['clickbank_receipt']);
    }

    public function testNeedingDeliveryRespectsLimitAndDeliveredRows(): void
    {
        $pdo = $this->createDatabase();
        $leads = new LeadRepository($pdo);
        $purchases = new PurchaseRepository($pdo);
        $deliveries = new ReadingDeliveryRepository($pdo);

        $leadId = $leads->findOrCreateMinimalByEmail('b@example.com', 'B');
        foreach (['A', 'B', 'C'] as $r) {
            $purchases->upsertByReceipt($leadId, 'CB-' . $r, 'SALE', 'approved', 'USD', 37.00, [['sku' => 'smr-1-wtsl']], []);
        }
        $pdo->exec("UPDATE purchases SET created_at = '2026-12-08 10:00:00'");
        $firstId = (int) $pdo->query("SELECT id FROM purchases WHERE clickbank_receipt = 'CB-A'")->fetchColumn();
        $deliveries->createPending($firstId, $leadId, 'readings/a.pdf');
        $deliveries->markGenerated($firstId);

        $rows = $deliveries->findPurchasesNeedingDeliverySince('2026-12-05 00:00:00', 1);

        self::assertCount(1, $rows);
        self::assertSame('CB-B', $rows[0]['clickbank_receipt']);
    }

    private function createDatabase(): PDO
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec(
            'CREATE TABLE leads (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                uuid TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                name TEXT NOT NULL,
                dob TEXT NOT NULL,
                gender TEXT NOT NULL,
                mirror_block_slug TEXT NULL,
                cards_json TEXT NOT NULL,
                reading_payload_json TEXT NULL,
                funnel_step TEXT NOT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
        $pdo->exec(
            'CREATE TABLE purchases (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                lead_id INTEGER NOT NULL,
                clickbank_receipt TEXT NULL UNIQUE,
                txn_type TEXT NULL,
                status TEXT NOT NULL DEFAULT "pending",
                currency TEXT NULL,
                amount REAL NULL,
                items_json TEXT NOT NULL,
                raw_ins_json TEXT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
        $pdo->exec(
            'CREATE TABLE reading_deliveries (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                purchase_id INTEGER NOT NULL UNIQUE,
                lead_id INTEGER NOT NULL,
                s3_object_key TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT "pending",
                generated_at TEXT NULL,
                emailed_at TEXT NULL,
                error_message TEXT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        return $pdo;
    }
}
