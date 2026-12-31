<?php

namespace App\Actions\Admin;

use App\Enums\AdminAbility;
use App\Enums\AdminPermission;
use App\Enums\DocumentStatus;
use App\Enums\NotificationType;
use App\Enums\SupplierDocumentType;
use App\Models\SupplierProfile;
use App\Models\User;
use App\Services\Notifier;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class SaveSupplierProfile
{
    /**
     * The verified identifiers, each with the document that proves it.
     *
     * @var array<string, SupplierDocumentType>
     */
    private const IDENTIFIERS = [
        'commercial_reg_no' => SupplierDocumentType::CommercialRegistration,
        'tax_number' => SupplierDocumentType::TaxCard,
    ];

    public function __construct(private Notifier $notifier) {}

    /**
     * Saves company details an admin edited. A new registration or tax number
     * was never checked against its document, so that document is reviewed
     * again and a verified supplier loses the badge until they are approved.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     */
    public function handle(SupplierProfile $profile, array $data, User $admin): SupplierProfile
    {
        return DB::transaction(function () use ($profile, $data, $admin): SupplierProfile {
            $profile->fill($data);
            $changed = array_filter(
                self::IDENTIFIERS,
                fn (string $attribute): bool => $profile->isDirty($attribute),
                ARRAY_FILTER_USE_KEY,
            );

            if ($changed !== [] && ! $admin->hasAdminPermission(AdminPermission::Suppliers, AdminAbility::Approve)) {
                throw new AuthorizationException;
            }

            $profile->save();

            if ($changed === []) {
                return $profile;
            }

            $profile->documents()
                ->whereIn('type', $changed)
                ->where('status', DocumentStatus::Accepted)
                ->get()
                ->each(fn ($document) => $document->forceFill(['status' => DocumentStatus::Pending, 'reviewed_at' => null])->save());

            if ($profile->returnToReview()) {
                $this->notifier->send(
                    $profile->user,
                    NotificationType::AccountReviewed,
                    'account_pending',
                    [],
                    route('supplier.account', ['tab' => 'documents']),
                );
            }

            return $profile;
        });
    }
}
