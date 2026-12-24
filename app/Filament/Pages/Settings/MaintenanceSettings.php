<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\SettingsPage;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class MaintenanceSettings extends SettingsPage
{
    protected static ?string $slug = 'settings/maintenance';

    protected static ?int $navigationSort = 91;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static function titleKey(): string
    {
        return 'maint_section';
    }

    protected function components(): array
    {
        return [
            Section::make(__('settings.maint_section'))
                ->description(__('settings.maint_help'))
                ->schema([
                    Toggle::make('maintenance_on')->label(__('settings.maint_on')),
                    Toggle::make('maintenance_stop_deals')->label(__('settings.maint_deals')),
                    Toggle::make('maintenance_stop_accept')->label(__('settings.maint_accept')),
                    Toggle::make('maintenance_stop_payments')->label(__('settings.maint_payments')),
                    Toggle::make('maintenance_stop_signups')->label(__('settings.maint_signups')),
                    Toggle::make('maintenance_stop_kyc')->label(__('settings.maint_kyc')),
                    Textarea::make('maintenance_message')->label(__('settings.maint_message'))->helperText(__('settings.maint_message_help'))->rows(2)->maxLength(300),
                ]),
        ];
    }
}
