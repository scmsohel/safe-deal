<?php

namespace App\Filament\Resources\UserResource\RelationManagers;

use App\Enums\DealState;
use App\Models\Deal;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Read only list of this person's deals. The actions stay on the deal page of the site. */
class BuyerDealsRelationManager extends RelationManager
{
    protected static string $relationship = 'dealsAsBuyer';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return __('admin.deals_as_buyer');
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('seller'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')->label(__('admin.code'))->searchable()->copyable(),
                TextColumn::make('title')->label(__('admin.title'))->limit(30),
                TextColumn::make('amount')->label(__('admin.amount'))->numeric()->suffix(' ৳'),
                TextColumn::make('state')->label(__('admin.state'))->badge()
                    ->formatStateUsing(fn ($state) => __('deal.states.'.($state instanceof DealState ? $state->value : $state))),
                TextColumn::make('seller.username')->label(__('admin.seller'))->placeholder('-'),
            ])
            ->recordActions([
                Action::make('open')->label(__('admin.open_deal'))->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Deal $record) => route('deals.show', $record->code))->openUrlInNewTab(),
            ]);
    }
}
