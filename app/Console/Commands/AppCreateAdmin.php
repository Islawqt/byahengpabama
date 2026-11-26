<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class AppCreateAdmin extends Command
{
    protected $signature = 'app:create-admin
        {--name= : Full name}
        {--email= : Email used to log in}
        {--password= : At least 10 characters (you will be asked if left out)}';

    protected $description = 'Create an admin account';

    public function handle(): int
    {
        $this->newLine();
        $this->line('  Create the admin account. You will log in with this email and password.');
        $this->newLine();

        $name = $this->valid('name', $this->option('name'), fn () => $this->ask('Full name'), ['required', 'string', 'max:255']);
        $email = $name === null ? null : $this->valid('email', $this->option('email'), fn () => $this->ask('Email'), ['required', 'string', 'email', 'max:255', 'unique:users,email']);

        if ($name === null || $email === null) {
            return self::FAILURE;
        }

        $password = $this->option('password');
        $rules = ['required', 'string', Password::defaults()];

        while (true) {
            $password ??= $this->secret('Password (at least 8 characters, hidden as you type)');
            $error = Validator::make(['password' => $password], ['password' => $rules])->errors()->first('password');

            if (! $error && $this->option('password') === null && $this->secret('Type the password again') !== $password) {
                $error = 'The two passwords do not match.';
            }

            if (! $error) {
                break;
            }

            $this->error(' '.$error.' ');
            if ($this->option('password') !== null || ! $this->input->isInteractive()) {
                return self::FAILURE;
            }
            $password = null;
        }

        $user = User::forceCreate([
            'name' => $name,
            'email' => strtolower($email),
            'password' => $password,
            'role' => Role::Admin,
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);

        $this->info("  Admin account created for {$user->name} ({$user->email}).");

        return self::SUCCESS;
    }

    /**
     * Ask until the answer passes validation (or fail when not interactive).
     */
    private function valid(string $field, ?string $given, callable $ask, array $rules): ?string
    {
        $value = $given;

        while (true) {
            $value ??= $ask();
            $value = is_string($value) ? trim($value) : $value;
            $value = $field === 'email' && is_string($value) ? strtolower($value) : $value;
            $error = Validator::make([$field => $value], [$field => $rules])->errors()->first($field);

            if (! $error) {
                return $value;
            }

            $this->error(' '.$error.' ');

            if ($given !== null || ! $this->input->isInteractive()) {
                return null;
            }

            $value = null;
        }
    }
}
