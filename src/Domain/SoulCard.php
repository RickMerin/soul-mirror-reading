<?php

/**
 * Architecture: Clean Architecture
 * Layer: Domain/Entity
 * Design Patterns: Value Object, Static Factory
 * Rationale:
 * - The Soul Card rule (sum of the three card numbers, reduced to 0..21) is pure business logic, so it lives in Domain with no IO.
 * - Immutable value object (final readonly) so the orchestrator, Kit sync and emails all read the same computed card.
 * - Names come from TarotCardCatalog and themes mirror the SOULT array on /call/ (a test keeps them byte-identical).
 */

declare(strict_types=1);

namespace App\Domain;

use InvalidArgumentException;

/**
 * The visitor's Soul Card: Love + Life + Wealth card numbers summed, digit-summed while above 21,
 * landing on a Major Arcana 0 (The Fool) .. 21 (The World). Mirrors soulOf() in public/call/index.php.
 */
final readonly class SoulCard
{
    private const MIN_CARD_ID = 1;
    private const MAX_CARD_ID = 78;
    private const MAJOR_COUNT = 22;
    private const SUIT_SIZE = 14;

    /**
     * One-line themes indexed by Soul Card number 0..21.
     * Copied byte-for-byte from SOULT in public/call/index.php (SoulCardTest guards against drift).
     *
     * @var list<non-empty-string>
     */
    private const THEMES = [
        'A fresh start you are allowed to take',
        'Using what is already in your hands',
        'The quiet knowing you keep talking yourself out of',
        'Letting good things grow without earning every inch',
        'Steady structure that keeps your money safe',
        'Old family rules about money you can question',
        'A choice that matches what you truly value',
        'Taking the reins of your own direction',
        'Gentle courage that outlasts the old pattern',
        'Stepping back to hear your own answer',
        'Cycles turn; notice which one keeps repeating',
        'Fair give and take, starting with yourself',
        'A pause that shows the situation differently',
        'An ending that makes room for something new',
        'Balance, patience and the middle way with money',
        'A habit that holds on looser than it seems',
        'A shake-up that clears what was never solid',
        'Hope returning after a long hard stretch',
        'Something not yet clear; trust your instincts gently',
        'Warmth, confidence and letting yourself enjoy it',
        'Hearing the call to rise above old patterns',
        'Completing a cycle and stepping into the next',
    ];

    private function __construct(
        public int $number,
        public string $name,
        public string $theme,
    ) {}

    /**
     * @throws InvalidArgumentException when any card id is outside 1..78
     */
    public static function fromCardIds(int $card1, int $card2, int $card3): self
    {
        $sum = self::cardValue($card1) + self::cardValue($card2) + self::cardValue($card3);
        $n = $sum;
        while ($n > 21) {
            $n = array_sum(array_map('intval', str_split((string) $n)));
        }

        $card = TarotCardCatalog::byFrontendId($n + 1);
        if ($card === null) {
            throw new InvalidArgumentException('No major arcana for Soul Card number ' . $n);
        }

        return new self($n, $card->name, self::THEMES[$n]);
    }

    /**
     * Tarot number of a frontend card id: Majors Fool..World = 0..21,
     * minors Ace..Ten = 1..10, Page 11, Knight 12, Queen 13, King 14.
     */
    public static function cardValue(int $cardId): int
    {
        if ($cardId < self::MIN_CARD_ID || $cardId > self::MAX_CARD_ID) {
            throw new InvalidArgumentException('Card id must be 1..78, got ' . $cardId);
        }
        if ($cardId <= self::MAJOR_COUNT) {
            return $cardId - 1;
        }

        return (($cardId - self::MAJOR_COUNT - 1) % self::SUIT_SIZE) + 1;
    }

    /**
     * @return list<non-empty-string> themes indexed 0..21
     */
    public static function themes(): array
    {
        return self::THEMES;
    }
}
