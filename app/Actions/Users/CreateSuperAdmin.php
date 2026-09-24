<?php

// app/Actions/Users/CreateSuperAdmin.php

namespace App\Actions\Users;

use App\Actions\Roles\SyncRolesAndPermissions;
use App\Enums\Role;
use App\Events\UserRoleChanged;
use App\Models\User;
use App\Rules\KenyanPhone;
use App\Rules\NotPhoneNumber;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Creates a super admin: no school, super-admin role only.
 * Never changes an existing user.
 */
class CreateSuperAdmin
{
    public function __construct(private SyncRolesAndPermissions $syncRoles) {}

    public static function exists(): bool
    {
        // Works before the roles exist (role() would throw on a fresh database).
        return User::query()->whereHas('roles', fn ($query) => $query->where('name', Role::SuperAdmin->value))->exists();
    }

    /**
     * @param  array{name: string, phone: string, email: string, password: string, password_confirmation: string}  $input
     *
     * @throws ValidationException
     */
    public function handle(array $input): User
    {
        // Validate the values in the form they are stored, so "already used" checks can't be dodged.
        $phone = PhoneNumber::normalise($input['phone'] ?? null);
        $email = mb_strtolower(trim((string) ($input['email'] ?? '')));

        $data = Validator::make([...$input, 'phone' => $phone ?? ($input['phone'] ?? null), 'email' => $email], [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', new KenyanPhone, Rule::unique('users', 'phone')],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'confirmed', Password::defaults(), new NotPhoneNumber($phone)],
        ], [], [
            'phone' => __('validation.attributes.phone'),
        ])->validate();

        $this->syncRoles->handle();

        return DB::transaction(function () use ($data): User {
            $user = new User([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);
            $user->forceFill(['school_id' => null, 'is_active' => true, 'must_change_password' => false])->save();

            $user->assignRole(Role::SuperAdmin->value);

            UserRoleChanged::dispatch(null, $user, Role::SuperAdmin, true);

            return $user;
        });
    }
}
