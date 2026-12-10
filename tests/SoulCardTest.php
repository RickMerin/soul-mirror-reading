<?php

/**
 * Architecture: Clean Architecture
 * Layer: Tests
 * Module under test: App\Domain\SoulCard
 * Design Patterns: Pure unit tests, Data Provider
 * Rationale:
 * - SoulCard is a pure Domain value object, so it is tested with no fakes, no IO and no live services.
 * - A drift guard reads the SOULT array from public/call/index.php so the page and the emails always show the same theme.
 */

declare(strict_types=1);

namespace App\Tests;

use App\Domain\SoulCard;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SoulCardTest extends TestCase
{
    /**
     * @return array<string, array{int, int, int, int, string}>
     */
    public static function soulCardProvider(): array
    {
        return [
            'three Fools sum to 0' => [1, 1, 1, 0, 'The Fool'],
            'Tower + Fools = 16' => [17, 1, 1, 16, 'The Tower'],
            'World + Fools = 21 (no reduction)' => [22, 1, 1, 21, 'The World'],
            'Ace of Wands + World + Fool = 22 -> 4' => [23, 22, 1, 4, 'The Emperor'],
            'King of Wands + King of Cups + World = 49 -> 13' => [36, 50, 22, 13, 'Death'],
        ];
    }

    #[DataProvider('soulCardProvider')]
    public function testFromCardIdsComputesNumberAndName(int $c1, int $c2, int $c3, int $number, string $name): void
    {
        $soul = SoulCard::fromCardIds($c1, $c2, $c3);

        $this->assertSame($number, $soul->number);
        $this->assertSame($name, $soul->name);
        $this->assertSame(SoulCard::themes()[$number], $soul->theme);
    }

    public function testCourtCardValues(): void
    {
        $this->assertSame(11, SoulCard::cardValue(47)); // Page of Cups
        $this->assertSame(13, SoulCard::cardValue(77)); // Queen of Pentacles
        $this->assertSame(14, SoulCard::cardValue(78)); // King of Pentacles
        $this->assertSame(10, SoulCard::cardValue(32)); // Ten of Wands
        $this->assertSame(1, SoulCard::cardValue(65)); // Ace of Pentacles
    }

    public function testEveryNumberHasANonEmptyTheme(): void
    {
        $themes = SoulCard::themes();
        $this->assertCount(22, $themes);
        for ($n = 0; $n <= 21; $n++) {
            $this->assertNotSame('', trim($themes[$n] ?? ''), 'Missing theme for ' . $n);
        }
    }

    public function testInvalidCardIdThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        SoulCard::fromCardIds(0, 1, 1);
    }

    public function testCardIdAbove78Throws(): void
    {
        $this->expectException(InvalidArgumentException::class);
        SoulCard::fromCardIds(1, 79, 1);
    }

    public function testEveryTripleLandsOnAMajorArcana(): void
    {
        $seen = [];
        for ($a = 1; $a <= 78; $a++) {
            for ($b = 1; $b <= 78; $b++) {
                for ($c = 1; $c <= 78; $c++) {
                    $n = SoulCard::fromCardIds($a, $b, $c)->number;
                    if ($n < 0 || $n > 21) {
                        $this->fail("Triple $a,$b,$c gave $n");
                    }
                    $seen[$n] = true;
                }
            }
        }
        $this->assertCount(22, $seen);
    }

    /**
     * Drift guard: themes must equal the SOULT array the /call/ page shows.
     */
    public function testThemesMatchCallPageSoultArray(): void
    {
        $page = (string) file_get_contents(\dirname(__DIR__) . '/public/call/index.php');
        $this->assertSame(1, preg_match('/SOULT=(\[[^\]]*\])/', $page, $m), 'SOULT array not found on /call/ page');
        $pageThemes = json_decode($m[1], true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame($pageThemes, SoulCard::themes());
    }
}
