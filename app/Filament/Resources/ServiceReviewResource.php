<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ServiceReviewResource\Pages;
use App\Models\ServiceReview;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;

/** Admin: what buyers and sellers say about Safe Deal itself. Read only; a review can be hidden. */
class ServiceReviewResource extends Resource
{
    protected static ?string $model = ServiceReview::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static ?int $navigationSort = 32;

    public static function getNavigationLabel(): string
    {
        return __('admin.service_reviews');
    }

    public static function getModelLabel(): string
    {
        return __('admin.service_review');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.service_reviews');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['user', 'deal']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('stars')->label(__('admin.stars'))->sortable(),
                TextColumn::make('comment')->label(__('admin.comment'))->wrap()->limit(160)->placeholder('-'),
                TextColumn::make('user.username')->label(__('admin.from'))->searchable(),
                TextColumn::make('deal.code')->label(__('admin.code'))->searchable(),
                TextColumn::make('created_at')->label(__('admin.created'))->dateTime('d M Y H:i')->sortable(),
                IconColumn::make('is_public')->label(__('admin.on_home'))->boolean(),
                IconColumn::make('hidden_at')->label(__('admin.hidden'))->boolean()->getStateUsing(fn (ServiceReview $r) => $r->hidden_at !== null),
            ])
            ->filters([
                Filter::make('low')->label(__('admin.low_only'))->query(fn ($q) => $q->where('stars', '<=', 2)),
            ])
            ->recordActions([
                Action::make('toggle')
                    ->label(fn (ServiceReview $r) => $r->hidden_at ? __('admin.show') : __('admin.hide'))
                    ->requiresConfirmation()
                    ->action(fn (ServiceReview $r) => $r->update(['hidden_at' => $r->hidden_at ? null : now()])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListServiceReviews::route('/')];
    }
}
