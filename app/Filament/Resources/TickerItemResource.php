<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TickerItemResource\Pages;
use App\Models\TickerItem;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

/** Admin: own lines for the news bar. A visitor sees the text in the language they chose. */
class TickerItemResource extends Resource
{
    protected static ?string $model = TickerItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?int $navigationSort = 31;

    public static function getNavigationLabel(): string
    {
        return __('admin.ticker_items');
    }

    public static function getModelLabel(): string
    {
        return __('admin.ticker_item');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.ticker_items');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('text_bn')->label(__('admin.ticker_bn'))->maxLength(200)->helperText(__('admin.ticker_text_help')),
            TextInput::make('text_en')->label(__('admin.ticker_en'))->maxLength(200),
            DateTimePicker::make('ends_at')->label(__('admin.ticker_ends'))->helperText(__('admin.ticker_ends_help'))->seconds(false),
            TextInput::make('sort')->label(__('admin.ticker_sort'))->numeric()->default(0)->minValue(0),
            Toggle::make('active')->label(__('admin.ticker_active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('text_bn')->label(__('admin.ticker_bn'))->limit(50),
                TextColumn::make('text_en')->label(__('admin.ticker_en'))->limit(50),
                TextColumn::make('ends_at')->label(__('admin.ticker_ends'))->dateTime('d M Y H:i')->placeholder('-'),
                IconColumn::make('active')->label(__('admin.ticker_active'))->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    /** At least one language must have text. */
    public static function checkText(array $data): array
    {
        if (blank($data['text_bn'] ?? null) && blank($data['text_en'] ?? null)) {
            throw ValidationException::withMessages(['data.text_bn' => __('admin.ticker_need_text')]);
        }

        return $data;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTickerItems::route('/'),
            'create' => Pages\CreateTickerItem::route('/create'),
            'edit' => Pages\EditTickerItem::route('/{record}/edit'),
        ];
    }
}
