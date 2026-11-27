<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

#[Signature('users:provision-admin {email}')]
#[Description('Create or reset a superadministrator account interactively')]
class ProvisionSuperadmin extends Command
{
    public function handle(): int
    {
        $email = mb_strtolower(trim((string) $this->argument('email')));
        $validator = Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:255']]);

        if ($validator->fails()) {
            $this->error('Enter a valid email address.');

            return self::FAILURE;
        }

        if (! $this->input->isInteractive() || ! function_exists('stream_isatty') || ! stream_isatty(STDIN)) {
            $this->error('Run this command in an interactive terminal so the password can be entered without echoing it.');

            return self::FAILURE;
        }

        $existingUser = User::query()->where('email', $email)->first();
        $name = $this->ask('Administrator name', $existingUser?->name ?? 'Administrador');
        $password = $this->secret('New password (minimum 8 characters, mixed case and a number)');
        $confirmation = $this->secret('Confirm password');

        $passwordValidator = Validator::make([
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ]);

        if ($passwordValidator->fails()) {
            foreach ($passwordValidator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $role = Role::query()->firstOrCreate(['code' => 'superadmin'], ['name' => 'Superadministrador']);
        $user = User::query()->updateOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => Hash::make($password)],
        );
        $user->roles()->syncWithoutDetaching([$role->id]);

        $this->info('Superadministrator account is ready.');

        return self::SUCCESS;
    }
}
