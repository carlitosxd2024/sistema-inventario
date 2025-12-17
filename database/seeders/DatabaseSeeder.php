<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;

use App\Models\Bodega;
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
        $admin = User::firstOrCreate(
            ['email' => 'root@gmail.com'],
            [
                'name' => 'Super Root',
                'ci' => '0999999999',
                'password' => Hash::make('12345678'),
            ]
        );
        $admin->assignRole('ADMIN');

        Bodega::firstOrCreate(
            ['nombre' => 'BODEGA MATRIZ'],
            [
                'direccion' => 'Dirección Principal de la Empresa',
                'numero_perchas' => 5,
                'numero_zonas' => 2,
                'estado' => 1,
                'id_auditoria' => $admin->id
            ]
        );
    }
}
