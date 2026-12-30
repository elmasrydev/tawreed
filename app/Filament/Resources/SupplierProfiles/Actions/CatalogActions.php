<?php

namespace App\Filament\Resources\SupplierProfiles\Actions;

use App\Enums\AdminAbility;
use App\Enums\NotificationType;
use App\Filament\Resources\SupplierProfiles\SupplierProfileResource;
use App\Models\SupplierProfile;
use App\Services\Notifier;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * Checking a supplier's catalogue file: it stays off their public page until
 * an admin has made sure it carries no contact details.
 */
class CatalogActions
{
    /**
     * @return array<int, Action>
     */
    public static function make(): array
    {
        return [
            Action::make('openCatalog')
                ->label(__('admin.open_catalog'))
                ->icon(Heroicon::OutlinedBookOpen)
                ->color('gray')
                ->visible(fn (SupplierProfile $record): bool => $record->hasMedia('catalog'))
                ->url(fn (SupplierProfile $record): string => route('companies.catalog', $record), shouldOpenInNewTab: true),
            Action::make('toggleCatalog')
                ->authorize(fn (): bool => SupplierProfileResource::allows(AdminAbility::Approve))
                ->label(fn (SupplierProfile $record): string => $record->catalog_approved_at
                    ? __('admin.hide_catalog')
                    : __('admin.approve_catalog'))
                ->icon(Heroicon::OutlinedDocumentCheck)
                ->color(fn (SupplierProfile $record): string => $record->catalog_approved_at ? 'gray' : 'success')
                ->requiresConfirmation()
                ->modalDescription(fn (SupplierProfile $record): ?string => $record->catalog_approved_at
                    ? null
                    : __('admin.approve_catalog_confirm'))
                ->visible(fn (SupplierProfile $record): bool => $record->hasMedia('catalog'))
                ->action(function (SupplierProfile $record, Notifier $notifier): void {
                    $record->forceFill(['catalog_approved_at' => $record->catalog_approved_at ? null : now()])->save();

                    $notifier->send(
                        $record->user,
                        NotificationType::AccountReviewed,
                        $record->catalog_approved_at ? 'catalog_approved' : 'catalog_hidden',
                        [],
                        route('supplier.account'),
                    );

                    Notification::make()->success()->title(__('admin.saved'))->send();
                }),
        ];
    }
}
