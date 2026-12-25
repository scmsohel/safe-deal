<?php

namespace App\Filament\Resources;

use App\Filament\Resources\NoticeResource\Pages;
use App\Models\Notice;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Admin: write a message for everyone. It shows under the bell icon in the site header until it is deleted. */
class NoticeResource extends Resource
{
    protected static ?string $model = Notice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBell;

    protected static ?int $navigationSort = 30;

    public static function getNavigationLabel(): string
    {
        return __('admin.notices');
    }

    public static function getModelLabel(): string
    {
        return __('admin.notice');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.notices');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label(__('admin.notice_title'))->required()->maxLength(160),
            Textarea::make('body')->label(__('admin.notice_body'))->helperText(__('admin.notice_help'))->required()->rows(6)->maxLength(3000),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('title')->label(__('admin.notice_title'))->searchable()->limit(50),
                TextColumn::make('body')->label(__('admin.notice_body'))->limit(70),
                TextColumn::make('created_at')->label(__('admin.created'))->dateTime('d M Y H:i')->sortable(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListNotices::route('/'),
            'create' => Pages\CreateNotice::route('/create'),
            'edit' => Pages\EditNotice::route('/{record}/edit'),
        ];
    }
}
