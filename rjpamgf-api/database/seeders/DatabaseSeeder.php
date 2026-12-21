<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Premier compte administrateur (à changer dès la première connexion)
        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@reseaudesjeunes-mgf-me.org')],
            [
                'name' => env('ADMIN_NAME', 'Administrateur'),
                'password' => env('ADMIN_PASSWORD', 'ChangezMoi-2026!'),
                'role' => 'admin',
                'active' => true,
            ]
        );

        $this->call([ContentSeeder::class, SitePagesSeeder::class, NetworkSeeder::class]);
    }
}
