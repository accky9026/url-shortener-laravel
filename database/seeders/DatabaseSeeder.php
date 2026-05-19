<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create SuperAdmin using raw SQL as required
        $now = now()->toDateTimeString();

        DB::statement("
            INSERT INTO users (name, email, password, role, company_id, email_verified_at, created_at, updated_at)
            VALUES (
                'Super Admin',
                'superadmin@urlshortener.com',
                '" . Hash::make('SuperAdmin@123') . "',
                'superadmin',
                NULL,
                '{$now}',
                '{$now}',
                '{$now}'
            )
        ");

        $this->command->info('SuperAdmin seeded successfully.');
        $this->command->info('Email: superadmin@urlshortener.com');
        $this->command->info('Password: SuperAdmin@123');
    }
}
