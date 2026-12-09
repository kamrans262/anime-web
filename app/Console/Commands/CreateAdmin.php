<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'donghua:admin-create';

    protected $description = 'Create a new administrator using a hidden password prompt';

    public function handle(): int
    {
        $name = trim((string) $this->ask('Name', 'Administrator'));
        $email = strtolower(trim((string) $this->ask('Email')));
        $password = $this->secret('Password (at least 12 characters)');
        $confirmation = $this->secret('Confirm password');

        $validator = Validator::make([
            'name' => $name, 'email' => $email,
            'password' => $password, 'password_confirmation' => $confirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'max:64', 'confirmed'],
        ]);

        if ($validator->fails() || strlen((string) $password) > 72) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            if (strlen((string) $password) > 72) {
                $this->error('Password must not exceed 72 bytes.');
            }
            return self::FAILURE;
        }

        $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
        $user->role = 'admin';
        $user->save();
        $this->info('Administrator created. Sign in at /admin/login.');
        return self::SUCCESS;
    }
}
