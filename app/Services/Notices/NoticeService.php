<?php

namespace App\Services\Notices;

use App\Models\Notice;
use App\Services\Settings\Maintenance;

/**
 * What the bell icon shows. Two kinds:
 * - the maintenance notice: built from the maintenance switch while it is ON, so it disappears by itself when the switch goes OFF;
 * - messages the admin wrote in the admin panel (table `notices`).
 */
class NoticeService
{
    public function __construct(private Maintenance $maintenance) {}

    /** @return list<array{key: string, kind: string, title: string, body: string, date: ?string}> */
    public function items(): array
    {
        $items = [];

        if ($notice = $this->maintenance->notice()) {
            $lines = [$notice['message']];
            if ($notice['stopped']) {
                $lines[] = __('deal.maint_paused').' '.collect($notice['stopped'])->map(fn ($s) => __('deal.maint_services.'.$s))->implode(', ').'.';
            }
            $lines[] = __('deal.maint_banner');
            $body = implode("\n\n", $lines);
            $items[] = ['key' => 'm-'.substr(md5($body), 0, 8), 'kind' => 'maintenance', 'title' => __('notice.maint_title'), 'body' => $body, 'date' => null];
        }

        foreach (Notice::query()->latest('id')->limit(20)->get() as $n) {
            $items[] = ['key' => 'n-'.$n->id.'-'.$n->updated_at?->timestamp, 'kind' => 'manual', 'title' => $n->title, 'body' => $n->body, 'date' => $n->created_at?->format('d M Y')];
        }

        return $items;
    }
}
