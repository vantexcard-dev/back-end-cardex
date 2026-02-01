<?php

namespace App\Filament\Resources\UserPaymentMethodResource\Pages;

use App\Filament\Resources\UserPaymentMethodResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateUserPaymentMethod extends CreateRecord
{
    protected static string $resource = UserPaymentMethodResource::class;
}
