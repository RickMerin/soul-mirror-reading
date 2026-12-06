<?php

declare(strict_types=1);

namespace App\Tests;

use App\Application\ReadingRenderQueue;
use PHPUnit\Framework\TestCase;

final class ReadingRenderQueueTest extends TestCase
{
    public function testQueueStartsAtCallFunnelLaunchWindow(): void
    {
        self::assertSame('2026-12-05 00:00:00', ReadingRenderQueue::QUEUE_SINCE);
    }
}
