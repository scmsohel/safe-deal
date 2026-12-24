<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Filament\Resources\UserResource\RelationManagers;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Admin: find a person and set what they may do (buy, sell, selling limit). */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 10;

    public static function getNavigationLabel(): string
    {
        return __('admin.users');
    }

    public static function getModelLabel(): string
    {
        return __('admin.user');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.users');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admin.restrictions'))
                ->description(__('admin.restrictions_help'))
                ->schema([
                    Toggle::make('buy_blocked')->label(__('admin.buy_blocked')),
                    Toggle::make('sell_blocked')->label(__('admin.sell_blocked')),
                    TextInput::make('sell_max_amount')->label(__('admin.sell_max_amount'))->helperText(__('admin.sell_max_amount_help'))
                        ->numeric()->integer()->minValue(1)->suffix('৳'),
                    Textarea::make('restriction_reason')->label(__('admin.restriction_reason'))->helperText(__('admin.restriction_reason_help'))
                        ->maxLength(300)->rows(2),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label(__('admin.name'))->searchable()->sortable(),
                TextColumn::make('username')->label(__('admin.username'))->searchable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('phone')->label(__('admin.phone'))->searchable(),
                TextColumn::make('kyc_status')->label(__('admin.kyc'))->badge(),
                IconColumn::make('buy_blocked')->label(__('admin.buy_blocked_short'))->boolean(),
                IconColumn::make('sell_blocked')->label(__('admin.sell_blocked_short'))->boolean(),
                TextColumn::make('sell_max_amount')->label(__('admin.sell_max_amount'))->placeholder('-'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\SellerDealsRelationManager::class,
            RelationManagers\BuyerDealsRelationManager::class,
            RelationManagers\RatingsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
