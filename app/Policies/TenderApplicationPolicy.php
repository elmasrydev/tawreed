<?php

namespace App\Policies;

use App\Enums\AdminAbility;
use App\Enums\AdminPermission;
use App\Models\TenderApplication;
use App\Models\User;

class TenderApplicationPolicy
{
    /**
     * Seen only by the supplier who applied and the admins who handle tenders.
     */
    public function view(User $user, TenderApplication $application): bool
    {
        return $user->id === $application->supplier_id
            || $user->hasAdminPermission(AdminPermission::Tenders);
    }

    /**
     * The uploaded files are for the applicant and admins cleared for
     * sensitive documents.
     */
    public function viewDocuments(User $user, TenderApplication $application): bool
    {
        return $user->id === $application->supplier_id
            || $user->hasAdminPermission(AdminPermission::Tenders, AdminAbility::ViewSensitive);
    }

    public function viewAny(User $user): bool
    {
        return $user->hasAdminPermission(AdminPermission::Tenders);
    }

    public function update(User $user, TenderApplication $application): bool
    {
        return $user->hasAdminPermission(AdminPermission::Tenders, AdminAbility::Approve);
    }
}
