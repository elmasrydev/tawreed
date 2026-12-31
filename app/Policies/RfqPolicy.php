<?php

namespace App\Policies;

use App\Enums\AdminPermission;
use App\Models\Rfq;
use App\Models\User;
use App\Support\QuoteEligibility;

class RfqPolicy
{
    /**
     * Only the buyer who posted a request may open its detail screen, where
     * quotes and supplier identities are visible.
     */
    public function view(User $user, Rfq $rfq): bool
    {
        return $user->id === $rfq->buyer_id || $user->hasAdminPermission(AdminPermission::Rfqs);
    }

    /**
     * Suppliers browse the anonymised feed; the buyer's identity is stripped by
     * the view model, never by the template.
     */
    public function browse(User $user, Rfq $rfq): bool
    {
        if ($user->id === $rfq->buyer_id || $user->hasAdminPermission(AdminPermission::Rfqs)) {
            return true;
        }

        return $user->isSupplier() && $rfq->isOpen() && $rfq->isVisibleToSupplier($user);
    }

    public function create(User $user): bool
    {
        return $user->isBuyer() && $user->hasVerifiedEmail();
    }

    public function update(User $user, Rfq $rfq): bool
    {
        return $user->id === $rfq->buyer_id && $rfq->isOpen();
    }

    /**
     * A buyer resumes only their own unpublished drafts in the wizard.
     */
    public function editDraft(User $user, Rfq $rfq): bool
    {
        return $user->id === $rfq->buyer_id && $rfq->isDraft();
    }

    /**
     * Drafts were never seen by suppliers, so their owner may discard them.
     */
    public function deleteDraft(User $user, Rfq $rfq): bool
    {
        return $this->editDraft($user, $rfq);
    }

    /**
     * Verified suppliers with an active subscription may quote an open
     * request in any category or governorate that they have not quoted before,
     * but never one addressed to another supplier or posted from their own
     * buyer account.
     */
    public function quote(User $user, Rfq $rfq): bool
    {
        if (! QuoteEligibility::canQuote($user) || $rfq->isPostedByLinkedAccountOf($user)) {
            return false;
        }

        if (! $rfq->acceptsQuotes() || ! $rfq->isVisibleToSupplier($user)) {
            return false;
        }

        return ! $rfq->quotes()->where('supplier_id', $user->id)->exists();
    }
}
