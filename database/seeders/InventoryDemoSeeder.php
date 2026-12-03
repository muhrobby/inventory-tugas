<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InventoryDemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $password = config('inventory.demo_password');
        if (! app()->environment(['local', 'testing']) || ! is_string($password) || strlen($password) < 12) {
            throw new RuntimeException('Demo hanya lokal/testing; isi INVENTORY_DEMO_PASSWORD minimal 12 karakter.');
        }

        $this->call(InventoryAccessSeeder::class);
        DB::transaction(function () use ($password): void {
            foreach (['Admin' => 'Administrator', 'Staff' => 'Staff Gudang', 'Manager' => 'Manajer'] as $role => $name) {
                $email = strtolower($role).'@inventory.test';
                if (! User::where('email', $email)->exists()) {
                    $user = new User;
                    $user->forceFill([
                        'name' => $name,
                        'email' => $email,
                        'password' => $password,
                        'role_id' => DB::table('roles')->where('name', $role)->value('id'),
                    ])->save();
                }
            }

            foreach (['Alat Tulis Kantor', 'Elektronik', 'Kebersihan', 'Peralatan', 'Konsumsi'] as $name) {
                if (! DB::table('categories')->where('name', $name)->exists()) {
                    DB::table('categories')->insert(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
                }
            }

            $supplierNames = ['PT Sumber ATK', 'CV Mitra Elektronik', 'UD Bersih', 'CV Peralatan', 'UD Konsumsi'];
            foreach ($supplierNames as $name) {
                if (! DB::table('suppliers')->where('name', $name)->exists()) {
                    DB::table('suppliers')->insert(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
                }
            }

            $categoryIds = DB::table('categories')->orderBy('id')->limit(5)->pluck('id');
            $supplierIds = DB::table('suppliers')->whereIn('name', $supplierNames)->orderBy('id')->limit(5)->pluck('id');
            $names = ['Kertas A4', 'Pulpen', 'Map Plastik', 'Tinta Printer', 'Baterai AA', 'Mouse', 'Sapu', 'Pel', 'Sabun', 'Obeng', 'Tang', 'Kabel', 'Air Mineral', 'Kopi', 'Teh'];

            foreach ($names as $index => $name) {
                $sku = sprintf('BRG-%03d', $index + 1);
                if (! DB::table('products')->where('sku', $sku)->exists()) {
                    DB::table('products')->insert([
                        'sku' => $sku,
                        'name' => $name,
                        'category_id' => $categoryIds[intdiv($index, 3)],
                        'supplier_id' => $supplierIds[intdiv($index, 3)],
                        'price' => 10000 + $index * 1000,
                        'stock' => $index < 2 ? 0 : ($index < 6 ? $index : 20 + $index),
                        'minimum_stock' => 5,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });
    }
}
