<?php

namespace App\Filament\Resources\WalletsResource\Pages;

use App\Filament\Resources\WalletsResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditWallets extends EditRecord
{
    protected static string $resource = WalletsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
