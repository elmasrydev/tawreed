<?php

namespace App\Actions\Admin;

use App\Enums\NotificationType;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Models\Rfq;
use App\Models\SupplierProfile;
use App\Models\User;
use App\Services\Notifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DecideSupplierVerification
{
    public function __construct(private Notifier $notifier) {}

    /**
     * Records the verification team's decision. Approving grants the badge that
     * buyers see on every quote, so the deciding admin is recorded with it.
     * Suspending also locks the account out of signing in, and any other
     * decision lets a suspended account back in. The badge is only granted
     * once every required document has been accepted.
     *
     * @throws ValidationException
     */
    public function handle(
        SupplierProfile $profile,
        VerificationStatus $status,
        User $admin,
        ?string $note = null,
    ): SupplierProfile {
        if ($status === VerificationStatus::Verified && ! $profile->hasAcceptedRequiredDocuments()) {
            throw ValidationException::withMessages([
                'verification_status' => __('admin.verify_requires_documents'),
            ]);
        }

        return DB::transaction(function () use ($profile, $status, $admin, $note): SupplierProfile {
            $isFirstApproval = $status === VerificationStatus::Verified && $profile->first_verified_at === null;

            $profile->forceFill([
                'verification_status' => $status,
                'verification_note' => $note,
                'verified_at' => $status === VerificationStatus::Verified ? now() : null,
                'first_verified_at' => $isFirstApproval ? now() : $profile->first_verified_at,
                'verified_by' => $admin->id,
            ])->save();

            $profile->user->forceFill([
                'status' => $status === VerificationStatus::Suspended ? UserStatus::Suspended : UserStatus::Active,
            ])->save();

            // A suspended supplier cannot sign in to read it.
            if ($status !== VerificationStatus::Suspended) {
                $this->notifier->send(
                    $profile->user,
                    NotificationType::AccountReviewed,
                    "account_{$status->value}",
                    [],
                    route('supplier.account', ['tab' => 'documents']),
                );
            }

            if ($isFirstApproval) {
                $this->tellWaitingBuyers($profile);
            }

            return $profile;
        });
    }

    /**
     * Buyers with an open public request in the new supplier's line of work
     * hear, once each, that someone suitable has joined. A supplier approved
     * again after a new review has not just joined.
     */
    private function tellWaitingBuyers(SupplierProfile $profile): void
    {
        Rfq::query()
            ->publiclyListed()
            ->matchingSupplier($profile)
            ->notPostedByLinkedAccountOf($profile->user)
            ->with('buyer')
            ->latest('published_at')
            ->get()
            ->unique('buyer_id')
            ->each(fn (Rfq $rfq) => $this->notifier->send(
                $rfq->buyer,
                NotificationType::SupplierMatched,
                'supplier_matched',
                ['supplier' => $profile->company_name, 'title' => $rfq->title],
                route('companies.show', $profile),
            ));
    }
}
