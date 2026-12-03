<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InventoryAccessSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $initialize = ! DB::table('permissions')->exists();

            foreach (config('inventory.permissions') as $key => $label) {
                if (! DB::table('permissions')->where('key', $key)->exists()) {
                    DB::table('permissions')->insert(compact('key', 'label') + [
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }

            if (! $initialize) {
                return;
            }

            foreach (config('inventory.default_access') as $name => $keys) {
                $roleId = DB::table('roles')->where('name', $name)->value('id');
                $permissionIds = DB::table('permissions')
                    ->when($keys !== ['*'], fn ($query) => $query->whereIn('key', $keys))
                    ->pluck('id');

                foreach ($permissionIds as $permissionId) {
                    DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $permissionId]);
                }
            }
        });
    }
}
