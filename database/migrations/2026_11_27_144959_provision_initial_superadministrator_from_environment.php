<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $email = mb_strtolower(trim((string) config('services.initial_admin.email')));
        $password = (string) config('services.initial_admin.password');

        if ($email === '' && $password === '') {
            return;
        }

        if ($email === '' || $password === '') {
            throw new RuntimeException('Set both INITIAL_ADMIN_EMAIL and INITIAL_ADMIN_PASSWORD before running this migration.');
        }

        Validator::make(['email' => $email, 'password' => $password], [
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', Password::min(12)->mixedCase()->numbers()->symbols()],
        ])->validate();

        $role = Role::query()->where('code', 'superadmin')->firstOrFail();
        $user = User::query()->firstOrCreate(
            ['email' => $email],
            ['name' => 'Administrador', 'password' => Hash::make($password)],
        );
        $user->roles()->syncWithoutDetaching([$role->id]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Keep the provisioned account when rolling back; deletion is never implicit.
    }
};
