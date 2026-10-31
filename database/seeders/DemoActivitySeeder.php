<?php

namespace Database\Seeders;

use App\Models\Record;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Sample activity for Accounts to review (php artisan db:seed --class=DemoActivitySeeder).
 */
class DemoActivitySeeder extends Seeder
{
    private const VIDEO = 'https://youtu.be/demo0000001';

    public function run(): void
    {
        $demo = User::query()->where('email', 'like', '%@demo.diahub.test')->get()->keyBy('email');

        if ($demo->isEmpty()) {
            $this->command?->warn('No sample accounts found. Run DemoUserSeeder first.');

            return;
        }

        $id = fn (string $handle) => $demo[$handle.'@demo.diahub.test']->id ?? null;
        $admin = $id('weijie.lee');

        // Start clean, so running this twice does not double everything.
        DB::table('records')->whereIn('user_id', $demo->pluck('id'))->delete();
        DB::table('chat_conversations')->whereIn('user_id', $demo->pluck('id'))->delete();

        // The normal board.
        $this->record($id('aina.rahman'), 'Sun', 120, 'approved', $admin, 20);
        $this->record($id('daniel.lim'), 'Sun', 95, 'approved', $admin, 15);
        $this->record($id('daniel.lim'), 'Whip', 40, 'approved', $admin, 12);

        // Jason: rejected records and an impossible claim.
        if ($jason = $id('jason.chong')) {
            $this->record($jason, 'Sun', 300, 'rejected', $admin, 9, 'The video shows a different player.');
            $this->record($jason, 'Whip', 180, 'rejected', $admin, 6, 'The count in the video does not match.');
            $this->record($jason, 'Sun', 400, 'rejected', $admin, 3, 'The video link is not a diabolo video.');
            $this->record($jason, 'Sun', 950, 'pending', null, 1);
        }

        // Haziq: a rejected record and an impossible Whip claim.
        if ($haziq = $id('haziq.iskandar')) {
            $this->record($haziq, 'Whip', 90, 'rejected', $admin, 5, 'The video is cut before the count ends.');
            $this->record($haziq, 'Whip', 500, 'pending', null, 1);
        }

        $this->command?->info('Sample activity added. Open Admin Panel, then Manage users, to see Accounts to review.');
    }

    private function record(?int $userId, string $trick, int $catches, string $status, ?int $admin, int $daysAgo, ?string $note = null): void
    {
        if ($userId === null) {
            return;
        }

        $at = now()->subDays($daysAgo);

        DB::table('records')->insert([
            'user_id' => $userId,
            'status' => $status,
            'trick' => $trick,
            'trick_key' => Record::keyFor($trick),
            'catches' => $catches,
            'achieved_on' => $at->toDateString(),
            'video_url' => self::VIDEO,
            'video_id' => 'demo0000001',
            'reviewed_by' => $status === 'pending' ? null : $admin,
            'reviewed_at' => $status === 'pending' ? null : $at->copy()->addHours(5),
            'review_note' => $note,
            'created_at' => $at,
            'updated_at' => $status === 'pending' ? $at : $at->copy()->addHours(5),
        ]);
    }
}
