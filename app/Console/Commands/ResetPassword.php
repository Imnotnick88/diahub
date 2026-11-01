<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\PasswordRules;
use Illuminate\Console\Command;
use Kreait\Firebase\Contract\Auth as FirebaseAuth;
use Throwable;

/** Sets a new password for an existing account. */
class ResetPassword extends Command
{
    protected $signature = 'diahub:reset-password
        {email : The account to reset}
        {--password= : The new password (you will be prompted if omitted)}
        {--email-link : Send a reset email instead of setting a password here}';

    protected $description = 'Set a new password for an account, or send a reset email';

    public function __construct(private readonly FirebaseAuth $auth)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $email = (string) $this->argument('email');

        try {
            $firebaseUser = $this->auth->getUserByEmail($email);
        } catch (Throwable $e) {
            $this->error('No Firebase account exists for '.$email);
            $this->newLine();
            $this->line('Check Firebase Console then Authentication then Users for the exact address,');
            $this->line('or create the account with:');
            $this->line('  php artisan diahub:create-user '.$email.' --role=admin');

            return self::FAILURE;
        }

        // Option A: let Firebase email a reset link, as the sign-in page does.
        if ($this->option('email-link')) {
            try {
                $link = $this->auth->getPasswordResetLink($email);
            } catch (Throwable $e) {
                $this->error('Could not generate a reset link: '.$e->getMessage());

                return self::FAILURE;
            }

            $this->newLine();
            $this->info('Password reset link for '.$email.':');
            $this->line($link);
            $this->newLine();
            $this->line('Open it in a browser to choose a new password.');
            $this->newLine();

            return self::SUCCESS;
        }

        // Option B: set the password directly.
        $password = (string) ($this->option('password') ?: $this->secret('New password ('.PasswordRules::summary().')'));

        if ($problem = PasswordRules::message($password)) {
            $this->error($problem);

            return self::FAILURE;
        }

        try {
            $this->auth->changeUserPassword($firebaseUser->uid, $password);
        } catch (Throwable $e) {
            $this->error('Could not change the password: '.$e->getMessage());

            return self::FAILURE;
        }

        $local = User::query()->where('firebase_uid', $firebaseUser->uid)->first();

        $this->newLine();
        $this->info('Password updated for '.$email.'.');
        $this->line('  Firebase UID: '.$firebaseUser->uid);
        $this->line('  DiaHub role:  '.($local?->role ?? 'no DiaHub record yet, it is created on first sign-in'));
        $this->newLine();

        return self::SUCCESS;
    }
}
