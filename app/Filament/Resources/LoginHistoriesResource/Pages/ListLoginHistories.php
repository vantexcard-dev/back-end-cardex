<?php

namespace App\Filament\Resources\LoginHistoriesResource\Pages;

use App\Filament\Resources\LoginHistoriesResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListLoginHistories extends ListRecords
{
    protected static string $resource = LoginHistoriesResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
