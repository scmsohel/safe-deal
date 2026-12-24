<?php

namespace App\Filament\Resources;

use App\Enums\DealState;
use App\Filament\Resources\DealResource\Pages;
use App\Models\Deal;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Admin: every deal in one list. Read only; the real actions are on the deal page of the site. */
class DealResource extends Resource
{
    protected static ?string $model = Deal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 20;

    public static function getNavigationLabel(): string
    {
        return __('admin.deals');
    }

    public static function getModelLabel(): string
    {
        return __('admin.deal');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.deals');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['buyer', 'seller']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')->label(__('admin.code'))->searchable()->copyable(),
                TextColumn::make('title')->label(__('admin.title'))->searchable()->limit(30),
                TextColumn::make('amount')->label(__('admin.amount'))->numeric()->suffix(' ৳')->sortable(),
                TextColumn::make('state')->label(__('admin.state'))->badge()
                    ->formatStateUsing(fn ($state) => __('deal.states.'.($state instanceof DealState ? $state->value : $state)))
                    ->color(fn ($state) => match ($state instanceof DealState ? $state->tone() : 'wait') {
                        'good' => 'success',
                        'bad' => 'danger',
                        'action' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('buyer.username')->label(__('admin.buyer'))->placeholder('-')->searchable(),
                TextColumn::make('seller.username')->label(__('admin.seller'))->placeholder('-')->searchable(),
                TextColumn::make('created_at')->label(__('admin.created'))->dateTime('d M Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('state')->label(__('admin.state'))
                    ->options(collect(DealState::cases())->mapWithKeys(fn ($s) => [$s->value => __('deal.states.'.$s->value)])->all()),
            ])
            ->recordActions([
                Action::make('open')->label(__('admin.open_deal'))->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Deal $record) => route('deals.show', $record->code))->openUrlInNewTab(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDeals::route('/'),
        ];
    }
}
