<?php

use App\Filament\Pages\Settings\TelegramSettings;
use App\Services\Settings\SettingsService;
use App\Services\Telegram\TelegramNotifier;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('lets only an admin open the Telegram settings page', function () {
    $this->actingAs(person())->get('/admin/settings/telegram')->assertForbidden();
    $this->actingAs(admin())->get('/admin/settings/telegram')->assertOk();
});

it('checks the token with Telegram, saves it encrypted, and then sends alerts with it', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Http::fake(['api.telegram.org/*/getMe' => Http::response(['ok' => true, 'result' => ['username' => 'safedeal_bot']]), 'api.telegram.org/*' => Http::response(['ok' => true])]);

    Livewire::actingAs(admin())->test(TelegramSettings::class)
        ->fillForm(['telegram_token' => '123456:ABC_secret-token', 'telegram_chat_id' => '99887766'])
        ->call('save')
        ->assertHasNoFormErrors();

    $stored = app(SettingsService::class)->get('telegram_token_enc');
    expect($stored)->not->toContain('ABC_secret')->and(Crypt::decryptString($stored))->toBe('123456:ABC_secret-token')
        ->and(app(SettingsService::class)->get('telegram_chat_id'))->toBe('99887766')
        ->and(app(TelegramNotifier::class)->configured())->toBeTrue();

    app(TelegramNotifier::class)->sendNow('hello');
    Http::assertSent(fn ($r) => str_contains($r->url(), '/bot123456:ABC_secret-token/sendMessage') && $r['chat_id'] === '99887766');
});

it('does not save a token that Telegram refuses', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => false], 401)]);

    Livewire::actingAs(admin())->test(TelegramSettings::class)
        ->fillForm(['telegram_token' => '123456:WRONG', 'telegram_chat_id' => '99887766'])
        ->call('save');

    expect(app(SettingsService::class)->get('telegram_token_enc'))->toBe('');
});

it('keeps the saved token when the token box is left empty, and never puts it in the page', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    app(SettingsService::class)->update(['telegram_token_enc' => Crypt::encryptString('123456:ABC_secret-token'), 'telegram_chat_id' => '11111']);

    Livewire::actingAs(admin())->test(TelegramSettings::class)
        ->assertDontSee('ABC_secret')
        ->fillForm(['telegram_chat_id' => '22222'])
        ->call('save');

    expect(Crypt::decryptString(app(SettingsService::class)->get('telegram_token_enc')))->toBe('123456:ABC_secret-token')
        ->and(app(SettingsService::class)->get('telegram_chat_id'))->toBe('22222');
});
