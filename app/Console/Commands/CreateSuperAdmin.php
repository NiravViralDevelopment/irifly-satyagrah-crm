<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Creates the first platform admin, or turns an existing account into one.
 * The password is typed in, never passed on the command line or stored in code.
 *
 *   php artisan irifly:super-admin you@irifly.in --name="Ansh Patel"
 */
class CreateSuperAdmin extends Command
{
    /** @var string */
    protected $signature = 'irifly:super-admin {email : Email to sign in with} {--name= : Full name, for a new account}';

    /** @var string */
    protected $description = 'Create a platform admin who can open the Irifly console at /admin';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));

        if (Validator::make(['email' => $email], ['email' => ['required', 'email']])->fails()) {
            $this->error('Enter a valid email address.');

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();

        if ($user !== null && $user->company_id !== null) {
            $this->error("{$email} belongs to the group \"{$user->company?->name}\". Use a separate email for the platform console.");

            return self::FAILURE;
        }

        $name = (string) ($this->option('name') ?: $user?->name ?: $this->ask('Full name'));
        $password = null;

        if ($user === null || $this->confirm('Set a new password?', false)) {
            $password = (string) $this->secret('Password (at least 8 characters, letters and numbers)');
            $validator = Validator::make(['password' => $password], ['password' => ['required', Password::defaults()]]);

            if ($validator->fails()) {
                $this->error($validator->errors()->first('password'));

                return self::FAILURE;
            }

            if ($password !== (string) $this->secret('Type the password again')) {
                $this->error('The passwords do not match.');

                return self::FAILURE;
            }
        }

        $user ??= new User;
        $user->forceFill(array_filter([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'is_super_admin' => true,
            'is_active' => true,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ], fn ($v): bool => $v !== null))->save();

        Audit::log('admin.added', "Platform admin {$email} set up from the command line");
        $this->info("{$email} can now sign in and open /admin.");

        return self::SUCCESS;
    }
}
