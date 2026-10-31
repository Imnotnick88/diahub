<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Kreait\Firebase\Contract\Auth as FirebaseAuth;
use Throwable;

/** Checks that the Firebase credentials load and the project can be reached. */
class FirebaseCheck extends Command
{
    protected $signature = 'firebase:check';

    protected $description = 'Check that DiaHub can connect to Firebase';

    public function handle(): int
    {
        $this->newLine();
        $this->line('Checking Firebase connection...');
        $this->newLine();

        // 1. Is the credentials file configured and present?
        $credentials = config('firebase.projects.app.credentials');

        if (is_array($credentials)) {
            $credentials = $credentials['file'] ?? null;
        }

        if (blank($credentials)) {
            $this->error('FIREBASE_CREDENTIALS is not set in your .env file.');

            return self::FAILURE;
        }

        $path = str_starts_with($credentials, '/') || preg_match('/^[A-Za-z]:/', $credentials)
            ? $credentials
            : base_path($credentials);

        if (! is_file($path)) {
            $this->error('The service account file was not found at:');
            $this->line('  '.$path);
            $this->newLine();
            $this->line('Check the FIREBASE_CREDENTIALS path in your .env file.');

            return self::FAILURE;
        }

        $this->info('[OK]  Service account file found.');

        // 2. Does it look like a real service account key?
        $json = json_decode((string) file_get_contents($path), true);

        if (! is_array($json) || ($json['type'] ?? null) !== 'service_account') {
            $this->error('That file is not a Firebase service account key.');

            return self::FAILURE;
        }

        $this->info('[OK]  Project: '.($json['project_id'] ?? 'unknown'));

        // 3. Can we actually reach Firebase? This makes a real API call.
        try {
            /** @var FirebaseAuth $auth */
            $auth = app(FirebaseAuth::class);

            $count = 0;
            foreach ($auth->listUsers(5) as $ignored) {
                $count++;
            }

            $this->info('[OK]  Connected to Firebase Authentication.');
            $this->line('      Registered users found: '.$count);
        } catch (Throwable $e) {
            $this->newLine();
            $this->error('Could not reach Firebase Authentication.');
            $this->line('  '.$e->getMessage());
            $this->newLine();
            $this->line('Common causes:');
            $this->line('  - No internet connection');
            $this->line('  - The service account key has been revoked or replaced');
            $this->line('  - Authentication has not been enabled in the Firebase console');

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('Firebase is connected and ready.');
        $this->newLine();

        return self::SUCCESS;
    }
}
