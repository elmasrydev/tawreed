<?php

namespace App\Filament\Resources\TenderApplications\Pages;

use App\Filament\Resources\TenderApplications\TenderApplicationResource;
use Filament\Resources\Pages\ListRecords;

class ListTenderApplications extends ListRecords
{
    protected static string $resource = TenderApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
