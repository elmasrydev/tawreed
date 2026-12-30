<?php

namespace App\Filament\Resources\SupplierProfiles\Pages;

use App\Actions\Admin\SaveSupplierProfile;
use App\Filament\Resources\SupplierProfiles\Actions\VerificationActions;
use App\Filament\Resources\SupplierProfiles\SupplierProfileResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditSupplierProfile extends EditRecord
{
    protected static string $resource = SupplierProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...VerificationActions::make(),
            ViewAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(SaveSupplierProfile::class)->handle($record, $data, auth()->user());
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
