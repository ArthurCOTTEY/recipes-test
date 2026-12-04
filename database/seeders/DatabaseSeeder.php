<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed a local demo database. Demo accounts use the password "password"
     * and must never exist in production.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('The demo seeder must not run in production.');
        }

        $accounts = [
            UserRole::Admin->value => ['Admin Mijote', 'admin@example.com', 'admin'],
            UserRole::Editor->value => ['Mijote Kitchen', 'editor@example.com', 'mijote'],
            UserRole::Moderator->value => ['Modération', 'moderator@example.com', 'moderation'],
            UserRole::Member->value => ['Test User', 'test@example.com', 'testuser'],
        ];

        foreach ($accounts as $role => [$name, $email, $username]) {
            User::factory()->role(UserRole::from($role))->create([
                'name' => $name,
                'email' => $email,
                'username' => $username,
                'locale' => 'fr',
            ]);
        }

        $this->callWith(DemoContentSeeder::class, [
            'author' => User::query()->where('role', UserRole::Editor)->firstOrFail(),
        ]);
    }
}
