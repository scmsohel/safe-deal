<?php

namespace App\Filament\Support;

use App\Services\Settings\SettingsService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * One page of the admin settings (each topic has its own item in the sidebar, owner 2026-12-24).
 * A page shows only its own fields and saves only those; the rest of the settings stay as they are.
 * Kept outside app/Filament/Pages on purpose: Filament would try to register this abstract class as a page.
 */
abstract class SettingsPage extends Page
{
    protected string $view = 'filament.pages.platform-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** Language key (in the settings language files) of the page title. */
    abstract protected static function titleKey(): string;

    /** @return array<int, \Filament\Schemas\Components\Component> */
    abstract protected function components(): array;

    public static function getNavigationGroup(): ?string
    {
        return __('settings.group');
    }

    public static function getNavigationLabel(): string
    {
        return __('settings.'.static::titleKey());
    }

    public function getTitle(): string
    {
        return __('settings.'.static::titleKey());
    }

    public function mount(): void
    {
        $all = app(SettingsService::class)->all();
        unset($all['telegram_token_enc'], $all['telegram_webhook_secret_enc']); // secrets: no page gets it, not even encrypted

        $this->form->fill($this->stateForForm($all));
    }

    /** @param array<string, mixed> $all @return array<string, mixed> */
    protected function stateForForm(array $all): array
    {
        return $all;
    }

    /** @param array<string, mixed> $state @return array<string, mixed> */
    protected function stateForSave(array $state): array
    {
        return $state;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components($this->components());
    }

    public function save(): void
    {
        app(SettingsService::class)->update($this->stateForSave($this->form->getState()));

        Notification::make()->title(__('settings.saved'))->success()->send();
    }
}
