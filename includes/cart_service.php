<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';

/**
 * Resolve or create the DB cart row for the currently logged-in user.
 */
function get_or_create_user_cart_id(int $userId): int
{
    $conn = get_db();
    $stmt = $conn->prepare('SELECT id FROM carts WHERE user_id = ? LIMIT 1');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if ($row) {
        return (int)$row['id'];
    }

    $ins = $conn->prepare('INSERT INTO carts (user_id) VALUES (?)');
    $ins->bind_param('i', $userId);
    $ins->execute();
    $cartId = (int)$conn->insert_id;
    $ins->close();
    return $cartId;
}

/**
 * Cart key for session storage: "productId" or "productId|variant"
 */
function cart_item_key(int $productId, string $variant = ''): string
{
    $variant = trim($variant);
    return $variant === '' ? (string)$productId : ($productId . '|' . $variant);
}

/**
 * Parse a session cart key back into [productId, variant]
 */
function parse_cart_item_key(string $key): array
{
    $parts = explode('|', $key, 2);
    return [(int)$parts[0], isset($parts[1]) ? (string)$parts[1] : ''];
}

/**
 * Merge any guest session cart into the logged-in user's persistent DB cart.
 */
function merge_guest_cart_into_user(int $userId): void
{
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        sync_session_cart_from_db($userId);
        return;
    }

    $conn = get_db();
    $cartId = get_or_create_user_cart_id($userId);

    foreach ($_SESSION['cart'] as $key => $item) {
        $pid = (int)($item['id'] ?? 0);
        $variant = trim((string)($item['variant'] ?? ''));
        $qty = max(1, (int)($item['qty'] ?? $item['quantity'] ?? 1));
        if ($pid <= 0) {
            continue;
        }
        $stock = get_product_stock($pid);
        if ($stock <= 0) {
            continue;
        }

        $sel = $conn->prepare('SELECT id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ? AND variant_label = ? LIMIT 1');
        $sel->bind_param('iis', $cartId, $pid, $variant);
        $sel->execute();
        $res = $sel->get_result();
        $existing = $res ? $res->fetch_assoc() : null;
        $sel->close();

        if ($existing) {
            $newQty = min($stock, (int)$existing['quantity'] + $qty);
            $cid = (int)$existing['id'];
            $up = $conn->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?');
            $up->bind_param('ii', $newQty, $cid);
            $up->execute();
            $up->close();
        } else {
            $capped = min($stock, $qty);
            $ins = $conn->prepare('INSERT INTO cart_items (cart_id, product_id, variant_label, quantity) VALUES (?, ?, ?, ?)');
            $ins->bind_param('iisi', $cartId, $pid, $variant, $capped);
            $ins->execute();
            $ins->close();
        }
    }

    sync_session_cart_from_db($userId);
}

/**
 * Sync $_SESSION['cart'] mirror from persistent DB cart so legacy pages stay in sync.
 */
