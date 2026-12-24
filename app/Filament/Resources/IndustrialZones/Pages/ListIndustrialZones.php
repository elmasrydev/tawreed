<?php

namespace App\Filament\Resources\IndustrialZones\Pages;

use App\Filament\Resources\IndustrialZones\IndustrialZoneResource;
use Filament\Resources\Pages\ListRecords;

class ListIndustrialZones extends ListRecords
{
    protected static string $resource = IndustrialZoneResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
