<?php

use App\Filament\Pages\Settings\TelegramAlertSettings;
use App\Services\Settings\SettingsService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function tg5(): void
{
    config(['services.telegram.token' => '123456:SECRET_TOKEN', 'services.telegram.admin_chat_id' => '99887766']);
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);
}

it('sends every alert kind by default', function () {
    tg5();
    svc()->create(person(), 'seller', sellerTerms());
    Artisan::call('safedeal:daily-summary');

    Http::assertSentCount(2);
});

it('does not send a kind the admin switched off, but still sends the others', function () {
    app(SettingsService::class)->update(['tg_alert_deal_events' => 0, 'tg_alert_daily' => 0]);
    tg5();

    svc()->create(person(), 'seller', sellerTerms());
    Artisan::call('safedeal:daily-summary');
    Http::assertNothingSent();

    // payment sent is "news that needs you": a separate switch, still on
    $buyer = person();
    $deal = svc()->accept(svc()->create(person(), 'seller', sellerTerms()), $buyer);
    svc()->submitPayment($deal, $buyer, 'bkash', '01712345678', 'OFF123ABC');
    Http::assertSentCount(1);
});

it('keeps script messages even when everything is switched off', function () {
    app(SettingsService::class)->update(['tg_alert_error' => 0, 'tg_alert_deal_admin' => 0]);
    tg5();
    Artisan::call('safedeal:telegram-notify', ['message' => 'Backup failed']);

    Http::assertSentCount(1);
});

it('saves the switches from the admin page', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::actingAs(adminUser())
        ->test(TelegramAlertSettings::class)
        ->fillForm(['tg_alert_signup' => false, 'tg_alert_disk' => true])
        ->call('save')
        ->assertHasNoFormErrors();

    expect((int) app(SettingsService::class)->get('tg_alert_signup'))->toBe(0)
        ->and((int) app(SettingsService::class)->get('tg_alert_disk'))->toBe(1);
});
