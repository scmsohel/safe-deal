<?php

use App\Enums\DealState;
use App\Models\TickerItem;
use App\Services\Notices\TickerService;
use App\Services\Settings\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function ticker(array $set = []): TickerService
{
    app(SettingsService::class)->update($set);
    Illuminate\Support\Facades\Cache::flush();

    return app(TickerService::class);
}

it('shows nothing while the admin switch is off, and the bar is not on the page', function () {
    TickerItem::create(['text_bn' => 'বাংলা খবর', 'text_en' => 'News']);

    expect(ticker()->lines())->toBe([]);
    $this->withoutVite()->get('/')->assertDontSee('sd-ticker-track', false);
});

it('shows the own line in the language of the visitor, and falls back to the other language', function () {
    TickerItem::create(['text_bn' => 'বাংলা খবর', 'text_en' => 'English news']);
    TickerItem::create(['text_bn' => 'শুধু বাংলা', 'text_en' => null]);
    $t = ticker(['ticker_on' => 1]);

    expect($t->lines('bn'))->toBe(['বাংলা খবর', 'শুধু বাংলা'])
        ->and($t->lines('en'))->toBe(['English news', 'শুধু বাংলা']);
});

it('skips lines that are switched off or have ended, and respects the own-lines switch', function () {
    TickerItem::create(['text_en' => 'live']);
    TickerItem::create(['text_en' => 'off', 'active' => false]);
    TickerItem::create(['text_en' => 'ended', 'ends_at' => now()->subMinute()]);
    TickerItem::create(['text_en' => 'later', 'ends_at' => now()->addDay()]);

    expect(ticker(['ticker_on' => 1])->lines('en'))->toBe(['live', 'later'])
        ->and(ticker(['ticker_show_custom' => 0])->lines('en'))->toBe([]);
});

it('shows only real numbers: nothing while no deal is finished, then the totals', function () {
    expect(ticker(['ticker_on' => 1])->lines('en'))->toBe([]);

    [$deal] = dealIn(DealState::Done);
    $lines = ticker(['ticker_show_users' => 0, 'ticker_show_verified' => 0])->lines('en');

    expect($lines)->toHaveCount(2)->and($lines[0])->toContain('1 deals completed so far')->toContain(number_format($deal->amount));
    expect(ticker(['ticker_show_total' => 0, 'ticker_show_today' => 0])->lines('en'))->toBe([]);
});

it('adds the maintenance message while the maintenance switch is on and drops it when it goes off', function () {
    $t = ticker(['ticker_on' => 1, 'maintenance_on' => 1, 'maintenance_message' => 'Back at 6 pm']);
    expect($t->lines('en'))->toBe(['🛠 Back at 6 pm']);

    expect(ticker(['maintenance_on' => 0])->lines('en'))->toBe([]);
});

it('puts the bar on the page when it has lines', function () {
    TickerItem::create(['text_bn' => 'আজ নতুন নিয়ম', 'text_en' => 'New rule today']);
    ticker(['ticker_on' => 1]);

    $this->withoutVite()->get('/')->assertSee('sd-ticker-track', false)->assertSee('আজ নতুন নিয়ম');
});

it('lets the admin hide the warning line and choose the scroll speed', function () {
    $this->withoutVite()->get('/')->assertSee(__('common.beta_notice'));

    TickerItem::create(['text_bn' => 'খবর', 'text_en' => 'News']);
    ticker(['ticker_on' => 1, 'ticker_speed' => 110, 'beta_notice_on' => 0]);

    $this->withoutVite()->get('/')->assertDontSee(__('common.beta_notice'))->assertSee('data-speed="110"', false);
});

it('shows how many users and verified users there are, each with its own switch', function () {
    App\Models\User::factory()->create(['profile_completed_at' => now()]);
    App\Models\User::factory()->create(['profile_completed_at' => now(), 'kyc_status' => 'verified', 'phone' => '01711111111', 'whatsapp' => '01711111111']);

    expect(ticker(['ticker_on' => 1])->lines('en'))->toBe(['2 registered users so far', '1 verified users'])
        ->and(ticker(['ticker_show_users' => 0])->lines('en'))->toBe(['1 verified users']);
});
