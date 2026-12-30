<?php

namespace App\Filament\Pages\Auth;

use App\Enums\NotificationType;
use App\Models\User;
use App\Rules\DiffersFromLinkedAccountPasswords;
use App\Rules\StrongAdminPassword;
use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Forms\Components\CheckboxList;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use SensitiveParameter;

/**
 * An admin's own page: name, password, email preferences and two-factor
 * sign-in. The email address is changed by a super admin, under users.
 */
class EditProfile extends BaseEditProfile
{
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            $this->getNameFormComponent(),
            $this->getPasswordFormComponent()
                ->helperText(__('auth_ui.admin_password_hint'))
                ->rules(fn (Get $get): array => StrongAdminPassword::rules($this->getUser()->email, $get('name')))
                ->rule(fn (): DiffersFromLinkedAccountPasswords => new DiffersFromLinkedAccountPasswords(
                    $this->getUser()->email,
                    $this->getUser()->phone,
                    $this->getUser()->getKey(),
                )),
            $this->getPasswordConfirmationFormComponent(),
            $this->getCurrentPasswordFormComponent(),
            CheckboxList::make('email_notifications')
                ->label(__('notifications.email_preferences'))
                ->helperText(__('notifications.email_preferences_hint'))
                ->options(fn (): array => collect($this->types())
                    ->mapWithKeys(fn (NotificationType $type): array => [$type->value => $type->label()])->all()),
        ]);
    }

    /**
     * Asked for only when the password is being changed.
     */
    protected function getCurrentPasswordFormComponent(): Component
    {
        return parent::getCurrentPasswordFormComponent()->visible(fn (Get $get): bool => filled($get('password')));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var User $admin */
        $admin = $this->getUser();

        return [
            'name' => $admin->name,
            'email_notifications' => collect($this->types())
                ->filter(fn (NotificationType $type): bool => $admin->wantsEmailFor($type))
                ->map(fn (NotificationType $type): string => $type->value)
                ->values()
                ->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, #[SensitiveParameter] array $data): Model
    {
        $wanted = $data['email_notifications'] ?? [];

        $record->forceFill([
            ...Arr::only($data, ['name', 'password']),
            'muted_email_notifications' => collect($this->types())
                ->map(fn (NotificationType $type): string => $type->value)
                ->diff($wanted)
                ->values()
                ->all(),
        ])->save();

        return $record;
    }

    /**
     * The kinds this admin can receive, given their sections.
     *
     * @return array<int, NotificationType>
     */
    private function types(): array
    {
        /** @var User $admin */
        $admin = $this->getUser();

        return array_filter(
            NotificationType::forRole($admin->role),
            fn (NotificationType $type): bool => $type->adminPermission() === null || $admin->hasAdminPermission($type->adminPermission()),
        );
    }
}
