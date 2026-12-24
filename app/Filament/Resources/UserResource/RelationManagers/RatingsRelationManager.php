<?php

namespace App\Filament\Resources\UserResource\RelationManagers;

use App\Models\Rating;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Reviews other people wrote about this person. The admin can hide a review (it stops counting and showing). */
class RatingsRelationManager extends RelationManager
{
    protected static string $relationship = 'ratingsReceived';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return __('admin.reviews');
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['rater', 'deal']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('stars')->label(__('admin.stars')),
                TextColumn::make('comment')->label(__('admin.comment'))->wrap()->limit(120)->placeholder('-'),
                TextColumn::make('rater.username')->label(__('admin.from')),
                TextColumn::make('deal.code')->label(__('admin.code')),
                IconColumn::make('hidden_at')->label(__('admin.hidden'))->boolean()->getStateUsing(fn (Rating $record) => $record->hidden_at !== null),
            ])
            ->recordActions([
                Action::make('toggle')
                    ->label(fn (Rating $record) => $record->hidden_at ? __('admin.show') : __('admin.hide'))
                    ->requiresConfirmation()
                    ->action(fn (Rating $record) => $record->update(['hidden_at' => $record->hidden_at ? null : now()])),
            ]);
    }
}
