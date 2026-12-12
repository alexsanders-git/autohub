<?php

namespace App\Filament\Resources\Transmissions\Pages;

use App\Filament\Resources\Transmissions\TransmissionResource;
use App\Filament\Support\FlushesApiCacheOnReorder;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTransmissions extends ManageRecords
{
    use FlushesApiCacheOnReorder;

    protected static string $resource = TransmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
