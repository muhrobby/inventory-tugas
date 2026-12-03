<?php

return [
    'demo_password' => env('INVENTORY_DEMO_PASSWORD'),
    'permissions' => [
        'dashboard.view' => 'Lihat Dashboard',
        'products.view' => 'Lihat Barang',
        'products.create' => 'Tambah Barang',
        'products.update' => 'Edit Barang',
        'products.delete' => 'Hapus Barang',
        'categories.view' => 'Lihat Kategori',
        'categories.create' => 'Tambah Kategori',
        'categories.update' => 'Edit Kategori',
        'categories.delete' => 'Hapus Kategori',
        'suppliers.view' => 'Lihat Supplier',
        'suppliers.create' => 'Tambah Supplier',
        'suppliers.update' => 'Edit Supplier',
        'suppliers.delete' => 'Hapus Supplier',
        'users.view' => 'Lihat Pengguna',
        'users.create' => 'Tambah Pengguna',
        'users.update' => 'Edit Pengguna',
        'users.delete' => 'Hapus Pengguna',
        'roles.view' => 'Lihat Role & Permission',
        'roles.update' => 'Atur Role & Permission',
    ],
    'default_access' => [
        'Admin' => ['*'],
        'Staff' => ['dashboard.view', 'products.view', 'products.create', 'products.update', 'categories.view', 'suppliers.view'],
        'Manager' => ['dashboard.view', 'products.view', 'categories.view', 'suppliers.view'],
    ],
];
