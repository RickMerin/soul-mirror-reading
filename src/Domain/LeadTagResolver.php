<?php

/**
 * Architecture: Clean Architecture
 * Layer: Domain/Entity
 * Design Patterns: Pure Function / Policy Object, Dependency Injection (tag names passed in)
 * Rationale:
 * - The "which Kit lead tag(s) does this opt-in get" rule is business policy, so it lives in Domain with no Kit or config dependency.
 * - Tag names are injected as plain strings so the rule is unit-testable without AppConfig, HTTP or Kit.
 */

declare(strict_types=1);

namespace App\Domain;

/**
 * Maps the funnel an opt-in came from (browser data-funnel-base, e.g. "love/", "call/") to the Kit lead tags to apply.
 *
 * - love*  -> love lead tag only (love nurture, unchanged behaviour).
 * - call*  -> call lead tag FIRST, then the shared wealth lead tag.
 *             The shared tag keeps the free 3-card reading delivery email (Kit automation
 *             "Soul Mirror Non Buyer Follow Up Series" -> sequence 2706845) working for /call/ leads.
 *             The call tag lets Kit route them to the $19 series and exclude them from the $37 wealth nurture.
 * - other  -> shared wealth lead tag only (root, /wealth/, /wealth-v2/, etc).
 *
 * Order matters: the call tag is applied before the shared tag so it is already on the subscriber
 * when the shared tag's automation runs its tag checks.
 */
final class LeadTagResolver
{
    public function __construct(
        private readonly string $wealthLeadTag,
        private readonly string $loveLeadTag,
        private readonly string $callLeadTag,
    ) {}

    /**
     * @return list<string> Tag names in the order they must be applied; empty names are dropped, duplicates removed.
     */
    public function tagsForFunnel(string $funnel): array
    {
        $f = strtolower(trim($funnel));

        if (str_starts_with($f, 'love')) {
            $tags = [$this->loveLeadTag];
        } elseif (str_starts_with($f, 'call')) {
            $tags = [$this->callLeadTag, $this->wealthLeadTag];
        } else {
            $tags = [$this->wealthLeadTag];
        }

        $out = [];
        foreach ($tags as $tag) {
            $t = trim($tag);
            if ($t !== '' && !in_array($t, $out, true)) {
                $out[] = $t;
            }
        }

        return $out;
    }
}
