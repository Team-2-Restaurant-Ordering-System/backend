<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('app:seed-if-empty', function () {
    if (Role::exists() && User::exists()) {
        $this->info('Database already seeded; skipping.');

        return 0;
    }

    $this->info('Seeding initial roles, permissions, users, and menu data...');

    return $this->call('db:seed', [
        '--force' => true,
        '--no-interaction' => true,
    ]);
})->purpose('Seed initial roles, users, and sample data when the database is empty');
