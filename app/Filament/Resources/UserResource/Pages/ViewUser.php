<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewUser extends ViewRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // The public card exists only for a finished, unblocked profile.
            Action::make('card')->label(__('admin.public_card'))->color('gray')->openUrlInNewTab()
                ->url(fn (User $record) => $record->username ? route('profile.card', $record->username) : null)
                ->visible(fn (User $record) => filled($record->username) && $record->profile_completed_at !== null && $record->blocked_at === null),
            EditAction::make()->label(__('admin.restrictions_edit')),
        ];
    }
}
