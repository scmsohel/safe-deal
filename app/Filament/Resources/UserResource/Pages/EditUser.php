<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    /** User fields are not mass assignable on purpose, so save only the restriction fields, by hand. */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->forceFill(Arr::only($data, ['buy_blocked', 'sell_blocked', 'sell_max_amount', 'restriction_reason']))->save();

        return $record;
    }
}
