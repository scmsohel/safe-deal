<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CouponResource\Pages;
use App\Models\Coupon;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Admin: make coupons that take something off the fee of a deal (see App\Services\Deals\CouponService). */
class CouponResource extends Resource
{
    protected static ?string $model = Coupon::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static ?int $navigationSort = 33;

    public static function getNavigationLabel(): string
    {
        return __('admin.coupons');
    }

    public static function getModelLabel(): string
    {
        return __('admin.coupon');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.coupons');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admin.coupon_sec_main'))->columns(2)->columnSpanFull()->schema([
                    TextInput::make('code')->label(__('admin.coupon_code'))->required()->maxLength(40)
                        ->regex('/^[A-Za-z0-9_-]+$/')->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, $set) => $set('code', strtoupper(trim((string) $state))))
                        ->unique(ignoreRecord: true)->helperText(__('admin.coupon_fee_note')),
                    Select::make('kind')->label(__('admin.coupon_kind'))->required()->selectablePlaceholder(false)->default('percent')->options([
                        'percent' => __('admin.kind_percent'),
                        'fixed' => __('admin.kind_fixed'),
                    ]),
                    Select::make('audience')->label(__('admin.coupon_audience'))->required()->selectablePlaceholder(false)->default('all')->live()->options([
                        'all' => __('admin.aud_all'),
                        'new' => __('admin.aud_new'),
                        'users' => __('admin.aud_users'),
                    ])->helperText(__('admin.coupon_audience_help')),
                    Select::make('users')->label(__('admin.coupon_users'))->relationship('users', 'name')->multiple()->searchable()->preload()
                        ->getOptionLabelFromRecordUsing(fn ($record) => $record->name.' ('.$record->email.')')
                        ->visible(fn (Get $get) => $get('audience') === 'users')->helperText(__('admin.coupon_users_help')),
            ]),
            Section::make(__('admin.coupon_sec_tiers'))->columns(1)->columnSpanFull()->schema([
                    Repeater::make('tiers')->label(__('admin.coupon_tiers'))->helperText(__('admin.coupon_tiers_help'))->required()->minItems(1)->addActionLabel(__('admin.add_tier'))
                        ->default([['from' => 0, 'value' => 10]])
                        ->schema([
                            TextInput::make('from')->label(__('admin.tier_from'))->numeric()->integer()->minValue(0)->required(),
                            TextInput::make('value')->label(__('admin.tier_value'))->numeric()->minValue(0)->required(),
                        ])->columns(2)->grid(2),
            ]),
            Section::make(__('admin.coupon_sec_limits'))->columns(2)->columnSpanFull()->schema([
                    TextInput::make('max_uses')->label(__('admin.coupon_max'))->helperText(__('admin.coupon_max_help'))->numeric()->integer()->minValue(1),
                    TextInput::make('per_user_max')->label(__('admin.coupon_per_user'))->numeric()->integer()->minValue(1)->default(1)->required(),
                    DateTimePicker::make('ends_at')->label(__('admin.coupon_ends'))->helperText(__('admin.coupon_ends_help'))->seconds(false),
                    Toggle::make('active')->label(__('admin.coupon_active'))->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('code')->label(__('admin.coupon_code'))->searchable()->copyable(),
                TextColumn::make('kind')->label(__('admin.coupon_kind'))->formatStateUsing(fn ($state) => $state === 'percent' ? '%' : '৳'),
                TextColumn::make('audience')->label(__('admin.coupon_audience'))->formatStateUsing(fn ($state) => __('admin.aud_'.$state)),
                TextColumn::make('used')->label(__('admin.coupon_used'))
                    ->getStateUsing(fn (Coupon $c) => $c->usesCount().($c->max_uses ? ' / '.$c->max_uses : '')),
                TextColumn::make('ends_at')->label(__('admin.coupon_ends'))->dateTime('d M Y H:i')->placeholder('-'),
                IconColumn::make('active')->label(__('admin.coupon_active'))->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCoupons::route('/'),
            'create' => Pages\CreateCoupon::route('/create'),
            'edit' => Pages\EditCoupon::route('/{record}/edit'),
        ];
    }
}
