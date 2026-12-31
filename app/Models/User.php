<?php

namespace App\Models;

use App\Enums\AdminAbility;
use App\Enums\AdminPermission;
use App\Enums\NotificationType;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use SensitiveParameter;

#[Fillable(['name', 'email', 'phone', 'password', 'role', 'locale', 'status'])]
#[Hidden(['password', 'remember_token', 'app_authentication_secret', 'app_authentication_recovery_codes'])]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'status' => UserStatus::class,
            'is_super_admin' => 'boolean',
            'muted_email_notifications' => 'array',
            'app_authentication_secret' => 'encrypted',
            'app_authentication_recovery_codes' => 'encrypted:array',
        ];
    }

    /**
     * What an admin who is not a super admin may do.
     */
    public function adminRole(): BelongsTo
    {
        return $this->belongsTo(AdminRole::class);
    }

    public function buyerProfile(): HasOne
    {
        return $this->hasOne(BuyerProfile::class);
    }

    public function supplierProfile(): HasOne
    {
        return $this->hasOne(SupplierProfile::class);
    }

    public function rfqs(): HasMany
    {
        return $this->hasMany(Rfq::class, 'buyer_id');
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class, 'supplier_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'supplier_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'supplier_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'supplier_id');
    }

    public function otpCodes(): HasMany
    {
        return $this->hasMany(OtpCode::class);
    }

    public function buyerConversations(): HasMany
    {
        return $this->hasMany(Conversation::class, 'buyer_id');
    }

    public function supplierConversations(): HasMany
    {
        return $this->hasMany(Conversation::class, 'supplier_id');
    }

    public function partnership(): HasOne
    {
        return $this->hasOne(Partnership::class);
    }

    public function tenderApplications(): HasMany
    {
        return $this->hasMany(TenderApplication::class, 'supplier_id');
    }

    public function receivedReviews(): HasMany
    {
        return $this->hasMany(Review::class, 'supplier_id');
    }

    public function isBuyer(): bool
    {
        return $this->role === UserRole::Buyer;
    }

    public function isSupplier(): bool
    {
        return $this->role === UserRole::Supplier;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isSuspended(): bool
    {
        return $this->status === UserStatus::Suspended;
    }

    /**
     * Confirmed through the emailed one-time code. Creating requests and
     * quoting both wait on it.
     */
    public function hasVerifiedEmail(): bool
    {
        return $this->email_verified_at !== null;
    }

    /**
     * The subscription that currently unlocks chats and buyer details, if any.
     */
    public function activeSubscription(): ?Subscription
    {
        return $this->subscriptions()
            ->whereIn('status', SubscriptionStatus::unlockingValues())
            ->where('ends_at', '>', now())
            ->latest('ends_at')
            ->first();
    }

    /**
     * Suppliers without an active plan keep their data but lose chat and buyer details.
     */
    public function hasActiveSubscription(): bool
    {
        return $this->subscriptions()
            ->whereIn('status', SubscriptionStatus::unlockingValues())
            ->where('ends_at', '>', now())
            ->exists();
    }

    /**
     * The free trial days of a plan come with the first one a supplier pays
     * for. Free and granted plans do not use them up.
     */
    public function hasPaidForPlan(): bool
    {
        return $this->subscriptions()->where('amount_egp', '>', 0)->exists();
    }

    /**
     * The person's account under the other role: a buyer and a supplier
     * account may share an email or phone.
     *
     * @return Collection<int, User>
     */
    public function linkedAccounts(): Collection
    {
        return self::query()
            ->linkedTo($this->email, $this->phone)
            ->whereKeyNot($this->getKey())
            ->get();
    }

    /**
     * Whether both accounts belong to the same person, judged by a shared
     * email or phone.
     */
    public function sharesContactWith(User $other): bool
    {
        return $this->email === $other->email
            || ($this->phone !== null && $this->phone === $other->phone);
    }

    /**
     * Filament only admits admins to the panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isAdmin() && ! $this->isSuspended();
    }

    /**
     * Whether this admin may do something in a section of the panel. An admin
     * with no role may do nothing.
     */
    public function hasAdminPermission(AdminPermission $permission, AdminAbility $ability = AdminAbility::View): bool
    {
        return $this->isAdmin()
            && ($this->is_super_admin || ($this->adminRole?->allows($permission, $ability) ?? false));
    }

    /**
     * Whether the second sign-in step, which every admin must have, is set up.
     */
    public function hasTwoFactorEnabled(): bool
    {
        return filled($this->app_authentication_secret);
    }

    public function isSuperAdmin(): bool
    {
        return $this->isAdmin() && $this->is_super_admin;
    }

    /**
     * Email copies are on unless the person switched that kind off.
     */
    public function wantsEmailFor(NotificationType $type): bool
    {
        return ! in_array($type->value, $this->muted_email_notifications ?? [], true);
    }

    public function getAppAuthenticationSecret(): ?string
    {
        return $this->app_authentication_secret;
    }

    public function saveAppAuthenticationSecret(#[SensitiveParameter] ?string $secret): void
    {
        $this->forceFill(['app_authentication_secret' => $secret])->save();
    }

    public function getAppAuthenticationHolderName(): string
    {
        return $this->email;
    }

    /**
     * @return ?array<string>
     */
    public function getAppAuthenticationRecoveryCodes(): ?array
    {
        return $this->app_authentication_recovery_codes;
    }

    /**
     * @param  ?array<string>  $codes
     */
    public function saveAppAuthenticationRecoveryCodes(#[SensitiveParameter] ?array $codes): void
    {
        $this->forceFill(['app_authentication_recovery_codes' => $codes])->save();
    }

    #[Scope]
    protected function role(Builder $query, UserRole $role): void
    {
        $query->where('role', $role);
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('status', UserStatus::Active);
    }

    /**
     * Accounts with this email or phone, under any role.
     */
    #[Scope]
    protected function linkedTo(Builder $query, ?string $email, ?string $phone): void
    {
        $query->where(fn (Builder $inner) => $inner
            ->when($email, fn (Builder $q) => $q->orWhere('email', $email))
            ->when($phone, fn (Builder $q) => $q->orWhere('phone', $phone))
            ->when(! $email && ! $phone, fn (Builder $q) => $q->whereRaw('1 = 0')));
    }
}
