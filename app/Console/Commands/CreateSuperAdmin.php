<?php

// app/Console/Commands/CreateSuperAdmin.php

namespace App\Console\Commands;

use App\Actions\Users\CreateSuperAdmin as CreateSuperAdminAction;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Creates the first super admin safely: no seeder, no hard-coded credentials,
 * and the password is never printed. --force adds another super admin; it never changes an existing one.
 */
#[Signature('teos:create-super-admin {--force : Create another super admin even if one already exists}')]
#[Description('Create a TEOS super admin (asks for name, phone, email and password)')]
class CreateSuperAdmin extends Command
{
    public function handle(CreateSuperAdminAction $createSuperAdmin): int
    {
        if (CreateSuperAdminAction::exists() && ! $this->option('force')) {
            $this->components->error('A super admin already exists. Use --force to create another one (existing super admins are never changed).');

            return self::FAILURE;
        }

        $input = [
            'name' => text(label: 'Full name', required: true),
            'phone' => text(label: 'Phone number', placeholder: '0712345678', required: true),
            'email' => text(label: 'Email', required: true),
            'password' => password(label: 'Password (at least 8 characters, not the phone number)', required: true),
            'password_confirmation' => password(label: 'Type the password again', required: true),
        ];

        try {
            $user = $createSuperAdmin->handle($input);
        } catch (ValidationException $exception) {
            foreach ($exception->validator->errors()->all() as $message) {
                $this->components->error($message);
            }

            return self::FAILURE;
        }

        $this->components->info("Super admin created: {$user->name} ({$user->phone_display}).");

        return self::SUCCESS;
    }
}
