<?php

namespace App\Filament\Resources\UserPaymentMethodResource\Pages;

use App\Filament\Resources\UserPaymentMethodResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditUserPaymentMethod extends EditRecord
{
    protected static string $resource = UserPaymentMethodResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
