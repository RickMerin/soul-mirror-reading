<?php

/**
 * Architecture: Clean Architecture
 * Layer: Tests
 * Module under test: App\Domain\LeadTagResolver
 * Design Patterns: Data Provider, pure unit test (no fakes needed, no Kit or HTTP)
 * Rationale:
 * - The funnel -> Kit lead tag policy is pure Domain logic, so it is tested directly with plain strings.
 */

declare(strict_types=1);

namespace App\Tests;

use App\Domain\LeadTagResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LeadTagResolverTest extends TestCase
{
    private function resolver(): LeadTagResolver
    {
        return new LeadTagResolver('soul-mirror-leads', 'soul-mirror-love-leads', 'soul-mirror-call-leads');
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function funnelProvider(): array
    {
        return [
            'root (no funnel)' => ['', ['soul-mirror-leads']],
            'wealth' => ['wealth/', ['soul-mirror-leads']],
            'wealth-v2' => ['wealth-v2/', ['soul-mirror-leads']],
            'wealth-direct' => ['wealth-direct/', ['soul-mirror-leads']],
            'love' => ['love/', ['soul-mirror-love-leads']],
            'love uppercase padded' => ['  LOVE/ ', ['soul-mirror-love-leads']],
            'call' => ['call/', ['soul-mirror-call-leads', 'soul-mirror-leads']],
            'call uppercase no slash' => ['Call', ['soul-mirror-call-leads', 'soul-mirror-leads']],
        ];
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('funnelProvider')]
    public function testTagsForFunnel(string $funnel, array $expected): void
    {
        $this->assertSame($expected, $this->resolver()->tagsForFunnel($funnel));
    }

    public function testCallTagIsAppliedBeforeSharedWealthTag(): void
    {
        $tags = $this->resolver()->tagsForFunnel('call/');
        $this->assertSame('soul-mirror-call-leads', $tags[0]);
        $this->assertSame('soul-mirror-leads', $tags[1]);
    }

    public function testEmptyCallTagFallsBackToSharedTagOnly(): void
    {
        $r = new LeadTagResolver('soul-mirror-leads', 'soul-mirror-love-leads', '');
        $this->assertSame(['soul-mirror-leads'], $r->tagsForFunnel('call/'));
    }

    public function testDuplicateTagNamesAreAppliedOnce(): void
    {
        $r = new LeadTagResolver('soul-mirror-leads', 'soul-mirror-love-leads', 'soul-mirror-leads');
        $this->assertSame(['soul-mirror-leads'], $r->tagsForFunnel('call/'));
    }
}
