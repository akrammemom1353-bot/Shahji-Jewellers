<?php
declare(strict_types=1);

/**
 * Idempotent database migration script.
 * Upgrades an existing Shahji Jewellers database in-place WITHOUT deleting existing records.
 *
 * Usage: php database/migrate.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    die('Run this migration from CLI: php database/migrate.php');
}

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

$conn = get_db();

function table_exists(mysqli $conn, string $table): bool
{
    $esc = $conn->real_escape_string($table);
    $res = $conn->query("SHOW TABLES LIKE '{$esc}'");
    return $res && $res->num_rows > 0;
}

function column_exists(mysqli $conn, string $table, string $column): bool
{
    $t = $conn->real_escape_string($table);
    $c = $conn->real_escape_string($column);
    $res = $conn->query("SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
    return $res && $res->num_rows > 0;
}

function index_exists(mysqli $conn, string $table, string $indexName): bool
{
    $t = $conn->real_escape_string($table);
    $i = $conn->real_escape_string($indexName);
    $res = $conn->query("SHOW INDEX FROM `{$t}` WHERE Key_name = '{$i}'");
    return $res && $res->num_rows > 0;
}

function fk_exists(mysqli $conn, string $table, string $constraintName): bool
{
    $dbName = $conn->real_escape_string(app_config('db_name', 'shahji'));
    $t = $conn->real_escape_string($table);
    $c = $conn->real_escape_string($constraintName);
    $sql = "SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
            WHERE TABLE_SCHEMA = '{$dbName}' AND TABLE_NAME = '{$t}'
              AND CONSTRAINT_NAME = '{$c}' AND CONSTRAINT_TYPE = 'FOREIGN KEY'";
    $res = $conn->query($sql);
    return $res && $res->num_rows > 0;
}

function run_sql(mysqli $conn, string $sql, string $label): void
{
    if (!$conn->query($sql)) {
        echo "[WARN] {$label}: {$conn->error}\n";
    } else {
        echo "[OK]   {$label}\n";
    }
}

echo "=== Shahji Jewellers Migration ===\n";

$conn->query("SET FOREIGN_KEY_CHECKS = 0");

// 1. Ensure all new tables exist
$newTables = [
    'users' => "CREATE TABLE IF NOT EXISTS `users` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `username` VARCHAR(60) NOT NULL,
        `full_name` VARCHAR(120) NOT NULL DEFAULT '',
        `email` VARCHAR(190) NOT NULL,
        `phone` VARCHAR(30) DEFAULT NULL,
        `password_hash` VARCHAR(255) NOT NULL,
        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uniq_users_username` (`username`),
        UNIQUE KEY `uniq_users_email` (`email`),
        KEY `idx_users_active` (`is_active`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'categories' => "CREATE TABLE IF NOT EXISTS `categories` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `name` VARCHAR(100) NOT NULL,
        `slug` VARCHAR(120) NOT NULL,
        `description` VARCHAR(500) DEFAULT NULL,
        `image` VARCHAR(255) DEFAULT NULL,
        `sort_order` INT NOT NULL DEFAULT 0,
        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uniq_categories_slug` (`slug`),
        KEY `idx_categories_active_sort` (`is_active`, `sort_order`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'product_images' => "CREATE TABLE IF NOT EXISTS `product_images` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `product_id` INT NOT NULL,
        `image_path` VARCHAR(255) NOT NULL,
        `alt_text` VARCHAR(255) DEFAULT NULL,
        `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
        `sort_order` INT NOT NULL DEFAULT 0,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_product_images_product` (`product_id`, `is_primary`, `sort_order`),
        CONSTRAINT `fk_product_images_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'inventory' => "CREATE TABLE IF NOT EXISTS `inventory` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `product_id` INT NOT NULL,
        `stock_quantity` INT NOT NULL DEFAULT 0,
        `reserved_quantity` INT NOT NULL DEFAULT 0,
        `low_stock_threshold` INT NOT NULL DEFAULT 3,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uniq_inventory_product` (`product_id`),
        CONSTRAINT `fk_inventory_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'inventory_logs' => "CREATE TABLE IF NOT EXISTS `inventory_logs` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `product_id` INT NOT NULL,
        `change_qty` INT NOT NULL,
        `reason` VARCHAR(120) NOT NULL,
        `reference_type` VARCHAR(40) DEFAULT NULL,
        `reference_id` INT DEFAULT NULL,
        `created_by_admin_id` INT DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_inv_logs_product` (`product_id`, `created_at`),
        CONSTRAINT `fk_inv_logs_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT `fk_inv_logs_admin` FOREIGN KEY (`created_by_admin_id`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'addresses' => "CREATE TABLE IF NOT EXISTS `addresses` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `user_id` INT UNSIGNED NOT NULL,
        `label` VARCHAR(50) NOT NULL DEFAULT 'Home',
        `recipient_name` VARCHAR(120) NOT NULL,
        `phone` VARCHAR(30) NOT NULL,
        `address_line1` VARCHAR(255) NOT NULL,
        `address_line2` VARCHAR(255) DEFAULT NULL,
        `city` VARCHAR(100) NOT NULL,
        `state` VARCHAR(100) NOT NULL,
        `postal_code` VARCHAR(20) NOT NULL,
        `country` VARCHAR(80) NOT NULL DEFAULT 'India',
        `is_default` TINYINT(1) NOT NULL DEFAULT 0,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_addresses_user` (`user_id`, `is_default`),
        CONSTRAINT `fk_addresses_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'carts' => "CREATE TABLE IF NOT EXISTS `carts` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `user_id` INT UNSIGNED DEFAULT NULL,
        `session_id` VARCHAR(128) DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uniq_carts_user` (`user_id`),
        KEY `idx_carts_session` (`session_id`),
        CONSTRAINT `fk_carts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'cart_items' => "CREATE TABLE IF NOT EXISTS `cart_items` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `cart_id` INT UNSIGNED NOT NULL,
        `product_id` INT NOT NULL,
        `variant_label` VARCHAR(100) NOT NULL DEFAULT '',
        `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uniq_cart_product_variant` (`cart_id`, `product_id`, `variant_label`),
        KEY `idx_cart_items_product` (`product_id`),
        CONSTRAINT `fk_cart_items_cart` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT `fk_cart_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'wishlists' => "CREATE TABLE IF NOT EXISTS `wishlists` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `user_id` INT UNSIGNED NOT NULL,
        `product_id` INT NOT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uniq_wishlist_user_product` (`user_id`, `product_id`),
        KEY `idx_wishlists_product` (`product_id`),
        CONSTRAINT `fk_wishlists_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT `fk_wishlists_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'coupons' => "CREATE TABLE IF NOT EXISTS `coupons` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `code` VARCHAR(40) NOT NULL,
        `description` VARCHAR(255) DEFAULT NULL,
        `discount_type` ENUM('percent', 'fixed') NOT NULL DEFAULT 'percent',
        `discount_value` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        `min_order_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        `max_discount_amount` DECIMAL(12,2) DEFAULT NULL,
        `usage_limit` INT UNSIGNED DEFAULT NULL,
        `used_count` INT UNSIGNED NOT NULL DEFAULT 0,
        `starts_at` DATETIME DEFAULT NULL,
        `expires_at` DATETIME DEFAULT NULL,
        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uniq_coupons_code` (`code`),
        KEY `idx_coupons_active_dates` (`is_active`, `starts_at`, `expires_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'order_status_history' => "CREATE TABLE IF NOT EXISTS `order_status_history` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `order_id` INT NOT NULL,
        `old_status` VARCHAR(40) DEFAULT NULL,
        `new_status` VARCHAR(40) NOT NULL,
        `note` VARCHAR(255) DEFAULT NULL,
        `changed_by_admin_id` INT DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_osh_order` (`order_id`, `created_at`),
        CONSTRAINT `fk_osh_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT `fk_osh_admin` FOREIGN KEY (`changed_by_admin_id`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'payments' => "CREATE TABLE IF NOT EXISTS `payments` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `order_id` INT NOT NULL,
        `provider` VARCHAR(40) NOT NULL DEFAULT 'mock',
        `provider_order_id` VARCHAR(120) DEFAULT NULL,
        `provider_payment_id` VARCHAR(120) DEFAULT NULL,
        `method` VARCHAR(50) DEFAULT NULL,
        `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        `currency` VARCHAR(10) NOT NULL DEFAULT 'INR',
        `status` ENUM('pending', 'authorized', 'paid', 'failed', 'refunded', 'cod_pending') NOT NULL DEFAULT 'pending',
        `is_test` TINYINT(1) NOT NULL DEFAULT 1,
        `meta_json` TEXT DEFAULT NULL,
        `paid_at` DATETIME DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_payments_order` (`order_id`),
        KEY `idx_payments_provider_ref` (`provider`, `provider_payment_id`),
        CONSTRAINT `fk_payments_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'contact_enquiries' => "CREATE TABLE IF NOT EXISTS `contact_enquiries` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `user_id` INT UNSIGNED DEFAULT NULL,
        `name` VARCHAR(120) NOT NULL,
        `email` VARCHAR(190) NOT NULL,
        `phone` VARCHAR(40) DEFAULT NULL,
        `subject` VARCHAR(190) DEFAULT NULL,
        `message` TEXT NOT NULL,
        `status` ENUM('new', 'read', 'replied', 'closed') NOT NULL DEFAULT 'new',
        `admin_notes` TEXT DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_enquiries_status` (`status`, `created_at`),
        CONSTRAINT `fk_enquiries_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
];

foreach ($newTables as $tname => $ddl) {
    run_sql($conn, $ddl, "Table {$tname}");
}

// 2. Upgrade `admins` table columns
$adminCols = [
    'full_name'     => "ADD COLUMN `full_name` VARCHAR(120) NOT NULL DEFAULT 'Administrator' AFTER `username`",
    'email'         => "ADD COLUMN `email` VARCHAR(190) DEFAULT NULL AFTER `full_name`",
    'role'          => "ADD COLUMN `role` ENUM('super_admin','manager','staff') NOT NULL DEFAULT 'super_admin' AFTER `email`",
    'is_active'     => "ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `password_hash`",
    'last_login_at' => "ADD COLUMN `last_login_at` DATETIME DEFAULT NULL AFTER `is_active`",
];
foreach ($adminCols as $col => $ddl) {
    if (!column_exists($conn, 'admins', $col)) {
        run_sql($conn, "ALTER TABLE `admins` {$ddl}", "admins.{$col}");
    }
}

// 3. Upgrade `products` table columns
$productCols = [
    'category_id'       => "ADD COLUMN `category_id` INT UNSIGNED DEFAULT NULL AFTER `id`",
    'sku'               => "ADD COLUMN `sku` VARCHAR(60) DEFAULT NULL AFTER `category_id`",
    'slug'              => "ADD COLUMN `slug` VARCHAR(255) DEFAULT NULL AFTER `name`",
    'short_description' => "ADD COLUMN `short_description` VARCHAR(500) DEFAULT NULL AFTER `category`",
    'description'       => "ADD COLUMN `description` TEXT DEFAULT NULL AFTER `short_description`",
    'material'          => "ADD COLUMN `material` VARCHAR(100) DEFAULT NULL AFTER `description`",
    'purity'            => "ADD COLUMN `purity` VARCHAR(60) DEFAULT NULL AFTER `material`",
    'weight_grams'      => "ADD COLUMN `weight_grams` DECIMAL(10,2) DEFAULT NULL AFTER `purity`",
    'dimensions'        => "ADD COLUMN `dimensions` VARCHAR(120) DEFAULT NULL AFTER `weight_grams`",
    'variants_json'     => "ADD COLUMN `variants_json` TEXT DEFAULT NULL AFTER `dimensions`",
    'compare_price'     => "ADD COLUMN `compare_price` DECIMAL(12,2) DEFAULT NULL AFTER `price`",
    'is_featured'       => "ADD COLUMN `is_featured` TINYINT(1) NOT NULL DEFAULT 0 AFTER `image`",
    'is_active'         => "ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `is_featured`",
    'created_at'        => "ADD COLUMN `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `is_active`",
    'updated_at'        => "ADD COLUMN `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`",
];
foreach ($productCols as $col => $ddl) {
    if (!column_exists($conn, 'products', $col)) {
        run_sql($conn, "ALTER TABLE `products` {$ddl}", "products.{$col}");
    }
}
run_sql($conn, "ALTER TABLE `products` MODIFY COLUMN `price` DECIMAL(12,2) NOT NULL DEFAULT 0.00", "products.price DECIMAL(12,2)");
if (!index_exists($conn, 'products', 'uniq_products_sku')) {
    run_sql($conn, "ALTER TABLE `products` ADD UNIQUE KEY `uniq_products_sku` (`sku`)", "products uniq_products_sku");
}
if (!index_exists($conn, 'products', 'uniq_products_slug')) {
    run_sql($conn, "ALTER TABLE `products` ADD UNIQUE KEY `uniq_products_slug` (`slug`)", "products uniq_products_slug");
}
if (!index_exists($conn, 'products', 'idx_products_category')) {
    run_sql($conn, "ALTER TABLE `products` ADD KEY `idx_products_category` (`category_id`)", "products idx_products_category");
}
if (!fk_exists($conn, 'products', 'fk_products_category')) {
    run_sql($conn, "ALTER TABLE `products` ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE", "products fk_products_category");
}

// 4. Upgrade `orders` table columns
$orderCols = [
    'user_id'              => "ADD COLUMN `user_id` INT UNSIGNED DEFAULT NULL AFTER `order_code`",
    'idempotency_key'      => "ADD COLUMN `idempotency_key` VARCHAR(64) DEFAULT NULL AFTER `user_id`",
    'shipping_city'        => "ADD COLUMN `shipping_city` VARCHAR(100) DEFAULT NULL AFTER `customer_address`",
    'shipping_state'       => "ADD COLUMN `shipping_state` VARCHAR(100) DEFAULT NULL AFTER `shipping_city`",
    'shipping_postal_code' => "ADD COLUMN `shipping_postal_code` VARCHAR(20) DEFAULT NULL AFTER `shipping_state`",
    'payment_status'       => "ADD COLUMN `payment_status` ENUM('pending','paid','failed','refunded','cod_pending') NOT NULL DEFAULT 'pending' AFTER `payment_method`",
    'order_status'         => "ADD COLUMN `order_status` ENUM('pending','confirmed','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending' AFTER `payment_status`",
    'subtotal_amount'      => "ADD COLUMN `subtotal_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `product_name`",
    'discount_amount'      => "ADD COLUMN `discount_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `subtotal_amount`",
    'coupon_code'          => "ADD COLUMN `coupon_code` VARCHAR(40) DEFAULT NULL AFTER `discount_amount`",
    'shipping_amount'      => "ADD COLUMN `shipping_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `coupon_code`",
    'tax_amount'           => "ADD COLUMN `tax_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `shipping_amount`",
    'total_amount'         => "ADD COLUMN `total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `tax_amount`",
    'notes'                => "ADD COLUMN `notes` TEXT DEFAULT NULL AFTER `status`",
    'updated_at'           => "ADD COLUMN `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `order_date`",
];
foreach ($orderCols as $col => $ddl) {
    if (!column_exists($conn, 'orders', $col)) {
        run_sql($conn, "ALTER TABLE `orders` {$ddl}", "orders.{$col}");
    }
}
run_sql($conn, "ALTER TABLE `orders` MODIFY COLUMN `price` DECIMAL(12,2) DEFAULT NULL", "orders.price DECIMAL(12,2)");
if (!index_exists($conn, 'orders', 'uniq_orders_idempotency')) {
    run_sql($conn, "ALTER TABLE `orders` ADD UNIQUE KEY `uniq_orders_idempotency` (`idempotency_key`)", "orders uniq_orders_idempotency");
}
if (!index_exists($conn, 'orders', 'idx_orders_status')) {
    run_sql($conn, "ALTER TABLE `orders` ADD KEY `idx_orders_status` (`order_status`)", "orders idx_orders_status");
}
if (!index_exists($conn, 'orders', 'idx_orders_user')) {
    run_sql($conn, "ALTER TABLE `orders` ADD KEY `idx_orders_user` (`user_id`)", "orders idx_orders_user");
}
if (!fk_exists($conn, 'orders', 'fk_orders_user')) {
    run_sql($conn, "ALTER TABLE `orders` ADD CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE", "orders fk_orders_user");
}

// 5. Upgrade `order_items` table columns
$oiCols = [
    'product_sku'    => "ADD COLUMN `product_sku` VARCHAR(60) DEFAULT NULL AFTER `product_id`",
    'variant_label'  => "ADD COLUMN `variant_label` VARCHAR(100) NOT NULL DEFAULT '' AFTER `product_name`",
    'image_snapshot' => "ADD COLUMN `image_snapshot` VARCHAR(255) DEFAULT NULL AFTER `variant_label`",
    'line_total'     => "ADD COLUMN `line_total` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `quantity`",
];
foreach ($oiCols as $col => $ddl) {
    if (!column_exists($conn, 'order_items', $col)) {
        run_sql($conn, "ALTER TABLE `order_items` {$ddl}", "order_items.{$col}");
    }
}

// 6. Upgrade `appointments` table
if (!column_exists($conn, 'appointments', 'status')) {
    run_sql($conn, "ALTER TABLE `appointments` ADD COLUMN `status` ENUM('pending','confirmed','completed','cancelled') NOT NULL DEFAULT 'pending' AFTER `service`", "appointments.status");
}

// 7. Backfill existing orders & order_items values safely
run_sql($conn, "UPDATE `orders` SET `order_code` = CONCAT('ORD', DATE_FORMAT(`order_date`, '%Y%m%d'), '-', LPAD(`id`, 4, '0')) WHERE `order_code` IS NULL OR `order_code` = ''", "Backfill orders.order_code");
run_sql($conn, "UPDATE `orders` SET `subtotal_amount` = COALESCE(`price`, 0) WHERE `subtotal_amount` = 0 AND COALESCE(`price`, 0) > 0", "Backfill orders.subtotal_amount");
run_sql($conn, "UPDATE `orders` SET `total_amount` = COALESCE(`price`, 0) WHERE `total_amount` = 0 AND COALESCE(`price`, 0) > 0", "Backfill orders.total_amount");
run_sql($conn, "UPDATE `orders` SET `order_status` = 'delivered', `payment_status` = 'paid' WHERE LOWER(`status`) = 'completed' AND `order_status` = 'pending'", "Backfill completed orders");
run_sql($conn, "UPDATE `order_items` SET `line_total` = COALESCE(`product_price`, 0) * COALESCE(`quantity`, 0) WHERE `line_total` = 0", "Backfill order_items.line_total");

// 8. Ensure every existing product has an inventory row & primary product_images row & slug/sku
$prodRes = $conn->query("SELECT id, name, category, image, sku, slug FROM products");
if ($prodRes) {
    while ($p = $prodRes->fetch_assoc()) {
        $pid = (int)$p['id'];
        if (empty($p['sku'])) {
            $sku = 'SHJ-' . str_pad((string)$pid, 4, '0', STR_PAD_LEFT);
            $stmt = $conn->prepare("UPDATE products SET sku = ? WHERE id = ?");
            $stmt->bind_param('si', $sku, $pid);
            $stmt->execute();
            $stmt->close();
        }
        if (empty($p['slug'])) {
            $slug = slugify((string)$p['name']) . '-' . $pid;
            $stmt = $conn->prepare("UPDATE products SET slug = ? WHERE id = ?");
            $stmt->bind_param('si', $slug, $pid);
            $stmt->execute();
            $stmt->close();
        }
        // inventory row
        $conn->query("INSERT IGNORE INTO inventory (product_id, stock_quantity, low_stock_threshold) VALUES ({$pid}, 10, 3)");
        // primary product_images row
        if (!empty($p['image'])) {
            $chk = $conn->query("SELECT id FROM product_images WHERE product_id = {$pid} LIMIT 1");
            if ($chk && $chk->num_rows === 0) {
                $stmt = $conn->prepare("INSERT INTO product_images (product_id, image_path, alt_text, is_primary, sort_order) VALUES (?, ?, ?, 1, 0)");
                $alt = (string)$p['name'];
                $img = (string)$p['image'];
                $stmt->bind_param('iss', $pid, $img, $alt);
                $stmt->execute();
                $stmt->close();
            }
        }
    }
    echo "[OK]   Backfilled existing product SKU/slug/inventory/images\n";
}

// 9. Copy legacy `feedback` rows into `contact_enquiries` if contact_enquiries is empty
if (table_exists($conn, 'feedback')) {
    $ceCountRes = $conn->query("SELECT COUNT(*) AS cnt FROM contact_enquiries");
    $ceCount = $ceCountRes ? (int)$ceCountRes->fetch_assoc()['cnt'] : 0;
    if ($ceCount === 0) {
        run_sql(
            $conn,
            "INSERT INTO contact_enquiries (name, email, phone, subject, message, status, created_at)
             SELECT COALESCE(name,'Customer'), COALESCE(email,''), phone, subject, COALESCE(message,''), 'new', COALESCE(created_at, NOW())
             FROM feedback",
            "Migrated legacy feedback -> contact_enquiries"
        );
    }
}

$conn->query("SET FOREIGN_KEY_CHECKS = 1");
echo "=== Migration Complete ===\n";
