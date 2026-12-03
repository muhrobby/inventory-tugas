-- SQL penilaian: import hanya pada database kosong yang terpisah.
-- Deployment aplikasi menggunakan php artisan migrate, bukan SQL ini.
-- Tidak mencakup tabel teknis Laravel atau akun pengguna.

CREATE TABLE roles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL,
  created_at TIMESTAMP NULL DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  UNIQUE KEY roles_name_unique (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE permissions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `key` VARCHAR(100) NOT NULL,
  label VARCHAR(100) NOT NULL,
  created_at TIMESTAMP NULL DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  UNIQUE KEY permissions_key_unique (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE role_permissions (
  role_id BIGINT UNSIGNED NOT NULL,
  permission_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  KEY role_permissions_permission_id_foreign (permission_id),
  CONSTRAINT role_permissions_role_id_foreign FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  CONSTRAINT role_permissions_permission_id_foreign FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  email_verified_at TIMESTAMP NULL DEFAULT NULL,
  password VARCHAR(255) NOT NULL,
  remember_token VARCHAR(100) NULL,
  created_at TIMESTAMP NULL DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  role_id BIGINT UNSIGNED NOT NULL,
  UNIQUE KEY users_email_unique (email),
  KEY users_role_id_foreign (role_id),
  CONSTRAINT users_role_id_foreign FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  description TEXT NULL,
  created_at TIMESTAMP NULL DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  UNIQUE KEY categories_name_unique (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE suppliers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  phone VARCHAR(30) NULL,
  address TEXT NULL,
  created_at TIMESTAMP NULL DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE products (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sku VARCHAR(50) NOT NULL,
  name VARCHAR(150) NOT NULL,
  category_id BIGINT UNSIGNED NOT NULL,
  supplier_id BIGINT UNSIGNED NULL,
  price DECIMAL(14,2) NOT NULL DEFAULT 0,
  stock INT UNSIGNED NOT NULL DEFAULT 0,
  minimum_stock INT UNSIGNED NOT NULL DEFAULT 0,
  description TEXT NULL,
  created_at TIMESTAMP NULL DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  UNIQUE KEY products_sku_unique (sku),
  KEY products_category_id_foreign (category_id),
  KEY products_supplier_id_foreign (supplier_id),
  CONSTRAINT products_category_id_foreign FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
  CONSTRAINT products_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE RESTRICT,
  INDEX idx_products_name (name),
  INDEX idx_products_stock (stock)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data awal role dan permission.
INSERT INTO roles (name, created_at, updated_at) VALUES
  ('Admin', NOW(), NOW()), ('Staff', NOW(), NOW()), ('Manager', NOW(), NOW());

INSERT INTO permissions (`key`,label,created_at,updated_at) VALUES
 ('dashboard.view','Lihat Dashboard',NOW(),NOW()),
 ('products.view','Lihat Barang',NOW(),NOW()),
 ('products.create','Tambah Barang',NOW(),NOW()),
 ('products.update','Edit Barang',NOW(),NOW()),
 ('products.delete','Hapus Barang',NOW(),NOW()),
 ('categories.view','Lihat Kategori',NOW(),NOW()),
 ('categories.create','Tambah Kategori',NOW(),NOW()),
 ('categories.update','Edit Kategori',NOW(),NOW()),
 ('categories.delete','Hapus Kategori',NOW(),NOW()),
 ('suppliers.view','Lihat Supplier',NOW(),NOW()),
 ('suppliers.create','Tambah Supplier',NOW(),NOW()),
 ('suppliers.update','Edit Supplier',NOW(),NOW()),
 ('suppliers.delete','Hapus Supplier',NOW(),NOW()),
 ('users.view','Lihat Pengguna',NOW(),NOW()),
 ('users.create','Tambah Pengguna',NOW(),NOW()),
 ('users.update','Edit Pengguna',NOW(),NOW()),
 ('users.delete','Hapus Pengguna',NOW(),NOW()),
 ('roles.view','Lihat Role & Permission',NOW(),NOW()),
 ('roles.update','Atur Role & Permission',NOW(),NOW());

-- Admin: semua permission
INSERT INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p WHERE r.name='Admin';
-- Staff: dashboard; lihat/buat/edit barang; lihat kategori/supplier
INSERT INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p
WHERE r.name='Staff' AND p.`key` IN
 ('dashboard.view','products.view','products.create','products.update','categories.view','suppliers.view');
-- Manager: hanya lihat
INSERT INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p
WHERE r.name='Manager' AND p.`key` IN
 ('dashboard.view','products.view','categories.view','suppliers.view');

-- Akun demo dibuat lewat Laravel Seeder (hash password via Laravel Hash::make).
