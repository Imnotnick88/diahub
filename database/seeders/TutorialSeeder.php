<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Tutorials come from YouTube, not sample rows. */
class TutorialSeeder extends Seeder
{
    public function run(): void
    {
        $this->command?->info('Tutorials are imported from YouTube, not seeded.');
        $this->command?->line('Run: php artisan tutorials:import-youtube');
    }
}
