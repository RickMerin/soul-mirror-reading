<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Foregrounds the buyer's Mirror Block type in the HTML template.
 *
 * The master template is authored with Type One in second person ("you") and
 * Types Two to Four in third person. This adapter toggles labels and voice per type.
 *
 * Marker conventions in the template (all markers are stripped from the output):
 * - <!--smr-variant:GROUP:N--> ... <!--/smr-variant:GROUP:N-->
 *   Per-type copy. Only the buyer's variant N is kept (e.g. the page-one summary
 *   and the seven Clearing Practice questions).
 * - <!--smr-type-page:GROUP:N--> ... <!--/smr-type-page:GROUP:N-->
 *   One full page per type (Part Five affirmations, Part Six rituals). The buyer's
 *   page is moved to the front of the group and the page numbers are reassigned in
 *   reading order. Inside each page, <!--smr-yours-->...<!--/smr-yours--> is kept only
 *   on the buyer's page and <!--smr-other-->...<!--/smr-other--> only on the others.
 */
final class ReadingBlockTypeVoiceAdapter
{
    private const NOT_YOUR_TYPE_MARKER = 'Not your type · included for the full framework';

    private const PRIMARY_TYPE_ONE_KICKER = 'Your Mirror Block · Type One';

    /** Per-type copy blocks where only the buyer's variant is kept. */
    private const VARIANT_GROUPS = ['summary', 'clearing'];

    /** Per-type page groups where the buyer's page is promoted to the front. */
    private const TYPE_PAGE_GROUPS = ['affirm', 'ritual'];

    /** @var array<int, non-empty-string> */
    private const TYPE_KICKER = [
        1 => 'Type One',
        2 => 'Type Two',
        3 => 'Type Three',
        4 => 'Type Four',
    ];

    /** @var array<int, non-empty-string> */
    private const TYPE_ORDINAL = [
        1 => 'first',
        2 => 'second',
        3 => 'third',
        4 => 'fourth',
    ];

    public function adapt(string $html, string $mirrorBlockSlug): string
    {
        $typeNumber = MirrorBlockCatalog::typeNumberForSlug($mirrorBlockSlug) ?? 1;

        foreach (self::VARIANT_GROUPS as $group) {
            $html = $this->selectTypeVariant($html, $group, $typeNumber);
        }
        foreach (self::TYPE_PAGE_GROUPS as $group) {
            $html = $this->promoteBuyerTypePage($html, $group, $typeNumber);
        }

        $html = $this->adaptPrimaryDeepSection($html, $typeNumber);

        foreach ([2, 3, 4] as $number) {
            $html = $this->adaptFrameworkTypeSection($html, $number, $typeNumber);
        }

        $html = $this->adaptMirrorBlockMetaCopy($html, $typeNumber);

        return $this->stripMarkers($html);
    }

    /**
     * Keeps only the buyer's copy of a per-type block.
     */
    private function selectTypeVariant(string $html, string $group, int $buyerTypeNumber): string
    {
        $pattern = '/<!--smr-variant:' . preg_quote($group, '/') . ':([1-4])-->(.*?)<!--\/smr-variant:'
            . preg_quote($group, '/') . ':\1-->/s';

        return (string) preg_replace_callback(
            $pattern,
            static fn (array $m): string => (int) $m[1] === $buyerTypeNumber ? $m[2] : '',
            $html,
        );
    }

    /**
     * Moves the buyer's page of a per-type group to the front, labels it as theirs,
     * labels the other pages "not your type" and keeps page numbers in reading order.
     */
    private function promoteBuyerTypePage(string $html, string $group, int $buyerTypeNumber): string
    {
        $quoted = preg_quote($group, '/');
        $pattern = '/<!--smr-type-page:' . $quoted . ':([1-4])-->(.*?)<!--\/smr-type-page:' . $quoted . ':\1-->/s';
        if (preg_match_all($pattern, $html, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE) < 2) {
            return $html;
        }

        $pages = [];
        $pageNumbers = [];
        foreach ($matches as $m) {
            $number = (int) $m[1][0];
            $pageHtml = $this->keepVoiceBlock($m[2][0], $number === $buyerTypeNumber);
            if (preg_match('/<div class="pgnum">([^<]*)<\/div>/', $m[2][0], $num) === 1) {
                $pageNumbers[] = $num[1];
            }
            $pages[$number] = $pageHtml;
        }

        if (isset($pages[$buyerTypeNumber])) {
            $buyerPage = $pages[$buyerTypeNumber];
            unset($pages[$buyerTypeNumber]);
            ksort($pages);
            $pages = [$buyerTypeNumber => $buyerPage] + $pages;
        }

        $ordered = [];
        $i = 0;
        foreach ($pages as $pageHtml) {
            if (isset($pageNumbers[$i])) {
                $pageHtml = (string) preg_replace(
                    '/<div class="pgnum">[^<]*<\/div>/',
                    '<div class="pgnum">' . $pageNumbers[$i] . '</div>',
                    $pageHtml,
                    1,
                );
            }
            $ordered[] = $pageHtml;
            $i++;
        }

        $first = $matches[0][0][1];
        $last = $matches[count($matches) - 1][0];
        $end = $last[1] + strlen($last[0]);

        return substr($html, 0, $first) . implode('', $ordered) . substr($html, $end);
    }

    private function keepVoiceBlock(string $pageHtml, bool $isBuyerType): string
    {
        $drop = $isBuyerType ? 'other' : 'yours';
        $keep = $isBuyerType ? 'yours' : 'other';
        $pageHtml = (string) preg_replace('/<!--smr-' . $drop . '-->.*?<!--\/smr-' . $drop . '-->/s', '', $pageHtml);

        return str_replace(['<!--smr-' . $keep . '-->', '<!--/smr-' . $keep . '-->'], '', $pageHtml);
    }

