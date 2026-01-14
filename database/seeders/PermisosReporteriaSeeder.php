<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermisosReporteriaSeeder extends Seeder
{
    public function run(): void
    {
        // Crear permisos si no existen
        $permisos = [
            'Ver reporteria',
           
        ];

        foreach ($permisos as $permiso) {
            Permission::firstOrCreate(['name' => $permiso]);
        }

        // Asignar permisos al rol ADMINISTRADOR
        $adminRole = Role::where('name', 'ADMINISTRADOR')->first();
        if ($adminRole) {
            $adminRole->givePermissionTo($permisos);
        }

        // Asignar permisos al rol SUPERVISOR
        $supervisorRole = Role::where('name', 'SUPERVISOR')->first();
        if ($supervisorRole) {
            $supervisorRole->givePermissionTo(['Ver reporteria']);
        }

        $this->command->info('Permisos de reportería creados exitosamente');
    }
}