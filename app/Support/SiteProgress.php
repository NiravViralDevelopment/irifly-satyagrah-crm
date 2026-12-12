<?php

namespace App\Support;

/**
 * How far a project's construction has got, from its stages. Each stage carries
 * a weight, so a 12-week slab counts for more than a two-day survey.
 */
final class SiteProgress
{
    /**
     * @param  list<array{progress: int, weight: int}>  $milestones
     * @return int  0 to 100
     */
    public static function overall(array $milestones): int
    {
        $weight = 0;
        $done = 0;

        foreach ($milestones as $m) {
            $w = max(0, $m['weight']);
            $weight += $w;
            $done += $w * min(100, max(0, $m['progress']));
        }

        if ($weight === 0) {
            return 0;
        }

        return (int) round($done / $weight);
    }
}
