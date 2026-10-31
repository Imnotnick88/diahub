<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/** Sample accounts for Manage users (php artisan db:seed --class=DemoUserSeeder). */
class DemoUserSeeder extends Seeder
{
    /** Why each suspended sample account was suspended. */
    private const REASONS = [
        'kelvin.tan' => 'Posted the same advert for a diabolo shop in the chat and comments several times.',
        'meiling.teo' => 'Logged leaderboard records with videos that showed someone else.',
    ];

    /**
     * name, email (before the @), role, days since joining, suspended
     *
     * @var list<array{0:string, 1:string, 2:string, 3:int, 4:bool}>
     */
    private const ACCOUNTS = [
        ['Aina Rahman', 'aina.rahman', 'tutor', 92, false],
        ['Daniel Lim', 'daniel.lim', 'tutor', 85, false],
        ['Priya Nair', 'priya.nair', 'tutor', 61, false],
        ['Wong Kah Wai', 'kahwai.wong', 'tutor', 40, false],
        ['Nurul Izzati', 'nurul.izzati', 'user', 88, false],
        ['Kelvin Tan', 'kelvin.tan', 'user', 76, true],
        ['Siti Aisyah', 'siti.aisyah', 'user', 70, false],
        ['Jason Chong', 'jason.chong', 'user', 54, false],
        ['Arjun Kumar', 'arjun.kumar', 'user', 47, false],
        ['Chloe Ng', 'chloe.ng', 'user', 33, false],
        ['Haziq Iskandar', 'haziq.iskandar', 'user', 26, false],
        ['Mei Ling Teo', 'meiling.teo', 'user', 19, true],
        ['Ryan Ho', 'ryan.ho', 'user', 12, false],
        ['Farah Nadia', 'farah.nadia', 'user', 7, false],
        ['Ethan Yeoh', 'ethan.yeoh', 'user', 3, false],
        ['Lee Wei Jie', 'weijie.lee', 'admin', 95, false],
    ];

    public function run(): void
    {
        // The sample administrator is the one recorded as suspending.
        $admin = User::firstOrNew(['email' => 'weijie.lee@demo.diahub.test']);
        $admin->name = 'Lee Wei Jie';
        $admin->role = 'admin';
        $admin->created_at = now()->subDays(95)->setTime(10, 0);
        $admin->save();

        foreach (self::ACCOUNTS as [$name, $handle, $role, $daysAgo, $suspended]) {
            $joined = now()->subDays($daysAgo)->setTime(10, 0);

            $user = User::firstOrNew(['email' => $handle.'@demo.diahub.test']);
            $user->name = $name;
            $user->role = $role;
            $user->created_at = $joined;
            $user->suspended_at = $suspended ? now()->subDays(max(1, intdiv($daysAgo, 3))) : null;
            $user->suspension_reason = $suspended ? (self::REASONS[$handle] ?? 'Broke the community rules.') : null;
            $user->suspended_by = $suspended ? $admin->id : null;
            $user->save();
        }

        $this->command?->info(count(self::ACCOUNTS).' sample accounts are ready (…@demo.diahub.test).');
    }
}
