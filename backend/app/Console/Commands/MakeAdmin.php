<?php

namespace App\Console\Commands;

use App\Services\Admin\UserManagementService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

#[Signature('users:make-admin {email : Email of the account to promote (created if it does not exist)}')]
#[Description('Give an account admin rights (approve users for bills, change storage limits)')]
class MakeAdmin extends Command
{
    public function handle(UserManagementService $users): int
    {
        $email = (string) $this->argument('email');

        if (Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:255']])->fails()) {
            $this->error('Please give a valid email address.');

            return self::FAILURE;
        }

        $name = null;
        $password = null;

        if (! $users->exists($email)) {
            $this->line("No account uses {$email} yet: a new admin account will be created.");
            $name = (string) $this->ask('Name');
            $password = (string) $this->secret('Password (at least 8 characters)');

            $validator = Validator::make(
                ['name' => $name, 'password' => $password],
                ['name' => ['required', 'string', 'max:255'], 'password' => ['required', 'string', Password::defaults()]],
            );
            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $message) {
                    $this->error($message);
                }

                return self::FAILURE;
            }
        }

        $result = $users->makeAdmin($email, $name, $password);

        $this->info($result['created'] ? "Admin account created for {$email}." : "{$email} is now an admin.");

        return self::SUCCESS;
    }
}
