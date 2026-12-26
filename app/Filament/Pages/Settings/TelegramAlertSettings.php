<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\SettingsPage;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

/** Choose which kinds of Telegram alerts arrive. Everything is on by default. */
class TelegramAlertSettings extends SettingsPage
{
    protected static ?string $slug = 'settings/alerts';

    protected static ?int $navigationSort = 98;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    /** Alert group => language key part. Messages sent by scripts (safedeal:telegram-notify) and the test message are always sent. */
    private const GROUPS = [
        'people' => ['support', 'signup', 'kyc', 'phone', 'profile'],
        'deals' => ['deal_events', 'deal_admin', 'rating'],
        'system' => ['error', 'disk', 'suspicious', 'daily'],
    ];

    protected static function titleKey(): string
    {
        return 'alerts_section';
    }

    protected function components(): array
    {
        $sections = [];
        foreach (self::GROUPS as $name => $keys) {
            $sections[] = Section::make(__('settings.alerts_g_'.$name))->schema(array_map(
                fn (string $k) => Toggle::make('tg_alert_'.$k)->label(__('settings.alert_'.$k))->helperText(__('settings.alert_'.$k.'_help')),
                $keys,
            ));
        }

        return array_merge([
            Section::make(__('settings.alerts_section'))->description(__('settings.alerts_help')),
        ], $sections);
    }

    /** Only the alert switches are shown and saved here. */
    protected function stateForForm(array $all): array
    {
        return array_filter($all, fn ($k) => str_starts_with($k, 'tg_alert_'), ARRAY_FILTER_USE_KEY);
    }
}
