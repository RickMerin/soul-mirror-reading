<?php

declare(strict_types=1);

namespace App\Tests;

use App\Domain\ReadingTemplatePersonalizer;
use App\Domain\SoulMirrorCardImageUrlBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Renders the real reading template for every Mirror Block type and checks that the
 * buyer gets their own summary, affirmations, ritual and Clearing Practice questions.
 */
final class ReadingTemplateTypeContentTest extends TestCase
{
    /** @return array<string, array{string, string, string, string, list<string>}> */
    public static function types(): array
    {
        return [
            'type 1' => ['not-yet-ready', 'Affirmations for the Not Yet Ready Block', 'The Permission Practice', 'written for the Not Yet Ready Block', ['I am not quite ready, established']],
            'type 2' => ['waiting-to-end', 'Affirmations for Waiting for the Good Thing to End', 'The Staying Practice', 'written for Waiting for the Good Thing to End', ['Good things do not last. I should brace']],
            'type 3' => ['too-much', 'Affirmations for Too Much / Making Yourself Smaller', 'The Full Volume Practice', 'written for Too Much / Making Yourself Smaller', ['My full size is too much for people to hold']],
            'type 4' => ['cannot-receive-help', 'Affirmations for Cannot Let Others Help', 'The Receiving Practice', 'written for Cannot Let Others Help', ['If I let anyone help, I will owe them']],
        ];
    }

    /** @param list<string> $summary */
    #[DataProvider('types')]
    public function testBuyerGetsTypeCorrectContent(string $slug, string $affirmHeading, string $ritual, string $questionsLead, array $summary): void
    {
        $template = (string) file_get_contents(dirname(__DIR__) . '/storage/templates/Soul-Mirror-Reading-FINAL.html');
        $html = (new ReadingTemplatePersonalizer(new SoulMirrorCardImageUrlBuilder()))->personalize($template, [
            'firstName' => 'Alex',
            'gender' => 'Female',
            'wealthCardName' => 'King of Pentacles',
            'loveCardName' => 'The Lovers',
            'lifeCardName' => 'The Hermit',
            'wealthCardId' => 78,
            'loveCardId' => 7,
            'lifeCardId' => 10,
            'mirrorBlockSlug' => $slug,
        ]);

        // Summary on page one.
        self::assertStringContainsString($summary[0], $html);
        self::assertSame(1, substr_count($html, 'This reading names how it formed and the practice that begins to clear it.'));

        // Part Five: buyer's affirmations come first and are labelled as theirs.
        self::assertSame(1, substr_count($html, '<div class="kicker">Part Five · For Your Type</div>'));
        self::assertStringContainsString('<div class="kicker">Part Five · For Your Type</div><h3 class="bodyhead">' . $affirmHeading . '</h3>', $html);
        self::assertSame(3, substr_count($html, '<h3 class="bodyhead">Affirmations</h3>'));

        // Part Six: buyer's ritual is the one called "Your Ritual"; one upsell box, worded apart from the free practice.
        self::assertSame(1, substr_count($html, '<div class="kicker">Part Six · Your Ritual</div>'));
        self::assertStringContainsString('<div class="kicker">Part Six · Your Ritual</div><h3 class="bodyhead">' . $ritual . '</h3>', $html);
        self::assertSame(1, substr_count($html, 'The Personalised Soul Ritual</div>'));
        self::assertStringNotContainsString('primary clearing tool', $html);
        self::assertStringNotContainsString('step-by-step clearing practice', $html);

        // Part Seven: the Clearing Practice with exactly the buyer's seven questions and 12 weekly prompts.
        self::assertStringContainsString('The Mirror Block<br>Clearing Practice', $html);
        self::assertStringContainsString('PART SEVEN &middot; The Mirror Block Clearing Practice', $html);
        self::assertSame(1, substr_count($html, 'these seven questions are written for'));
        self::assertStringContainsString($questionsLead, $html);
        self::assertSame(12, preg_match_all('/WEEK \d+<\/b>/', $html));

        // No markers leak and the four types still appear in full.
        self::assertStringNotContainsString('<!--smr-', $html);
        self::assertStringNotContainsString('<!--/smr-', $html);
    }

    public function testPageNumbersStayInReadingOrder(): void
    {
        $template = (string) file_get_contents(dirname(__DIR__) . '/storage/templates/Soul-Mirror-Reading-FINAL.html');
        $html = (new ReadingTemplatePersonalizer(new SoulMirrorCardImageUrlBuilder()))->personalize($template, [
            'firstName' => 'Alex', 'gender' => 'Female',
            'wealthCardName' => 'King of Pentacles', 'loveCardName' => 'The Lovers', 'lifeCardName' => 'The Hermit',
            'mirrorBlockSlug' => 'too-much',
        ]);
        preg_match_all('/<div class="pgnum">(\d+)<\/div>/', $html, $m);
        $numbers = array_map('intval', $m[1]);
        $sorted = $numbers;
        sort($sorted);
        self::assertSame($sorted, $numbers);
        self::assertSame(range(1, 45), $numbers);
    }
}
