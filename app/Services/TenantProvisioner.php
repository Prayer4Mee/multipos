<?php

namespace App\Services;

/**
 * TenantProvisioner
 *
 * Creates the tenant database, runs the schema,
 * and inserts the owner into multiposdb.users.
 *
 * Place at: app/Services/TenantProvisioner.php
 */
class TenantProvisioner
{
    private $masterDb;

    public function __construct()
    {
        $this->masterDb = \Config\Database::connect('default');
    }

    // ============================================================
    // MAIN ENTRY POINT
    // ============================================================

    /**
     * @return array{ success: bool, database_name: string, error: string }
     */
    public function provision(array $tenantData, array $ownerData): array
    {
        $slug   = strtolower(trim($tenantData['tenant_slug']));
        $dbName = 'restaurant_' . str_replace('-', '_', $slug) . '_db';

        // Step 1 — Create the database
        try {
            $exists = $this->masterDb
                ->query("SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?", [$dbName])
                ->getRow();

            if ($exists) {
                return $this->fail("Database [{$dbName}] already exists.");
            }

            $this->masterDb->query("CREATE DATABASE `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        } catch (\Throwable $e) {
            log_message('error', '[TenantProvisioner] createDatabase: ' . $e->getMessage());
            return $this->fail('Could not create database: ' . $e->getMessage());
        }

        // Step 2 — Run schema on new DB
        try {
            $cfg             = config('Database')->default;
            $cfg['database'] = $dbName;
            $tenantDb        = \Config\Database::connect($cfg);

            foreach ($this->schema() as $sql) {
                $sql = trim($sql);
                if ($sql !== '') {
                    $tenantDb->query($sql);
                }
            }

        } catch (\Throwable $e) {
            // Rollback: drop the DB we just created
            $this->masterDb->query("DROP DATABASE IF EXISTS `{$dbName}`");
            log_message('error', '[TenantProvisioner] runSchema: ' . $e->getMessage());
            return $this->fail('Could not create restaurant tables: ' . $e->getMessage());
        }

        // Step 3 — Insert owner into multiposdb.users
        try {
            $now       = date('Y-m-d H:i:s');
            $nameParts = explode(' ', trim($ownerData['owner_name']), 2);

            $this->masterDb->table('users')->insert([
                'username'          => $ownerData['owner_username'],
                'email'             => strtolower(trim($ownerData['owner_email'])),
                'password_hash'     => password_hash($ownerData['owner_password'], PASSWORD_DEFAULT),
                'first_name'        => $nameParts[0],
                'last_name'         => $nameParts[1] ?? '',
                'role'              => 'owner',
                'tenant_id'         => $tenantData['tenant_slug'],// slug string — matches Auth logic
                'restaurant_name'   => $tenantData['restaurant_name'],
                'employment_status' => 'active',
                'is_active'         => 1,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);

        } catch (\Throwable $e) {
            // Rollback: drop the DB
            $this->masterDb->query("DROP DATABASE IF EXISTS `{$dbName}`");
            log_message('error', '[TenantProvisioner] createOwner: ' . $e->getMessage());
            return $this->fail('Could not create owner account: ' . $e->getMessage());
        }

        log_message('info', "[TenantProvisioner] Provisioned tenant [{$slug}] → [{$dbName}]");

        return [
            'success'       => true,
            'database_name' => $dbName,
            'tenant_id'     => $tenantData['tenant_slug'],
            'error'         => '',
        ];
    }
    public function deprovision(int $tenantId): array
{
    try {
        // Fetch tenant to get the slug
        $tenant = $this->masterDb
            ->table('tenants')
            ->where('id', $tenantId)
            ->get()
            ->getRowArray();

        if (!$tenant) {
            return ['success' => false, 'error' => "Tenant [{$tenantId}] not found."];
        }

        $slug = $tenant['tenant_slug'];

        // Step 1 — Delete owner from multiposdb.users
        $this->masterDb->table('users')
            ->where('tenant_id', $slug)
            ->delete();

        // Step 2 — Delete from multiposdb.tenants
        $this->masterDb->table('tenants')
            ->where('id', $tenantId)
            ->delete();

        log_message('info', "[TenantProvisioner] Deleted tenant [{$slug}] and its owner account.");

        return ['success' => true, 'error' => ''];

    } catch (\Throwable $e) {
        log_message('error', '[TenantProvisioner] deprovision: ' . $e->getMessage());
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

    // ============================================================
    // HELPERS
    // ============================================================

    private function fail(string $msg): array
    {
        return ['success' => false, 'database_name' => '', 'error' => $msg];
    }

    // ============================================================
    // TENANT SCHEMA
    // Each string is ONE complete SQL statement (no semicolons at end)
    // ============================================================

    private function schema(): array
    {
        return [

            "CREATE TABLE IF NOT EXISTS `menu_categories` (
                `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name`        VARCHAR(100) NOT NULL,
                `description` TEXT NULL,
                `color_code`  VARCHAR(10) NULL DEFAULT '#6c757d',
                `is_active`   TINYINT(1) NOT NULL DEFAULT 1,
                `display_order` INT NOT NULL DEFAULT 0,
                `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `menu_items` (
                `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `category_id`  INT UNSIGNED NOT NULL,
                `sku`          VARCHAR(50) NULL,
                `name`         VARCHAR(200) NOT NULL,
                `description`  TEXT NULL,
                `price`        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `cost_price`   DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `vat_type`     ENUM('vatable','non_vatable','zero_rated') NOT NULL DEFAULT 'vatable',
                `image_url`    VARCHAR(500) NULL,
                `is_available` TINYINT(1) NOT NULL DEFAULT 1,
                `is_featured`  TINYINT(1) NOT NULL DEFAULT 0,
                `track_inventory` TINYINT(1) NOT NULL DEFAULT 0,
                `current_stock` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `reorder_level` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `display_order` INT NOT NULL DEFAULT 0,
                `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                CONSTRAINT `fk_mi_cat` FOREIGN KEY (`category_id`) REFERENCES `menu_categories`(`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `restaurant_tables` (
                `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `table_number` VARCHAR(20) NOT NULL,
                `capacity`     TINYINT UNSIGNED NOT NULL DEFAULT 4,
                `status`       ENUM('available','occupied','reserved','cleaning') NOT NULL DEFAULT 'available',
                `location`     VARCHAR(100) NULL,
                `is_active`    TINYINT(1) NOT NULL DEFAULT 1,
                `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `orders` (
                `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `order_number`    VARCHAR(30) NOT NULL,
                `table_id`        INT UNSIGNED NULL,
                `order_type`      ENUM('dine_in','takeout','delivery','drive_through') NOT NULL DEFAULT 'dine_in',
                `order_source`    ENUM('pos','qr_self_order','kiosk','phone','online') NOT NULL DEFAULT 'pos',
                `customer_name`   VARCHAR(100) NULL,
                `customer_phone`  VARCHAR(30) NULL,
                `waiter_id`       INT UNSIGNED NULL,
                `cashier_id`      INT UNSIGNED NULL,
                `subtotal`        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `service_charge`  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `discount_type`   VARCHAR(50) NULL,
                `vat_amount`      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `total_amount`    DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `status`          ENUM('created','pending','confirmed','preparing','ready','served','paid','completed','cancelled') NOT NULL DEFAULT 'pending',
                `payment_status`  ENUM('unpaid','partial','paid','refunded') NOT NULL DEFAULT 'unpaid',
                `payment_method`  ENUM('cash','card','gcash','maya','mixed') NULL,
                `special_instructions` TEXT NULL,
                `amount_received` DECIMAL(10,2) NULL,
                `change_amount`   DECIMAL(10,2) NULL,
                `ordered_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `completed_at`    DATETIME NULL,
                `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_order_number` (`order_number`),
                CONSTRAINT `fk_ord_table` FOREIGN KEY (`table_id`) REFERENCES `restaurant_tables`(`id`) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `order_items` (
                `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `order_id`            INT UNSIGNED NOT NULL,
                `menu_item_id`        INT UNSIGNED NOT NULL,
                `item_name`           VARCHAR(200) NOT NULL,
                `unit_price`          DECIMAL(10,2) NOT NULL,
                `quantity`            INT NOT NULL DEFAULT 1,
                `total_price`         DECIMAL(10,2) NOT NULL,
                `modifiers`           JSON NULL,
                `special_instructions`VARCHAR(500) NULL,
                `kitchen_status`      ENUM('pending','preparing','ready','served','cancelled') NOT NULL DEFAULT 'pending',
                `started_at`          DATETIME NULL,
                `completed_at`        DATETIME NULL,
                `created_at`          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                CONSTRAINT `fk_oi_order`    FOREIGN KEY (`order_id`)     REFERENCES `orders`(`id`) ON DELETE CASCADE,
                CONSTRAINT `fk_oi_menuitem` FOREIGN KEY (`menu_item_id`) REFERENCES `menu_items`(`id`) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `order_tables` (
                `id`       INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `order_id` INT UNSIGNED NOT NULL,
                `table_id` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`id`),
                CONSTRAINT `fk_ot_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
                CONSTRAINT `fk_ot_table` FOREIGN KEY (`table_id`) REFERENCES `restaurant_tables`(`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `payments` (
                `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `order_id`            INT UNSIGNED NOT NULL,
                `payment_method`      ENUM('cash','card','gcash','maya','bank_transfer') NOT NULL DEFAULT 'cash',
                `amount_paid`         DECIMAL(10,2) NOT NULL,
                `cash_received`       DECIMAL(10,2) NULL,
                `change_given`        DECIMAL(10,2) NULL,
                `reference_number`    VARCHAR(100) NULL,
                `or_number`           VARCHAR(50) NULL,
                `processed_by_user_id`INT UNSIGNED NULL,
                `payment_status`      ENUM('pending','completed','failed','refunded') NOT NULL DEFAULT 'completed',
                `processed_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                CONSTRAINT `fk_pay_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `kitchen_orders` (
                `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `order_id`      INT UNSIGNED NOT NULL,
                `order_item_id` INT UNSIGNED NULL,
                `status`        ENUM('queued','preparing','done','cancelled') NOT NULL DEFAULT 'queued',
                `priority`      TINYINT UNSIGNED NOT NULL DEFAULT 0,
                `notes`         TEXT NULL,
                `started_at`    DATETIME NULL,
                `done_at`       DATETIME NULL,
                `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                CONSTRAINT `fk_ko_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `inventory_items` (
                `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name`          VARCHAR(200) NOT NULL,
                `unit`          VARCHAR(30) NOT NULL DEFAULT 'pcs',
                `quantity`      DECIMAL(10,3) NOT NULL DEFAULT 0.000,
                `reorder_level` DECIMAL(10,3) NOT NULL DEFAULT 0.000,
                `unit_cost`     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `supplier`      VARCHAR(200) NULL,
                `is_active`     TINYINT(1) NOT NULL DEFAULT 1,
                `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `staff` (
                `id`                INT(11) NOT NULL AUTO_INCREMENT,
                `tenant_id`         VARCHAR(50) NOT NULL DEFAULT '',
                `employee_id`       VARCHAR(20) NOT NULL,
                `first_name`        VARCHAR(50) NOT NULL,
                `last_name`         VARCHAR(50) NOT NULL,
                `username`          VARCHAR(50) NOT NULL,
                `email`             VARCHAR(100) NOT NULL,
                `password_hash`     VARCHAR(255) NOT NULL,
                `role`              ENUM('manager','cashier','kitchen_staff','waiter','staff') NOT NULL,
                `phone`             VARCHAR(20) NULL,
                `address`           TEXT NULL,
                `hire_date`         DATE NULL,
                `salary`            DECIMAL(10,2) NULL,
                `employment_status` ENUM('active','inactive','on_leave','terminated') NOT NULL DEFAULT 'active',
                `is_active`         TINYINT(1) NOT NULL DEFAULT 1,
                `last_login_at`     TIMESTAMP NULL,
                `created_at`        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at`        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_username` (`username`),
                UNIQUE KEY `uq_employee_id` (`employee_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `daily_sales` (
                `id`                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `business_date`         DATE NOT NULL,
                `total_orders`          INT NOT NULL DEFAULT 0,
                `gross_sales`           DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `total_discounts`       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `net_sales`             DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `vat_amount`            DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `cash_sales`            DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `card_sales`            DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `gcash_sales`           DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `maya_sales`            DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `z_reading_number`      VARCHAR(20) NULL,
                `z_reading_generated_at`DATETIME NULL,
                `z_reading_data`        JSON NULL,
                `is_finalized`          TINYINT(1) NOT NULL DEFAULT 0,
                `finalized_by_user_id`  INT UNSIGNED NULL,
                `finalized_at`          DATETIME NULL,
                `created_at`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_business_date` (`business_date`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `settings` (
                `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `key`        VARCHAR(100) NOT NULL,
                `value`      TEXT NULL,
                `group`      VARCHAR(50) NOT NULL DEFAULT 'general',
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_key` (`key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "INSERT IGNORE INTO `settings` (`key`, `value`, `group`) VALUES
                ('restaurant_name',    '',                              'general'),
                ('currency_symbol',    '₱',                            'general'),
                ('tax_rate',           '12',                           'general'),
                ('service_charge_pct', '0',                            'general'),
                ('receipt_footer',     'Thank you for dining with us!','receipt'),
                ('order_prefix',       'ORD-',                         'orders')",

        ];
    }
}