<?php

declare(strict_types=1);

namespace App\Tests;

use App\Domain\ReadingBlockTypeVoiceAdapter;
use PHPUnit\Framework\TestCase;

final class ReadingBlockTypeVoiceAdapterTest extends TestCase
{
    public function testTypeOneBuyerKeepsPrimaryKicker(): void
    {
        $html = $this->sampleHtml();
        $adapted = (new ReadingBlockTypeVoiceAdapter())->adapt($html, 'not-yet-ready');

        self::assertStringContainsString('Your Mirror Block · Type One', $adapted);
        self::assertStringContainsString('your type is visible', $adapted);
        self::assertStringNotContainsString('Your Mirror Block · Type Two', $adapted);
    }

    public function testTypeTwoBuyerPromotesFrameworkSection(): void
    {
        $html = $this->sampleHtml();
        $adapted = (new ReadingBlockTypeVoiceAdapter())->adapt($html, 'waiting-to-end');

        self::assertStringContainsString('Your Mirror Block · Type Two', $adapted);
        self::assertStringContainsString('<div class="kicker">Type One</div>', $adapted);
        self::assertStringContainsString('you get close', $adapted);
        self::assertStringContainsString('the second one.', $adapted);
    }

    public function testKeepsOnlyBuyerVariantAndStripsMarkers(): void
    {
        $html = '<!--smr-variant:summary:1--><p>one</p><!--/smr-variant:summary:1-->'
            . '<!--smr-variant:summary:3--><p>three</p><!--/smr-variant:summary:3-->';
        $adapted = (new ReadingBlockTypeVoiceAdapter())->adapt($html, 'too-much');

        self::assertSame('<p>three</p>', $adapted);
    }

    public function testPromotesBuyerTypePageAndRenumbers(): void
    {
        $page = static fn (int $n, int $num): string => '<!--smr-type-page:affirm:' . $n . '-->'
            . '<div class="page"><!--smr-yours--><b>yours ' . $n . '</b><!--/smr-yours-->'
            . '<!--smr-other--><i>other ' . $n . '</i><!--/smr-other-->'
            . '<div class="pgnum">' . $num . '</div></div><!--/smr-type-page:affirm:' . $n . '-->';
        $html = '<p>before</p>' . $page(1, 31) . $page(2, 32) . $page(3, 33) . $page(4, 34) . '<p>after</p>';

        $adapted = (new ReadingBlockTypeVoiceAdapter())->adapt($html, 'cannot-receive-help');

        self::assertSame(
            '<p>before</p>'
            . '<div class="page"><b>yours 4</b><div class="pgnum">31</div></div>'
            . '<div class="page"><i>other 1</i><div class="pgnum">32</div></div>'
            . '<div class="page"><i>other 2</i><div class="pgnum">33</div></div>'
            . '<div class="page"><i>other 3</i><div class="pgnum">34</div></div>'
            . '<p>after</p>',
            $adapted,
        );
    }

    private function sampleHtml(): string
    {
        return '<div class="blurb">Yours is the first, named precisely and addressed to you.</div>'
            . '<p>Your cards named yours, Sarah: the first one.</p>'
            . '<div class="kicker">Your Mirror Block · Type One</div><p>your type is visible</p>'
            . '<div style="font-family:Arial,sans-serif;">Not your type · included for the full framework</div>'
            . '<div class="kicker">Type Two</div><p>they get close to what they want</p>'
            . '<div class="kicker">Type Three</div><p>they perform a smaller version</p>'
            . '<div class="kicker">Type Four</div><p>they do not delegate well</p>'
            . '<div class="part">Part Four</div>';
    }
}
