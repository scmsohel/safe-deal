<?php

namespace App\Filament\Resources\TickerItemResource\Pages;

use App\Filament\Resources\TickerItemResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTickerItem extends CreateRecord
{
    protected static string $resource = TickerItemResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return TickerItemResource::checkText($data);
    }
}
