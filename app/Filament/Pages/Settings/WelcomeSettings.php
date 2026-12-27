<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\SettingsPage;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

/** The pop-up a new person sees on the site: on/off, Bangla and English text, an optional coupon code. */
class WelcomeSettings extends SettingsPage
{
    protected static ?string $slug = 'settings/welcome';

    protected static ?int $navigationSort = 97;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static function titleKey(): string
    {
        return 'welcome_section';
    }

    protected function components(): array
    {
        return [
            Section::make(__('settings.welcome_section'))
                ->description(__('settings.welcome_help'))
                ->columns(2)
                ->schema([
                    Toggle::make('welcome_on')->label(__('settings.welcome_on'))->columnSpanFull(),
                    TextInput::make('welcome_title_bn')->label(__('settings.welcome_title_bn'))->maxLength(80),
                    TextInput::make('welcome_title_en')->label(__('settings.welcome_title_en'))->maxLength(80),
                    Textarea::make('welcome_msg_bn')->label(__('settings.welcome_msg_bn'))->rows(4)->maxLength(500),
                    Textarea::make('welcome_msg_en')->label(__('settings.welcome_msg_en'))->rows(4)->maxLength(500),
                    TextInput::make('welcome_code')->label(__('settings.welcome_code'))->helperText(__('settings.welcome_code_help'))
                        ->maxLength(40)->regex('/^[A-Za-z0-9_-]+$/')->columnSpanFull(),
                ]),
        ];
    }
}
