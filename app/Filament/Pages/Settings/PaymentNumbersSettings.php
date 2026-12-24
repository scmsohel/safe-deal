<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\SettingsPage;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class PaymentNumbersSettings extends SettingsPage
{
    protected static ?string $slug = 'settings/numbers';

    protected static ?int $navigationSort = 95;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static function titleKey(): string
    {
        return 'numbers_section';
    }

    protected function stateForForm(array $all): array
    {
        // Stored as one number and type per method; the form shows only the methods that have a number.
        $all['accounts'] = [];
        foreach (config('safedeal.payout_methods') as $m) {
            if ($all["admin_{$m}_number"] !== '') {
                $all['accounts'][] = ['method' => $m, 'type' => $all["admin_{$m}_type"], 'number' => $all["admin_{$m}_number"]];
            }
        }

        return $all;
    }

    protected function stateForSave(array $state): array
    {
        $accounts = collect($state['accounts'] ?? [])->keyBy('method');
        foreach (config('safedeal.payout_methods') as $m) {
            $state["admin_{$m}_number"] = $accounts[$m]['number'] ?? '';
            $state["admin_{$m}_type"] = $accounts[$m]['type'] ?? 'personal';
        }
        unset($state['accounts']);

        return $state;
    }

    protected function components(): array
    {
        return [
            Section::make(__('settings.numbers_section'))
                ->description(__('settings.numbers_help'))
                ->schema([
                    Repeater::make('accounts')
                        ->hiddenLabel()
                        ->columns(3)
                        ->defaultItems(0)
                        ->maxItems(count(config('safedeal.payout_methods')))
                        ->reorderable(false)
                        ->addActionLabel(__('settings.account_add'))
                        ->schema([
                            Select::make('method')->label(__('settings.account_method'))->required()->native(false)
                                ->options(collect(config('safedeal.payout_methods'))->mapWithKeys(fn ($m) => [$m => __('account.methods.'.$m)])->all())
                                ->disableOptionsWhenSelectedInSiblingRepeaterItems(),
                            Select::make('type')->label(__('settings.account_type'))->required()->native(false)->default('personal')
                                ->options(['personal' => __('settings.type_personal'), 'agent' => __('settings.type_agent')]),
                            TextInput::make('number')->label(__('settings.account_number'))->required()->tel()->placeholder('01XXXXXXXXX')
                                ->regex('/^01[3-9]\d{8}$/'),
                        ]),
                ]),
        ];
    }
}
