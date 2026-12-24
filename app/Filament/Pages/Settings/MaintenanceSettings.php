<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\SettingsPage;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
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
                    Toggle::make('maintenance_on')->label(__('settings.maint_on'))->live(),

                    // The parts below only matter while the master switch is ON: while it is OFF they are greyed out and blurred.
                    // dehydrated() keeps their values saved even while they are disabled, so the choice is there when the switch goes ON.
                    Group::make([
                        Toggle::make('maintenance_stop_deals')->label(__('settings.maint_deals'))->disabled(fn (Get $get) => ! $get('maintenance_on'))->dehydrated(),
                        Toggle::make('maintenance_stop_accept')->label(__('settings.maint_accept'))->disabled(fn (Get $get) => ! $get('maintenance_on'))->dehydrated(),
                        Toggle::make('maintenance_stop_payments')->label(__('settings.maint_payments'))->disabled(fn (Get $get) => ! $get('maintenance_on'))->dehydrated(),
                        Toggle::make('maintenance_stop_signups')->label(__('settings.maint_signups'))->disabled(fn (Get $get) => ! $get('maintenance_on'))->dehydrated(),
                        Toggle::make('maintenance_stop_kyc')->label(__('settings.maint_kyc'))->disabled(fn (Get $get) => ! $get('maintenance_on'))->dehydrated(),
                        Textarea::make('maintenance_message')->label(__('settings.maint_message'))->helperText(__('settings.maint_message_help'))->rows(2)->maxLength(300)
                            ->disabled(fn (Get $get) => ! $get('maintenance_on'))->dehydrated(),
                    ])->extraAttributes(fn (Get $get) => $get('maintenance_on')
                        ? ['style' => 'margin-left: 1.75rem; padding-left: 1rem; border-left: 2px solid rgba(128, 128, 128, .3); transition: opacity .2s']
                        : ['style' => 'margin-left: 1.75rem; padding-left: 1rem; border-left: 2px solid rgba(128, 128, 128, .3); opacity: .45; filter: blur(1.5px); pointer-events: none; user-select: none; transition: opacity .2s', 'aria-disabled' => 'true']),
                ]),
        ];
    }
}
