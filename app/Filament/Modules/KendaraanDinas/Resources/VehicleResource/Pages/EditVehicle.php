<?php

namespace App\Filament\Modules\KendaraanDinas\Resources\VehicleResource\Pages;

use App\Filament\Modules\KendaraanDinas\Resources\VehicleResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditVehicle extends EditRecord
{
    protected static string $resource = VehicleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }


}

