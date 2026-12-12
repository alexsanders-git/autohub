<?php

namespace App\Filament\Resources\FuelTypes\Pages;

use App\Filament\Resources\FuelTypes\FuelTypeResource;
use App\Filament\Support\FlushesApiCacheOnReorder;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageFuelTypes extends ManageRecords
{
    use FlushesApiCacheOnReorder;

    protected static string $resource = FuelTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
