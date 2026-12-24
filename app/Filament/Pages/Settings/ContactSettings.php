<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\SettingsPage;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class ContactSettings extends SettingsPage
{
    protected static ?string $slug = 'settings/contact';

    protected static ?int $navigationSort = 96;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static function titleKey(): string
    {
        return 'contact_section';
    }

    protected function components(): array
    {
        return [
            Section::make(__('settings.contact_section'))
                ->description(__('settings.contact_help'))
                ->columns(3)
                ->schema([
                    TextInput::make('contact_telegram')->label('Telegram')->url()->placeholder('https://t.me/...'),
                    TextInput::make('contact_whatsapp')->label('WhatsApp')->url()->placeholder('https://wa.me/...'),
                    TextInput::make('contact_facebook')->label('Facebook')->url()->placeholder('https://facebook.com/...'),
                ]),
        ];
    }
}
