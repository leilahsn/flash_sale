<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->create([
            'mobile' => '09120000001',
            'password' => 'Password123',
        ]);

        User::factory(9)->create();

        Product::factory(10)->create();
    }
}
