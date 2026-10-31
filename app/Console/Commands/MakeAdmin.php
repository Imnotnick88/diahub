<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/** Grants a role to an existing account from the command line. */
class MakeAdmin extends Command
{
    protected $signature = 'diahub:make-admin
        {email? : The email address of the account to promote}
        {--role=admin : The role to grant (user, tutor or admin)}
        {--list : List every account and its current role}';

    protected $description = 'Grant the administrator role to an account';

    public function handle(): int
    {
        if ($this->option('list')) {
            return $this->listAccounts();
        }

        $role = (string) $this->option('role');

        if (! in_array($role, User::ROLES, true)) {
            $this->error('"'.$role.'" is not a valid role. Choose one of: '.implode(', ', User::ROLES));

            return self::FAILURE;
        }

        $email = $this->argument('email');

        if (blank($email)) {
            $this->error('Which account? Pass an email address, for example:');
            $this->line('  php artisan diahub:make-admin you@example.com');
            $this->newLine();
            $this->line('Or see who has registered:');
            $this->line('  php artisan diahub:make-admin --list');

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            $this->error('No account found for '.$email);
            $this->newLine();
            $this->line('Register through the website first, then run this again.');
            $this->line('Accounts that do exist:');

            $this->listAccounts();

            return self::FAILURE;
        }

        if ($user->role === $role) {
            $this->info($user->name.' is already '.$role.'. Nothing to change.');

            return self::SUCCESS;
        }

        $previous = $user->role;
        $user->role = $role;
        $user->save();

        $this->newLine();
        $this->info($user->name.' ('.$user->email.') is now '.$role.'.');
        $this->line('  Previous role: '.$previous);
        $this->newLine();
        $this->line('Sign out and back in for the change to show in the top bar.');
        $this->newLine();

        return self::SUCCESS;
    }

    /** Print every account with its role. */
    private function listAccounts(): int
    {
        $users = User::query()->orderBy('id')->get();

        if ($users->isEmpty()) {
            $this->warn('No accounts have registered yet.');
            $this->line('Visit /register on the site to create one.');

            return self::SUCCESS;
        }

        $this->newLine();
        $this->table(
            ['ID', 'Name', 'Email', 'Role'],
            $users->map(fn (User $user): array => [
                $user->id,
                $user->name,
                $user->email,
                $user->role,
            ])->all()
        );

        return self::SUCCESS;
    }
}
