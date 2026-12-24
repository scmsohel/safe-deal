<?php

namespace App\Filament\Pages;

use App\Services\Settings\SettingsService;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class PlatformSettings extends Page
{
    protected string $view = 'filament.pages.platform-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 90;

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function getNavigationLabel(): string
    {
        return __('settings.title');
    }

    public function getTitle(): string
    {
        return __('settings.title');
    }

    public function mount(): void
    {
        $all = app(SettingsService::class)->all();
        // Stored as one number and type per method; the form shows only the methods that have a number.
        $all['accounts'] = [];
        foreach (config('safedeal.payout_methods') as $m) {
            if ($all["admin_{$m}_number"] !== '') {
                $all['accounts'][] = ['method' => $m, 'type' => $all["admin_{$m}_type"], 'number' => $all["admin_{$m}_number"]];
            }
        }

        $this->form->fill($all);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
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

                Section::make(__('settings.fee_section'))
                    ->description(__('settings.fee_help'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('fee_percent')->label(__('settings.fee_percent'))->numeric()->minValue(0)->maxValue(100)->suffix('%')->required(),
                        TextInput::make('fee_minimum')->label(__('settings.fee_minimum'))->numeric()->integer()->minValue(0)->suffix('৳')->required(),
                    ]),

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

                Section::make(__('settings.contact_section'))
                    ->description(__('settings.contact_help'))
                    ->columns(3)
                    ->schema([
                        TextInput::make('contact_telegram')->label('Telegram')->url()->placeholder('https://t.me/...'),
                        TextInput::make('contact_whatsapp')->label('WhatsApp')->url()->placeholder('https://wa.me/...'),
                        TextInput::make('contact_facebook')->label('Facebook')->url()->placeholder('https://facebook.com/...'),
                    ]),
            ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $accounts = collect($state['accounts'] ?? [])->keyBy('method');
        foreach (config('safedeal.payout_methods') as $m) {
            $state["admin_{$m}_number"] = $accounts[$m]['number'] ?? '';
            $state["admin_{$m}_type"] = $accounts[$m]['type'] ?? 'personal';
        }
        unset($state['accounts']);

        app(SettingsService::class)->update($state);

        Notification::make()->title(__('settings.saved'))->success()->send();
    }
}
