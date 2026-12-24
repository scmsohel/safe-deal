<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\SettingsPage;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class FeeSettings extends SettingsPage
{
    protected static ?string $slug = 'settings/fee';

    protected static ?int $navigationSort = 92;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static function titleKey(): string
    {
        return 'fee_section';
    }

    protected function components(): array
    {
        return [
            Section::make(__('settings.fee_section'))
                ->description(__('settings.fee_help'))
                ->columns(2)
                ->schema([
                    TextInput::make('fee_percent')->label(__('settings.fee_percent'))->numeric()->minValue(0)->maxValue(100)->suffix('%')->required(),
                    TextInput::make('fee_minimum')->label(__('settings.fee_minimum'))->numeric()->integer()->minValue(0)->suffix('৳')->required(),
                ]),
        ];
    }
}