function sync_session_cart_from_db(int $userId): void
{
    $conn = get_db();
    $stmt = $conn->prepare('
        SELECT ci.product_id, ci.variant_label, ci.quantity, p.name, p.price, p.image, p.sku
        FROM carts c
        INNER JOIN cart_items ci ON ci.cart_id = c.id
        INNER JOIN products p ON p.id = ci.product_id AND p.is_active = 1
        WHERE c.user_id = ?
        ORDER BY ci.id ASC
    ');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $res = $stmt->get_result();

    $sessionCart = [];
    while ($row = $res->fetch_assoc()) {
        $key = cart_item_key((int)$row['product_id'], (string)$row['variant_label']);
        $sessionCart[$key] = [
            'id'      => (int)$row['product_id'],
            'sku'     => (string)($row['sku'] ?? ''),
            'name'    => (string)$row['name'],
            'variant' => (string)$row['variant_label'],
            'price'   => (float)$row['price'],
            'image'   => (string)($row['image'] ?? ''),
            'qty'     => (int)$row['quantity'],
        ];
    }
    $stmt->close();
    $_SESSION['cart'] = $sessionCart;
}

function get_product_stock(int $productId): int
{
    $conn = get_db();
    $stmt = $conn->prepare('
        SELECT p.is_active, COALESCE(i.stock_quantity, 0) AS stock_quantity
        FROM products p
        LEFT JOIN inventory i ON i.product_id = p.id
        WHERE p.id = ? LIMIT 1
    ');
    $stmt->bind_param('i', $productId);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    if (!$row || (int)$row['is_active'] !== 1) {
        return 0;
    }
    return max(0, (int)$row['stock_quantity']);
}

/**
 * Add an item to cart with stock validation.
 */
function cart_add_item(int $productId, int $qty = 1, string $variant = ''): array
{
    $conn = get_db();
    $qty = max(1, $qty);
    $variant = trim($variant);

    $stmt = $conn->prepare('
        SELECT p.id, p.sku, p.name, p.price, p.image, p.is_active, COALESCE(i.stock_quantity, 0) AS stock_quantity
        FROM products p
        LEFT JOIN inventory i ON i.product_id = p.id
        WHERE p.id = ? LIMIT 1
    ');
    $stmt->bind_param('i', $productId);
    $stmt->execute();
    $res = $stmt->get_result();
    $product = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if (!$product || (int)$product['is_active'] !== 1) {
        return ['ok' => false, 'error' => 'This product is no longer available.'];
    }

    $stock = (int)$product['stock_quantity'];
    if ($stock <= 0) {
        return ['ok' => false, 'error' => 'Sorry, this product is currently out of stock.'];
    }

    $user = current_user();
    if ($user) {
        $cartId = get_or_create_user_cart_id((int)$user['id']);
        $sel = $conn->prepare('SELECT id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ? AND variant_label = ? LIMIT 1');
        $sel->bind_param('iis', $cartId, $productId, $variant);
        $sel->execute();
        $er = $sel->get_result();
        $existing = $er ? $er->fetch_assoc() : null;
        $sel->close();

        $targetQty = $existing ? ((int)$existing['quantity'] + $qty) : $qty;
        if ($targetQty > $stock) {
            return ['ok' => false, 'error' => "Only {$stock} unit(s) available in stock."];
        }

        if ($existing) {
            $itemId = (int)$existing['id'];
            $up = $conn->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?');
            $up->bind_param('ii', $targetQty, $itemId);
            $up->execute();
            $up->close();
        } else {
            $ins = $conn->prepare('INSERT INTO cart_items (cart_id, product_id, variant_label, quantity) VALUES (?, ?, ?, ?)');
            $ins->bind_param('iisi', $cartId, $productId, $variant, $targetQty);
            $ins->execute();
            $ins->close();
        }
        sync_session_cart_from_db((int)$user['id']);
    } else {
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        $key = cart_item_key($productId, $variant);
        $currentQty = isset($_SESSION['cart'][$key]) ? (int)($_SESSION['cart'][$key]['qty'] ?? 0) : 0;
        $targetQty = $currentQty + $qty;
        if ($targetQty > $stock) {
            return ['ok' => false, 'error' => "Only {$stock} unit(s) available in stock."];
        }
        $_SESSION['cart'][$key] = [
            'id'      => (int)$product['id'],
            'sku'     => (string)($product['sku'] ?? ''),
            'name'    => (string)$product['name'],
            'variant' => $variant,
            'price'   => (float)$product['price'],
            'image'   => (string)($product['image'] ?? ''),
            'qty'     => $targetQty,
        ];
    }

    return [
        'ok'         => true,
        'message'    => 'Added to cart.',
        'cart_count' => cart_total_count(),
    ];
}

function cart_update_quantity(string $key, int $newQty): array
{
    [$pid, $variant] = parse_cart_item_key($key);
    if ($pid <= 0) {
        return ['ok' => false, 'error' => 'Invalid cart item.'];
    }

    if ($newQty <= 0) {
        return cart_remove_item($key);
    }

    $stock = get_product_stock($pid);
    if ($stock <= 0) {
        cart_remove_item($key);
        return ['ok' => false, 'error' => 'Product is out of stock and was removed from your cart.'];
    }
    if ($newQty > $stock) {
        return ['ok' => false, 'error' => "Only {$stock} unit(s) available in stock."];
    }

    $user = current_user();
    if ($user) {
        $conn = get_db();
        $cartId = get_or_create_user_cart_id((int)$user['id']);
        $up = $conn->prepare('UPDATE cart_items SET quantity = ? WHERE cart_id = ? AND product_id = ? AND variant_label = ?');
        $up->bind_param('iiis', $newQty, $cartId, $pid, $variant);
        $up->execute();
        $up->close();
        sync_session_cart_from_db((int)$user['id']);
    } else {
        if (isset($_SESSION['cart'][$key])) {
            $_SESSION['cart'][$key]['qty'] = $newQty;
        }
    }

    return ['ok' => true, 'cart_count' => cart_total_count()];
}

function cart_remove_item(string $key): array
{
    [$pid, $variant] = parse_cart_item_key($key);
    $user = current_user();
    if ($user) {
        $conn = get_db();
        $cartId = get_or_create_user_cart_id((int)$user['id']);
        $del = $conn->prepare('DELETE FROM cart_items WHERE cart_id = ? AND product_id = ? AND variant_label = ?');
        $del->bind_param('iis', $cartId, $pid, $variant);
        $del->execute();
        $del->close();
        sync_session_cart_from_db((int)$user['id']);
    } else {
        unset($_SESSION['cart'][$key]);
        // Fallback if legacy numeric id key was used
        if (isset($_SESSION['cart'][$pid])) {
            unset($_SESSION['cart'][$pid]);
        }
    }
    return ['ok' => true, 'cart_count' => cart_total_count()];
}

function cart_clear(): void
{
    $user = current_user();
    if ($user) {
        $conn = get_db();
        $cartId = get_or_create_user_cart_id((int)$user['id']);
        $del = $conn->prepare('DELETE FROM cart_items WHERE cart_id = ?');
        $del->bind_param('i', $cartId);
        $del->execute();
        $del->close();
    }
    $_SESSION['cart'] = [];
    unset($_SESSION['applied_coupon']);
}

/**
 * Load fresh authoritative cart items from DB (prices & stock always from database).
 */
function cart_get_items(): array
{
    $conn = get_db();
    $user = current_user();
    if ($user) {
        sync_session_cart_from_db((int)$user['id']);
    }

    $sessionCart = $_SESSION['cart'] ?? [];
    if (!is_array($sessionCart) || empty($sessionCart)) {
        return [];
    }

    $items = [];
    foreach ($sessionCart as $key => $ci) {
        $pid = (int)($ci['id'] ?? 0);
        $variant = trim((string)($ci['variant'] ?? ''));
        $qty = max(1, (int)($ci['qty'] ?? $ci['quantity'] ?? 1));
        if ($pid <= 0) {
            continue;
        }

        $stmt = $conn->prepare('
            SELECT p.id, p.sku, p.name, p.category, p.price, p.image, p.is_active,
                   COALESCE(i.stock_quantity, 0) AS stock_quantity
            FROM products p
            LEFT JOIN inventory i ON i.product_id = p.id
            WHERE p.id = ? LIMIT 1
        ');
        $stmt->bind_param('i', $pid);
        $stmt->execute();
        $res = $stmt->get_result();
        $p = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        if (!$p || (int)$p['is_active'] !== 1) {
            continue;
        }

        $price = (float)$p['price'];
        $stock = (int)$p['stock_quantity'];
        $items[] = [
            'key'        => cart_item_key($pid, $variant),
            'product_id' => $pid,
            'sku'        => (string)($p['sku'] ?? ''),
            'name'       => (string)$p['name'],
            'category'   => (string)($p['category'] ?? ''),
            'variant'    => $variant,
            'image'      => (string)($p['image'] ?? ''),
            'unit_price' => $price,
            'quantity'   => $qty,
            'stock'      => $stock,
            'line_total' => round($price * $qty, 2),
            'in_stock'   => $stock >= $qty && $stock > 0,
        ];
    }

    return $items;
}

function cart_total_count(): int
{
    $user = current_user();
    if ($user) {
        $conn = get_db();
        $stmt = $conn->prepare('
            SELECT COALESCE(SUM(ci.quantity), 0) AS cnt
            FROM carts c
            INNER JOIN cart_items ci ON ci.cart_id = c.id
            INNER JOIN products p ON p.id = ci.product_id AND p.is_active = 1
            WHERE c.user_id = ?
        ');
        $uid = (int)$user['id'];
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();
        return $row ? (int)$row['cnt'] : 0;
    }

    $count = 0;
    if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $ci) {
            $count += max(0, (int)($ci['qty'] ?? $ci['quantity'] ?? 1));
        }
    }
    return $count;
}

/**
 * Validate a coupon code against the given subtotal.
 */
function validate_coupon(string $code, float $subtotal): array
{
    $code = strtoupper(trim($code));
    if ($code === '') {
        return ['ok' => false, 'error' => 'Please enter a coupon code.'];
    }

    $conn = get_db();
    $stmt = $conn->prepare('SELECT * FROM coupons WHERE UPPER(code) = ? LIMIT 1');
    $stmt->bind_param('s', $code);
    $stmt->execute();
    $res = $stmt->get_result();
    $coupon = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if (!$coupon || (int)$coupon['is_active'] !== 1) {
        return ['ok' => false, 'error' => 'Invalid or inactive coupon code.'];
    }

    $now = time();
    if (!empty($coupon['starts_at']) && strtotime((string)$coupon['starts_at']) > $now) {
        return ['ok' => false, 'error' => 'This coupon is not active yet.'];
    }
    if (!empty($coupon['expires_at']) && strtotime((string)$coupon['expires_at']) < $now) {
        return ['ok' => false, 'error' => 'This coupon has expired.'];
    }
    if ($coupon['usage_limit'] !== null && (int)$coupon['used_count'] >= (int)$coupon['usage_limit']) {
        return ['ok' => false, 'error' => 'This coupon has reached its usage limit.'];
    }
    if ($subtotal < (float)$coupon['min_order_amount']) {
        return ['ok' => false, 'error' => 'Minimum order of ' . format_inr($coupon['min_order_amount']) . ' required for this coupon.'];
    }

    $discount = 0.0;
    if ($coupon['discount_type'] === 'percent') {
        $discount = $subtotal * ((float)$coupon['discount_value'] / 100.0);
        if ($coupon['max_discount_amount'] !== null && (float)$coupon['max_discount_amount'] > 0) {
            $discount = min($discount, (float)$coupon['max_discount_amount']);
        }
    } else {
        $discount = (float)$coupon['discount_value'];
    }

    $discount = round(min($discount, $subtotal), 2);

    return [
        'ok'       => true,
        'coupon'   => $coupon,
        'code'     => (string)$coupon['code'],
        'discount' => $discount,
    ];
}

/**
 * Calculate authoritative order totals (subtotal, coupon discount, shipping, GST tax, grand total).
 */
function cart_calculate_totals(array $items, ?string $couponCode = null): array
{
    $subtotal = 0.0;
    $itemCount = 0;
    $stockIssues = [];

    foreach ($items as $it) {
        $subtotal += (float)$it['line_total'];
        $itemCount += (int)$it['quantity'];
        if (!$it['in_stock']) {
            $stockIssues[] = $it['name'] . ' (available: ' . $it['stock'] . ')';
        }
    }

    $subtotal = round($subtotal, 2);

    $discount = 0.0;
    $appliedCoupon = null;
    $couponError = null;

    if ($couponCode === null && isset($_SESSION['applied_coupon'])) {
        $couponCode = (string)$_SESSION['applied_coupon'];
    }
    if ($couponCode !== null && $couponCode !== '' && $subtotal > 0) {
        $cv = validate_coupon($couponCode, $subtotal);
        if ($cv['ok']) {
            $discount = (float)$cv['discount'];
            $appliedCoupon = $cv['coupon'];
        } else {
            $couponError = $cv['error'];
            unset($_SESSION['applied_coupon']);
        }
    }

    $taxableAmount = max(0.0, round($subtotal - $discount, 2));
    $gstRate = (float)app_config('gst_rate', 3);
    $tax = round($taxableAmount * ($gstRate / 100.0), 2);

    $flatShipping = (float)app_config('shipping_flat_fee', 199);
    $freeThreshold = (float)app_config('free_shipping_threshold', 25000);
    $shipping = ($subtotal <= 0 || $taxableAmount >= $freeThreshold) ? 0.0 : $flatShipping;

    $total = round($taxableAmount + $tax + $shipping, 2);

    return [
        'item_count'      => $itemCount,
        'subtotal'        => $subtotal,
        'discount'        => $discount,
        'coupon'          => $appliedCoupon,
        'coupon_code'     => $appliedCoupon ? (string)$appliedCoupon['code'] : null,
        'coupon_error'    => $couponError,
        'taxable_amount'  => $taxableAmount,
        'gst_rate'        => $gstRate,
        'tax'             => $tax,
        'shipping'        => $shipping,
        'free_threshold'  => $freeThreshold,
        'total'           => $total,
        'stock_issues'    => $stockIssues,
    ];
}

function wishlist_count(): int
{
    $user = current_user();
    if (!$user) {
        return 0;
    }
    $conn = get_db();
    $uid = (int)$user['id'];
    $stmt = $conn->prepare('SELECT COUNT(*) AS cnt FROM wishlists w INNER JOIN products p ON p.id = w.product_id AND p.is_active = 1 WHERE w.user_id = ?');
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    return $row ? (int)$row['cnt'] : 0;
}

function user_wishlist_product_ids(): array
{
    $user = current_user();
    if (!$user) {
        return [];
    }
    $conn = get_db();
    $uid = (int)$user['id'];
    $stmt = $conn->prepare('SELECT product_id FROM wishlists WHERE user_id = ?');
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $res = $stmt->get_result();
    $ids = [];
    while ($row = $res->fetch_assoc()) {
        $ids[] = (int)$row['product_id'];
    }
    $stmt->close();
    return $ids;
}
