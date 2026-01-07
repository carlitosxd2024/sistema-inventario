<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class TransferenciasPermisosSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Crear permisos para transferencias
        $permisos = [
            'Ver transferencias',
            'Crear transferencias',
            'Aprobar transferencias',
            'Completar transferencias',
            'Cancelar transferencias',
        ];

        foreach ($permisos as $permiso) {
            Permission::firstOrCreate(['name' => $permiso]);
        }

        // Asignar permisos al rol Admin (ajusta según tu estructura)
        $adminRole = Role::where('name', 'Admin')->first();

        if ($adminRole) {
            $adminRole->givePermissionTo($permisos);
            $this->command->info('✅ Permisos de transferencias asignados al rol Admin');
        }

        // Asignar permisos al rol Bodeguero (si existe)
        $bodegueroRole = Role::where('name', 'Bodeguero')->first();

        if ($bodegueroRole) {
            $bodegueroRole->givePermissionTo([
                'Ver transferencias',
                'Crear transferencias',
                'Completar transferencias'
            ]);
            $this->command->info('✅ Permisos de transferencias asignados al rol Bodeguero');
        }

        // Asignar permisos al rol Jefe de Bodega (si existe)
        $jefeRole = Role::where('name', 'Jefe de Bodega')->first();

        if ($jefeRole) {
            $jefeRole->givePermissionTo($permisos);
            $this->command->info('✅ Permisos de transferencias asignados al rol Jefe de Bodega');
        }

        $this->command->info('✅ Seeder de permisos de transferencias ejecutado correctamente');
    }
}