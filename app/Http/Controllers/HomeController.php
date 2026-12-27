<?php

namespace App\Http\Controllers;

use App\Services\Public\HomeData;
use App\Services\Settings\SettingsService;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(HomeData $home, SettingsService $settings): View
    {
        return view('home', [
            'counters' => $home->counters(),
            'recentDeals' => $home->recentDeals(),
            'reviews' => $home->reviews(),
            'siteReviews' => $home->siteReviews(),
            'totals' => $home->totals(),
            'calc' => $home->calculator(),
            'contacts' => $home->contacts(),
            // The times and counts the page talks about come from the admin settings, never typed into the text.
            'limits' => [
                'pay' => (int) $settings->get('pay_hours'),
                'deliver' => (int) $settings->get('deliver_hours'),
                'check' => (int) $settings->get('check_hours'),
                'fixes' => (int) $settings->get('max_revisions'),
            ],
        ]);
    }
}
