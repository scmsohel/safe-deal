<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\SettingsPage;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class DealLimitsSettings extends SettingsPage
{
    protected static ?string $slug = 'settings/limits';

    protected static ?int $navigationSort = 93;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static function titleKey(): string
    {
        return 'limits_section';
    }

    protected function components(): array
    {
        return [
            Section::make(__('settings.limits_section'))
                ->description(__('settings.limits_help'))
                ->columns(2)
                ->schema([
                    TextInput::make('deal_min')->label(__('settings.deal_min'))->numeric()->integer()->minValue(1)->suffix('৳')->required(),
                    TextInput::make('deal_max')->label(__('settings.deal_max'))->numeric()->integer()->minValue(1)->suffix('৳')->required(),
                    TextInput::make('new_account_deal_max')->label(__('settings.new_account_deal_max'))->numeric()->integer()->minValue(1)->suffix('৳')->required(),
                    TextInput::make('unverified_seller_deals')->label(__('settings.unverified_seller_deals'))->numeric()->integer()->minValue(0)->required(),
                    TextInput::make('unverified_seller_max')->label(__('settings.unverified_seller_max'))->numeric()->integer()->minValue(1)->suffix('৳')->required(),
                    TextInput::make('new_account_deals')->label(__('settings.new_account_deals'))->numeric()->integer()->minValue(0)->required(),
                ]),
        ];
    }
}
