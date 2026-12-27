<?php

namespace App\Filament\Support;

use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * A soft colour and an icon for a dashboard box. The colour is a see-through layer over the card,
 * so it works in the light and the dark theme without a custom admin stylesheet.
 */
class SoftStat
{
    private const COLOURS = [
        'green' => '16, 185, 129', 'blue' => '59, 130, 246', 'violet' => '139, 92, 246', 'amber' => '245, 158, 11',
        'rose' => '244, 63, 94', 'teal' => '20, 184, 166', 'sky' => '14, 165, 233',
    ];

    /** A quiet box keeps its colour, only paler. */
    public static function paint(Stat $stat, string $colour, string $icon, bool $quiet = false): Stat
    {
        $rgb = self::COLOURS[$colour];

        [$from, $to, $line] = $quiet ? ['.11', '.03', '.40'] : ['.24', '.06', '.85'];

        return $stat->icon($icon)->extraAttributes([
            'style' => "background-image: linear-gradient(135deg, rgba({$rgb}, {$from}), rgba({$rgb}, {$to})); border-top: 3px solid rgba({$rgb}, {$line});",
        ]);
    }
}
