<?php

namespace App\Filament\Pages\Settings;

use App\Exceptions\DealException;
use App\Filament\Support\SettingsPage;
use App\Services\Telegram\TelegramNotifier;
use App\Services\Telegram\TelegramSetup;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

/** Connect the Telegram bot that tells the admin what happens on the site. The token is saved encrypted and never shown again. */
class TelegramSettings extends SettingsPage
{
    protected static ?string $slug = 'settings/telegram';

    protected static ?int $navigationSort = 97;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedPaperAirplane;

    protected static function titleKey(): string
    {
        return 'telegram_section';
    }

    protected function stateForForm(array $all): array
    {
        // The token is never sent back to the browser.
        return ['telegram_token' => null, 'telegram_chat_id' => $all['telegram_chat_id']];
    }

    protected function components(): array
    {
        $saved = app(TelegramSetup::class)->hasSavedToken();

        return [
            Section::make(__('settings.telegram_section'))
                ->description(__('settings.tg_help'))
                ->schema([
                    TextInput::make('telegram_token')->label(__('settings.tg_token'))
                        ->password()->revealable()->autocomplete('off')
                        ->placeholder($saved ? __('settings.tg_token_saved') : '123456789:AbC...')
                        ->helperText(__('settings.tg_token_help')),
                    TextInput::make('telegram_chat_id')->label(__('settings.tg_chat'))
                        ->placeholder('123456789')->helperText(__('settings.tg_chat_help')),
                ]),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('find')->label(__('settings.tg_find'))->color('gray')->action(function () {
                $setup = app(TelegramSetup::class);
                $token = $setup->tokenToUse($this->data['telegram_token'] ?? null);
                $id = $token !== '' ? $setup->findChatId($token) : null;
                if (! $id) {
                    Notification::make()->title(__('settings.tg_no_chat'))->warning()->send();

                    return;
                }
                $this->data['telegram_chat_id'] = $id;
                Notification::make()->title(__('settings.tg_found'))->success()->send();
            }),
            Action::make('connect')->label(__('settings.tg_connect'))->color('primary')->requiresConfirmation()
                ->modalDescription(__('settings.tg_connect_help'))->action(function () {
                    try {
                        app(TelegramSetup::class)->connectWebhook(auth()->user());
                        Notification::make()->title(__('settings.tg_connected'))->success()->send();
                    } catch (DealException $e) {
                        Notification::make()->title(__('settings.'.$e->reason))->danger()->send();
                    }
                }),
            Action::make('disconnect')->label(__('settings.tg_disconnect'))->color('gray')->requiresConfirmation()
                ->visible(fn () => app(TelegramSetup::class)->isTwoWay())
                ->action(function () {
                    app(TelegramSetup::class)->disconnectWebhook();
                    Notification::make()->title(__('settings.tg_disconnected'))->success()->send();
                }),
            Action::make('test')->label(__('settings.tg_test'))->color('gray')->action(function () {
                $ok = app(TelegramNotifier::class)->sendNow(__('telegram.test', [], 'bn'));
                $ok ? Notification::make()->title(__('settings.tg_test_ok'))->success()->send()
                    : Notification::make()->title(__('settings.tg_test_fail'))->danger()->send();
            }),
        ];
    }

    public function save(): void
    {
        $state = $this->form->getState();

        try {
            app(TelegramSetup::class)->save($state['telegram_token'] ?? null, $state['telegram_chat_id'] ?? null);
        } catch (DealException $e) {
            Notification::make()->title(__('settings.'.$e->reason))->danger()->send();

            return;
        } catch (\Illuminate\Validation\ValidationException $e) {
            Notification::make()->title(__('settings.tg_bad_chat'))->danger()->send();

            return;
        }

        $this->data['telegram_token'] = null;
        Notification::make()->title(__('settings.saved'))->success()->send();
    }
}
