<?php

namespace Database\Seeders;

use App\Enums\Role as RoleEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Module level permissions. Later steps attach routes/policies to these.
     *
     * @var array<int, string>
     */
    public const PERMISSIONS = [
        'manage users',
        'manage settings',
        'manage menu',
        'manage tables',
        'configure tables',
        'manage orders',
        'cancel orders',
        'view kitchen',
        'manage billing',
        'void invoices',
        'manage payments',
        'manage inventory',
        'configure inventory',
        'manage staff',
        'manage customers',
        'adjust loyalty',
        'manage reservations',
        'view reports',
        'view dashboard',
    ];

    /**
     * Permissions given to each role (owner gets everything).
     *
     * @return array<string, array<int, string>>
     */
    public static function rolePermissions(): array
    {
        return [
            RoleEnum::Owner->value => self::PERMISSIONS,
            RoleEnum::Manager->value => [
                'manage menu', 'manage tables', 'configure tables', 'manage orders', 'cancel orders', 'view kitchen',
                'manage billing', 'void invoices', 'manage payments', 'manage inventory', 'configure inventory', 'manage staff',
                'manage customers', 'adjust loyalty', 'manage reservations', 'view reports', 'view dashboard',
            ],
            RoleEnum::Waiter->value => [
                'manage orders', 'manage tables', 'manage customers', 'manage reservations', 'view dashboard',
            ],
            RoleEnum::Kitchen->value => [
                'view kitchen', 'manage inventory', 'view dashboard',
            ],
            RoleEnum::Cashier->value => [
                'manage orders', 'manage billing', 'manage payments', 'manage customers', 'view dashboard',
            ],
        ];
    }

    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        foreach (self::rolePermissions() as $roleName => $permissions) {
            Role::findOrCreate($roleName, 'web')->syncPermissions($permissions);
        }
    }
}
