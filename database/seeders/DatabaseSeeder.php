<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Roles
        $roles = ['ADMIN', 'BODEGA'];
        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role]);
        }

        // Usuario admin
        User::firstOrCreate(
            ['email' => 'root@gmail.com'],
            [
                'name' => 'Super Root',
                'ci' => '0999999999',
                'password' => Hash::make('12345678'),
            ]
        )->assignRole('ADMIN');
    }
}
