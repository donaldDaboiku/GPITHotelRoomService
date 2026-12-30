<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreatePlatformAdmin extends Command
{
    protected $signature = 'platform:admin {email : Sign-in email} {--name= : Display name for a new account}';

    protected $description = 'Create a platform administrator, or reset the password of an existing one';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        if (Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:160']])->fails()) {
            $this->error('Enter a valid email address.');

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();
        if ($user !== null && $user->role !== UserRole::PlatformAdmin) {
            $this->error('That email belongs to a hotel account. Use a different email.');

            return self::FAILURE;
        }
        if ($user !== null && ! $this->confirm("{$email} is already a platform administrator. Reset the password?")) {
            return self::FAILURE;
        }

        $name = $user?->name ?? trim((string) ($this->option('name') ?: $this->ask('Name')));
        $password = (string) $this->secret('Password (at least 12 characters)');
        $validator = Validator::make(
            ['name' => $name, 'password' => $password, 'password_confirmation' => (string) $this->secret('Confirm password')],
            ['name' => ['required', 'max:120'], 'password' => ['required', 'min:12', 'max:72', 'confirmed']],
        );
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $created = $user === null;
        $user ??= new User(['name' => $name, 'email' => $email, 'role' => UserRole::PlatformAdmin]);
        $user->forceFill(['password' => $password, 'status' => UserStatus::Active])->save();
        $user->tokens()->delete();
        AuditLogger::record(null, $created ? 'platform.admin_created' : 'platform.admin_password_reset', $user, ['email' => $email]);

        $this->info(($created ? 'Platform administrator created' : 'Password reset')." for {$email}. Sign in at /staff/login.");

        return self::SUCCESS;
    }
}
