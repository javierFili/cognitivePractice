<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/**
 * Seeds only real reference data: the content catalog and bank (with lessons and error taxonomy) and AI prompt
 * versions. Assessment forms are personal and are built on demand when the user starts them.
 * No fake users or results are ever created (create the owner with `php artisan cognitive:create-owner`).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Artisan::call('content:import', ['--strict' => true], $this->command?->getOutput());
        if (class_exists(AiPromptVersionSeeder::class)) {
            $this->call(AiPromptVersionSeeder::class);
        }
    }
}
