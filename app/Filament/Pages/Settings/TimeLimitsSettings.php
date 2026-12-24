<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\SettingsPage;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class TimeLimitsSettings extends SettingsPage
{
    protected static ?string $slug = 'settings/time';

    protected static ?int $navigationSort = 94;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static function titleKey(): string
    {
        return 'time_section';
    }

    protected function components(): array
    {
        return [
            Section::make(__('settings.time_section'))
                ->description(__('settings.time_help'))
                ->columns(2)
                ->schema([
                    TextInput::make('pay_hours')->label(__('settings.pay_hours'))->numeric()->integer()->minValue(1)->suffix(__('settings.hours'))->required(),
                    TextInput::make('verify_hours')->label(__('settings.verify_hours'))->numeric()->integer()->minValue(1)->suffix(__('settings.hours'))->required(),
                    TextInput::make('deliver_hours')->label(__('settings.deliver_hours'))->numeric()->integer()->minValue(1)->suffix(__('settings.hours'))->required(),
                    TextInput::make('check_hours')->label(__('settings.check_hours'))->numeric()->integer()->minValue(1)->suffix(__('settings.hours'))->required(),
                    TextInput::make('max_revisions')->label(__('settings.max_revisions'))->numeric()->integer()->minValue(0)->maxValue(5)->required(),
                    TextInput::make('invite_days')->label(__('settings.invite_days'))->numeric()->integer()->minValue(1)->maxValue(60)->suffix(__('settings.days'))->required(),
                ]),
        ];
    }
}
