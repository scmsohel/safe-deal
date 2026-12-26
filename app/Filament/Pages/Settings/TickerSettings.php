<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\SettingsPage;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;

/** The sliding news bar at the top of the site: one master switch and the lines that may appear. Own lines: "News bar lines". */
class TickerSettings extends SettingsPage
{
    protected static ?string $slug = 'settings/ticker';

    protected static ?int $navigationSort = 99;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static function titleKey(): string
    {
        return 'ticker_section';
    }

    protected function components(): array
    {
        $off = fn (Get $get) => ! $get('ticker_on');
        $style = fn (Get $get) => $get('ticker_on')
            ? ['style' => 'margin-left: 1.75rem; padding-left: 1rem; border-left: 2px solid rgba(128, 128, 128, .3); transition: opacity .2s']
            : ['style' => 'margin-left: 1.75rem; padding-left: 1rem; border-left: 2px solid rgba(128, 128, 128, .3); opacity: .45; filter: blur(1.5px); pointer-events: none; user-select: none; transition: opacity .2s', 'aria-disabled' => 'true'];

        return [
            Section::make(__('settings.beta_section'))->schema([
                Toggle::make('beta_notice_on')->label(__('settings.beta_on'))->helperText(__('settings.beta_help')),
            ]),
            Section::make(__('settings.ticker_section'))->description(__('settings.ticker_help'))->schema([
                Toggle::make('ticker_on')->label(__('settings.ticker_on'))->live(),
                Group::make([
                    Select::make('ticker_speed')->label(__('settings.ticker_speed'))->selectablePlaceholder(false)->options([
                        40 => __('settings.speed_slow'),
                        70 => __('settings.speed_normal'),
                        110 => __('settings.speed_fast'),
                        170 => __('settings.speed_faster'),
                    ])->disabled($off)->dehydrated(),
                    Toggle::make('ticker_show_users')->label(__('settings.ticker_users'))->helperText(__('settings.ticker_users_help'))->disabled($off)->dehydrated(),
                    Toggle::make('ticker_show_verified')->label(__('settings.ticker_verified'))->helperText(__('settings.ticker_verified_help'))->disabled($off)->dehydrated(),
                    Toggle::make('ticker_show_total')->label(__('settings.ticker_total'))->helperText(__('settings.ticker_total_help'))->disabled($off)->dehydrated(),
                    Toggle::make('ticker_show_today')->label(__('settings.ticker_today'))->helperText(__('settings.ticker_today_help'))->disabled($off)->dehydrated(),
                    Toggle::make('ticker_show_maintenance')->label(__('settings.ticker_maint'))->helperText(__('settings.ticker_maint_help'))->disabled($off)->dehydrated(),
                    Toggle::make('ticker_show_custom')->label(__('settings.ticker_custom'))->helperText(__('settings.ticker_custom_help'))->disabled($off)->dehydrated(),
                ])->extraAttributes($style),
            ]),
        ];
    }
}