    private function stripMarkers(string $html): string
    {
        return (string) preg_replace('/<!--\/?smr-[a-z-]+(?::[a-z0-9-]+)*-->/', '', $html);
    }

    private function adaptPrimaryDeepSection(string $html, int $buyerTypeNumber): string
    {
        if ($buyerTypeNumber === 1) {
            return $html;
        }

        $section = $this->extractBetweenKickers($html, self::PRIMARY_TYPE_ONE_KICKER, self::TYPE_KICKER[2]);
        if ($section === null) {
            return $html;
        }

        [$fullMatch, $sectionHtml] = $section;
        $adapted = $this->toThirdPerson($sectionHtml);
        $adapted = $this->ensureNotYourTypeLabel($adapted);
        $adapted = str_replace(
            '<div class="kicker">' . self::PRIMARY_TYPE_ONE_KICKER . '</div>',
            '<div class="kicker">' . self::TYPE_KICKER[1] . '</div>',
            $adapted,
        );

        return str_replace($fullMatch, $adapted, $html);
    }

    private function adaptFrameworkTypeSection(string $html, int $sectionType, int $buyerTypeNumber): string
    {
        $kicker = self::TYPE_KICKER[$sectionType];
        $endKicker = $sectionType < 4 ? self::TYPE_KICKER[$sectionType + 1] : null;
        $section = $this->extractBetweenKickers($html, $kicker, $endKicker);
        if ($section === null) {
            return $html;
        }

        [$fullMatch, $sectionHtml] = $section;
        $adapted = $sectionHtml;

        if ($sectionType === $buyerTypeNumber) {
            $adapted = $this->removeNotYourTypeLabel($adapted);
            $adapted = $this->toSecondPerson($adapted);
            $adapted = str_replace(
                '<div class="kicker">' . $kicker . '</div>',
                '<div class="kicker">' . $this->primaryKickerLabel($sectionType) . '</div>',
                $adapted,
            );
        } else {
            $adapted = $this->ensureNotYourTypeLabel($adapted);
        }

        return str_replace($fullMatch, $adapted, $html);
    }

    private function adaptMirrorBlockMetaCopy(string $html, int $typeNumber): string
    {
        $ordinal = self::TYPE_ORDINAL[$typeNumber] ?? self::TYPE_ORDINAL[1];

        $html = str_replace(
            'Yours is the first, named precisely and addressed to you.',
            'Yours is the ' . $ordinal . ', named precisely and addressed to you.',
            $html,
        );
        $html = str_replace(
            'Your cards named yours, Sarah: the first one.',
            'Your cards named yours, Sarah: the ' . $ordinal . ' one.',
            $html,
        );

        return $html;
    }

    private function primaryKickerLabel(int $typeNumber): string
    {
        return 'Your Mirror Block · ' . (self::TYPE_KICKER[$typeNumber] ?? self::TYPE_KICKER[1]);
    }

    /**
     * @return array{0: non-empty-string, 1: non-empty-string}|null
     */
    private function extractBetweenKickers(string $html, string $startKicker, ?string $endKicker): ?array
    {
        $startNeedle = '<div class="kicker">' . $startKicker . '</div>';
        $start = strpos($html, $startNeedle);
        if ($start === false) {
            return null;
        }

        $searchFrom = $start + strlen($startNeedle);
        $end = strlen($html);

        if ($endKicker !== null) {
            $endNeedle = '<div class="kicker">' . $endKicker . '</div>';
            $endPos = strpos($html, $endNeedle, $searchFrom);
            if ($endPos !== false) {
                $end = $endPos;
            }
        } else {
            $partFour = strpos($html, '<div class="part">Part Four</div>', $searchFrom);
            if ($partFour !== false) {
                $end = $partFour;
            }
        }

        $sectionHtml = substr($html, $start, $end - $start);
        if (!is_string($sectionHtml) || $sectionHtml === '') {
            return null;
        }

        return [$sectionHtml, $sectionHtml];
    }

    private function removeNotYourTypeLabel(string $html): string
    {
        $pattern = '/<div style="[^"]*">'
            . preg_quote(self::NOT_YOUR_TYPE_MARKER, '/')
            . '<\/div>/';

        return (string) preg_replace($pattern, '', $html);
    }

    private function ensureNotYourTypeLabel(string $html): string
    {
        if (str_contains($html, self::NOT_YOUR_TYPE_MARKER)) {
            return $html;
        }

        $label = '<div style="font-family:Arial,sans-serif; font-size:10px; letter-spacing:.12em; text-transform:uppercase; color:#b09a6a; margin-bottom:6px;">'
            . self::NOT_YOUR_TYPE_MARKER
            . '</div>';

        return $label . $html;
    }

    private function toSecondPerson(string $html): string
    {
        $replacements = [
            'This person' => 'You',
            'this person' => 'you',
            'They are' => 'You are',
            'they are' => 'you are',
            'They get' => 'You get',
            'they get' => 'you get',
            'They ' => 'You ',
            'they ' => 'you ',
            'Their ' => 'Your ',
            'their ' => 'your ',
            'them' => 'you',
        ];

        return strtr($html, $replacements);
    }

    private function toThirdPerson(string $html): string
    {
        $replacements = [
            ' your type' => ' this type',
            ' Your type' => ' This type',
            ' you ' => ' they ',
            ' You ' => ' They ',
            ' your ' => ' their ',
            ' Your ' => ' Their ',
            'you.' => 'they.',
            'You.' => 'They.',
        ];

        return strtr($html, $replacements);
    }
}
