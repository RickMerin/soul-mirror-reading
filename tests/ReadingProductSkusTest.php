<?php

declare(strict_types=1);

namespace App\Tests;

use App\Domain\ReadingProductSkus;
use PHPUnit\Framework\TestCase;

final class ReadingProductSkusTest extends TestCase
{
    public function testPurchaseIncludesMainReadingMatchesSmrSku(): void
    {
        self::assertTrue(ReadingProductSkus::purchaseIncludesMainReading([
            ['sku' => 'smr-1-w'],
        ]));
    }

    public function testPurchaseIncludesMainReadingIgnoresRitualSku(): void
    {
        self::assertFalse(ReadingProductSkus::purchaseIncludesMainReading([
            ['sku' => 'srp-1'],
        ]));
    }

    /**
     * Live-chat funnel front-ends sell the same $37 reading under separate SKUs; they must deliver.
     */
    public function testPurchaseIncludesMainReadingMatchesLiveChatFrontEnds(): void
    {
        self::assertTrue(ReadingProductSkus::purchaseIncludesMainReading([
            ['sku' => 'smr-1-w-lc'],
        ]));
        self::assertTrue(ReadingProductSkus::purchaseIncludesMainReading([
            ['sku' => 'smr-1-l-lc'],
        ]));
    }

    /**
     * /call/ funnel front-end sells the same $37 reading under its own SKU; it must deliver.
     */
    public function testPurchaseIncludesMainReadingMatchesCallFrontEnd(): void
    {
        self::assertTrue(ReadingProductSkus::purchaseIncludesMainReading([
            ['item' => 'SMR-CALL-1'],
        ]));
    }

    /**
     * Exit-offer front-ends sell the same reading at a discount; they must deliver too.
     */
    public function testPurchaseIncludesMainReadingMatchesExitOffers(): void
    {
        self::assertTrue(ReadingProductSkus::purchaseIncludesMainReading([['sku' => 'smr-1-exit']]));
        self::assertTrue(ReadingProductSkus::purchaseIncludesMainReading([['item' => 'smr-1-exit-l']]));
    }

    /**
     * /call/ exit offer item sells the same reading at $9; it must deliver.
     */
    public function testPurchaseIncludesMainReadingMatchesCallExit(): void
    {
        self::assertTrue(ReadingProductSkus::purchaseIncludesMainReading([['item' => 'SMR-CALL-EXIT']]));
    }
}
