<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\PasswordRules;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Kreait\Firebase\Contract\Auth as FirebaseAuth;
use Throwable;

/** Creates an account directly, without going through the sign-up page. */
class CreateUser extends Command
{
    protected $signature = 'diahub:create-user
        {email : The email address for the account}
        {--password= : The password (you will be prompted if omitted)}
        {--name= : Display name}
        {--role=user : user, tutor or admin}';

    protected $description = 'Create an account in Firebase and DiaHub in one step';

    public function __construct(private readonly FirebaseAuth $auth)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $role = (string) $this->option('role');
        $name = (string) ($this->option('name') ?: '');

        if (! in_array($role, User::ROLES, true)) {
            $this->error('"'.$role.'" is not a valid role. Choose one of: '.implode(', ', User::ROLES));

            return self::FAILURE;
        }

        // Prompting keeps the password out of your shell history.
        $password = (string) ($this->option('password') ?: $this->secret('Password ('.PasswordRules::summary().')'));

        if ($problem = PasswordRules::message($password)) {
            $this->error($problem);

            return self::FAILURE;
        }

        // Reuse the Firebase account if one already exists for this email.
        $firebaseUser = null;

        try {
            $firebaseUser = $this->auth->getUserByEmail($email);
            $this->line('An existing Firebase account was found for '.$email.'.');

            if ($this->confirm('Set its password to what you just entered?', false)) {
                $this->auth->changeUserPassword($firebaseUser->uid, $password);
                $this->info('Password updated.');
            }
        } catch (Throwable $e) {
            // No account yet, so create one.
            try {
                $firebaseUser = $this->auth->createUserWithEmailAndPassword($email, $password);
                $this->info('Firebase account created.');
            } catch (Throwable $creation) {
                $this->error('Could not create the Firebase account:');
                $this->line('  '.$creation->getMessage());

                return self::FAILURE;
            }
        }

        $displayName = $name ?: ($firebaseUser->displayName ?: Str::before($email, '@'));

        if ($displayName !== $firebaseUser->displayName) {
            try {
                $this->auth->updateUser($firebaseUser->uid, ['displayName' => $displayName]);
            } catch (Throwable $e) {
                $this->warn('The display name could not be set, continuing anyway.');
            }
        }

        // The matching row in MySQL, which is where the role lives.
        $user = User::firstOrNew(['firebase_uid' => $firebaseUser->uid]);
        $wasNew = ! $user->exists;

        $user->email = $email;
        $user->name = $displayName;
        $user->role = $role;
        $user->save();

        $this->newLine();
        $this->info(($wasNew ? 'Created ' : 'Updated ').$displayName.' ('.$email.') as '.$role.'.');
        $this->line('  Firebase UID: '.$firebaseUser->uid);
        $this->newLine();
        $this->line('Sign in at http://127.0.0.1:8000/login with that email and password.');
        $this->newLine();

        return self::SUCCESS;
    }
}
