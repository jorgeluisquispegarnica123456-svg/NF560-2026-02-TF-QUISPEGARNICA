<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'tours.view',
            'tours.create',
            'tours.update',
            'tours.delete',
            'reservas.view',
            'reservas.create',
            'reservas.update',
            'reservas.delete',
            'resenas.view',
            'resenas.create',
            'resenas.update',
            'resenas.delete',
            'catalogos.manage',
        ];

        $guards = ['web', 'sanctum'];

        foreach ($guards as $guard) {
            foreach ($permissions as $permission) {
                Permission::findOrCreate($permission, $guard);
            }

            $admin = Role::findOrCreate('Admin', $guard);
            $guia = Role::findOrCreate('Guía', $guard);
            $turista = Role::findOrCreate('Turista', $guard);

            $admin->syncPermissions($permissions);

            $guia->syncPermissions([
                'tours.view',
                'tours.create',
                'tours.update',
                'reservas.view',
                'reservas.update',
                'resenas.view',
            ]);

            $turista->syncPermissions([
                'tours.view',
                'reservas.view',
                'reservas.create',
                'reservas.update',
                'reservas.delete',
                'resenas.view',
                'resenas.create',
                'resenas.update',
                'resenas.delete',
            ]);
        }

        $adminUser = User::firstOrCreate(
            ['email' => 'admin@turipotosi.bo'],
            [
                'name' => 'Administrador TuriPotosí',
                'password' => Hash::make('Password123!'),
            ]
        );
        $adminUser->syncRoles(['Admin']);

        $guiaUser = User::firstOrCreate(
            ['email' => 'guia@turipotosi.bo'],
            [
                'name' => 'Guía Cerro Rico',
                'password' => Hash::make('Password123!'),
            ]
        );
        $guiaUser->syncRoles(['Guía']);

        $turistaUser = User::firstOrCreate(
            ['email' => 'turista@turipotosi.bo'],
            [
                'name' => 'Turista Potosí',
                'password' => Hash::make('Password123!'),
            ]
        );
        $turistaUser->syncRoles(['Turista']);
    }
}
