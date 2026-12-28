<?php
declare(strict_types=1);

/**
 * Idempotent catalogue seeder for Shahji Jewellers.
 * Uses existing product photography already inside /uploads/.
 * Does NOT invent fake customer reviews, awards, or business claims.
 *
 * Usage: php database/seed.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    die('Run this seeder from CLI: php database/seed.php');
}

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

$conn = get_db();

echo "=== Shahji Jewellers Seed ===\n";

// 1. Categories
$categories = [
    ['name' => 'Gold',    'slug' => 'gold',    'description' => 'BIS hallmarked gold rings, necklaces, earrings, and bridal sets.', 'image' => 'gold neclace.png', 'sort_order' => 1],
    ['name' => 'Diamond', 'slug' => 'diamond', 'description' => 'Certified diamond rings, necklaces, and statement designs.',      'image' => 'diamond necklace.png', 'sort_order' => 2],
    ['name' => 'Silver',  'slug' => 'silver',  'description' => 'Crafted sterling silver rings and everyday ornaments.',           'image' => 'Silver_Ring.png', 'sort_order' => 3],
    ['name' => 'Bridal',  'slug' => 'bridal',  'description' => 'Curated bridal jewellery sets for weddings and celebrations.',   'image' => 'image copy.png', 'sort_order' => 4],
    ['name' => 'Watches', 'slug' => 'watches', 'description' => 'Luxury and diamond-accented wristwatches.',                      'image' => 'Diamond-Studded Watch.png', 'sort_order' => 5],
];

$catIds = [];
foreach ($categories as $c) {
    $stmt = $conn->prepare("INSERT INTO categories (name, slug, description, image, sort_order, is_active)
                            VALUES (?, ?, ?, ?, ?, 1)
                            ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id), description = VALUES(description), image = VALUES(image)");
    $stmt->bind_param('ssssi', $c['name'], $c['slug'], $c['description'], $c['image'], $c['sort_order']);
    $stmt->execute();
    $catIds[$c['name']] = (int)$conn->insert_id;
    $stmt->close();
}
echo "[OK] Categories seeded (" . count($catIds) . ").\n";

// Sync any existing products missing category_id
$res = $conn->query("SELECT id, category FROM products WHERE category_id IS NULL");
if ($res) {
    while ($p = $res->fetch_assoc()) {
        $cname = trim((string)$p['category']);
        if (isset($catIds[$cname])) {
            $cid = $catIds[$cname];
            $pid = (int)$p['id'];
            $conn->query("UPDATE products SET category_id = {$cid} WHERE id = {$pid}");
        }
    }
}

// 2. Seed products using real files in /uploads/
$sampleProducts = [
    [
        'sku' => 'SHJ-GLD-101',
        'name' => 'Elegant Gold Ring',
        'category' => 'Gold',
        'price' => 29999.00,
        'compare_price' => 33500.00,
        'material' => '22K Yellow Gold',
        'purity' => '916 Hallmarked',
        'weight_grams' => 4.20,
        'dimensions' => 'Ring Size 12–18',
        'variants' => ['Size 12', 'Size 14', 'Size 16', 'Size 18'],
        'short_description' => 'Classic hallmarked gold ring with a refined polished finish.',
        'description' => 'Designed for everyday elegance and festive occasions, this 22K gold ring offers a balanced profile with smooth inner comfort fit. BIS hallmarked for purity assurance.',
        'image' => 'Gold_Ring.png',
        'gallery' => ['Gold_Ring.png', 'image.png'],
        'stock' => 12,
        'featured' => 1,
    ],
    [
        'sku' => 'SHJ-GLD-102',
        'name' => 'Heritage Gold Necklace',
        'category' => 'Gold',
        'price' => 124999.00,
        'compare_price' => 136000.00,
        'material' => '22K Yellow Gold',
        'purity' => '916 Hallmarked',
        'weight_grams' => 16.80,
        'dimensions' => 'Length 18 inches',
        'variants' => ['16 inch', '18 inch', '20 inch'],
        'short_description' => 'Intricately detailed 22K gold necklace crafted for celebrations.',
        'description' => 'A graceful gold necklace featuring delicate linkwork and traditional motifs. Suitable for weddings, festivals, and family gatherings.',
        'image' => 'gold neclace.png',
        'gallery' => ['gold neclace.png'],
        'stock' => 5,
        'featured' => 1,
    ],
    [
        'sku' => 'SHJ-GLD-103',
        'name' => 'Earrings with Bangles Set',
        'category' => 'Gold',
        'price' => 34999.00,
        'compare_price' => 39000.00,
        'material' => '22K Yellow Gold Finish',
        'purity' => '916 Hallmarked',
        'weight_grams' => 5.60,
        'dimensions' => 'Bangle Size 2.4 / 2.6 / 2.8',
        'variants' => ['Size 2.4', 'Size 2.6', 'Size 2.8'],
        'short_description' => 'Coordinated earrings paired with matching bangles.',
        'description' => 'A complementary pair of earrings and bangles designed to pair effortlessly with ethnic and festive attire.',
        'image' => 'earing.png',
        'gallery' => ['earing.png'],
        'stock' => 8,
        'featured' => 1,
    ],
    [
        'sku' => 'SHJ-BRD-201',
        'name' => 'Bridal Golden Set',
        'category' => 'Bridal',
        'price' => 100000.00,
        'compare_price' => 112000.00,
        'material' => '22K Yellow Gold',
        'purity' => '916 Hallmarked',
        'weight_grams' => 14.50,
        'dimensions' => 'Necklace + Matching Earrings',
        'variants' => ['Standard Bridal Fit', 'Extended Chain'],
        'short_description' => 'Complete bridal necklace and earring ensemble in radiant gold.',
        'description' => 'Crafted for wedding ceremonies and receptions, this bridal golden set brings timeless presence with carefully balanced weight and secure clasp closure.',
        'image' => 'image copy.png',
        'gallery' => ['image copy.png', 'gold neclace.png'],
        'stock' => 4,
        'featured' => 1,
    ],
    [
        'sku' => 'SHJ-DMD-301',
        'name' => 'Diamond Necklace',
        'category' => 'Diamond',
        'price' => 145000.00,
        'compare_price' => 159000.00,
        'material' => '18K White Gold & Diamond',
        'purity' => '750 Hallmarked / Certified Diamond',
        'weight_grams' => 11.40,
        'dimensions' => 'Length 17 inches',
        'variants' => ['16 inch', '17 inch', '18 inch'],
        'short_description' => 'Radiant diamond-studded necklace in 18K gold setting.',
        'description' => 'Set with precision-cut diamonds for crisp brilliance, this necklace adds refined sparkle to evening wear and milestone celebrations.',
        'image' => 'diamond necklace.png',
        'gallery' => ['diamond necklace.png', 'large round-cut diamond.png'],
        'stock' => 3,
        'featured' => 1,
    ],
    [
        'sku' => 'SHJ-DMD-302',
        'name' => 'Round-Cut Solitaire Diamond Ring',
        'category' => 'Diamond',
        'price' => 68500.00,
        'compare_price' => 75000.00,
        'material' => '18K Gold & Diamond',
        'purity' => '750 Hallmarked / VS-GH',
        'weight_grams' => 3.80,
        'dimensions' => 'Ring Size 10–16',
        'variants' => ['Size 10', 'Size 12', 'Size 14', 'Size 16'],
        'short_description' => 'Classic round-cut solitaire ring engineered for maximum light return.',
        'description' => 'A timeless solitaire setting showcasing a finely proportioned round-cut diamond, ideal for engagements and gifting.',
        'image' => 'large round-cut diamond.png',
        'gallery' => ['large round-cut diamond.png', 'Ring.png'],
        'stock' => 6,
        'featured' => 1,
    ],
    [
        'sku' => 'SHJ-DMD-303',
        'name' => 'Gemstone Drop Necklace',
        'category' => 'Diamond',
        'price' => 54999.00,
        'compare_price' => 61000.00,
        'material' => '18K Gold & Gemstones',
        'purity' => '750 Hallmarked',
        'weight_grams' => 8.20,
        'dimensions' => 'Length 18 inches',
        'variants' => ['16 inch', '18 inch'],
        'short_description' => 'Vibrant gemstone centrepiece framed with subtle diamond accents.',
        'description' => 'Colour-rich gemstones arranged in a balanced drop silhouette with a durable lobster clasp.',
        'image' => 'gemstone necklace copy.png',
        'gallery' => ['gemstone necklace copy.png'],
        'stock' => 7,
        'featured' => 0,
    ],
    [
        'sku' => 'SHJ-SLV-401',
        'name' => 'Classic Silver Ring',
        'category' => 'Silver',
        'price' => 4999.00,
        'compare_price' => 5999.00,
        'material' => '925 Sterling Silver',
        'purity' => '925 Sterling',
        'weight_grams' => 5.10,
        'dimensions' => 'Ring Size 12–20',
        'variants' => ['Size 12', 'Size 14', 'Size 16', 'Size 18', 'Size 20'],
        'short_description' => 'Polished 925 sterling silver ring designed for daily wear.',
        'description' => 'Anti-tarnish rhodium finish sterling silver ring combining clean geometry with everyday durability.',
        'image' => 'Silver_Ring.png',
        'gallery' => ['Silver_Ring.png'],
        'stock' => 20,
        'featured' => 0,
    ],
    [
        'sku' => 'SHJ-GLD-104',
        'name' => 'Minimalist Gold Band Ring',
        'category' => 'Gold',
        'price' => 24500.00,
        'compare_price' => null,
        'material' => '22K Yellow Gold',
        'purity' => '916 Hallmarked',
        'weight_grams' => 3.30,
        'dimensions' => 'Ring Size 10–18',
        'variants' => ['Size 10', 'Size 12', 'Size 14', 'Size 16', 'Size 18'],
        'short_description' => 'Sleek modern gold band suited for solo or stacked styling.',
        'description' => 'Precision-crafted 22K gold ring with smooth bevelled edges for comfortable daily wear.',
        'image' => 'Ring.png',
        'gallery' => ['Ring.png', 'Gold_Ring.png'],
        'stock' => 11,
        'featured' => 0,
    ],
    [
        'sku' => 'SHJ-WTC-501',
        'name' => 'Diamond-Studded Luxury Watch',
        'category' => 'Watches',
        'price' => 89000.00,
        'compare_price' => 98000.00,
        'material' => 'Stainless Steel & Diamond Accents',
        'purity' => 'Accent Diamonds',
        'weight_grams' => 95.00,
        'dimensions' => 'Dial 38mm',
        'variants' => ['36mm Dial', '38mm Dial'],
        'short_description' => 'Statement dress timepiece accented with diamond bezel markers.',
        'description' => 'A refined wristwatch combining precision timekeeping with jewellery-inspired diamond bezel detailing.',
        'image' => 'Diamond-Studded Watch.png',
        'gallery' => ['Diamond-Studded Watch.png', 'Fashionable Modern Watch.png'],
        'stock' => 4,
        'featured' => 0,
    ],
    [
        'sku' => 'SHJ-WTC-502',
        'name' => 'Modern Classic Wristwatch',
        'category' => 'Watches',
        'price' => 42000.00,
        'compare_price' => 47500.00,
        'material' => 'Brushed Steel & Sapphire Glass',
        'purity' => 'N/A',
        'weight_grams' => 88.00,
        'dimensions' => 'Dial 40mm',
        'variants' => ['Silver Strap', 'Gold-Tone Strap'],
        'short_description' => 'Clean contemporary wristwatch built for formal and casual attire.',
        'description' => 'Balanced dial typography paired with a comfortable clasp bracelet for all-day wear.',
        'image' => 'Fashionable Modern Watch.png',
        'gallery' => ['Fashionable Modern Watch.png'],
        'stock' => 6,
        'featured' => 0,
    ],
];

$insertedCount = 0;
foreach ($sampleProducts as $sp) {
    $chk = $conn->prepare("SELECT id FROM products WHERE sku = ? LIMIT 1");
    $chk->bind_param('s', $sp['sku']);
    $chk->execute();
    $res = $chk->get_result();
    $exists = $res && $res->num_rows > 0;
    $chk->close();
    if ($exists) {
        continue;
    }

    $cid = $catIds[$sp['category']] ?? null;
    $slug = slugify($sp['name']);
    $variantsJson = json_encode($sp['variants']);
    $comparePrice = $sp['compare_price'];

    $stmt = $conn->prepare("INSERT INTO products
        (category_id, sku, name, slug, category, short_description, description, material, purity, weight_grams, dimensions, variants_json, price, compare_price, image, is_featured, is_active)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
    $stmt->bind_param(
        'issssssssdssddsi',
        $cid,
        $sp['sku'],
        $sp['name'],
        $slug,
        $sp['category'],
        $sp['short_description'],
        $sp['description'],
        $sp['material'],
        $sp['purity'],
        $sp['weight_grams'],
        $sp['dimensions'],
        $variantsJson,
        $sp['price'],
        $comparePrice,
        $sp['image'],
        $sp['featured']
    );
    if ($stmt->execute()) {
        $pid = (int)$conn->insert_id;
        $insertedCount++;

        $inv = $conn->prepare("INSERT IGNORE INTO inventory (product_id, stock_quantity, low_stock_threshold) VALUES (?, ?, 3)");
        $inv->bind_param('ii', $pid, $sp['stock']);
        $inv->execute();
        $inv->close();

        foreach ($sp['gallery'] as $idx => $imgFile) {
            $isPrimary = ($idx === 0) ? 1 : 0;
            $alt = $sp['name'];
            $ig = $conn->prepare("INSERT INTO product_images (product_id, image_path, alt_text, is_primary, sort_order) VALUES (?, ?, ?, ?, ?)");
            $ig->bind_param('issii', $pid, $imgFile, $alt, $isPrimary, $idx);
            $ig->execute();
            $ig->close();
        }
    } else {
        echo "[WARN] Failed product {$sp['sku']}: {$stmt->error}\n";
    }
    $stmt->close();
}
echo "[OK] Sample products inserted: {$insertedCount}.\n";

// 3. Seed promotional coupons (clearly marked for store offers)
$coupons = [
    [
        'code' => 'SHAHJI10',
        'description' => '10% off on orders of ₹15,000 or more (max discount ₹5,000).',
        'discount_type' => 'percent',
        'discount_value' => 10.00,
        'min_order_amount' => 15000.00,
        'max_discount_amount' => 5000.00,
        'usage_limit' => 500,
    ],
    [
        'code' => 'WELCOME500',
        'description' => 'Flat ₹500 off on your jewellery order of ₹4,000 or more.',
        'discount_type' => 'fixed',
        'discount_value' => 500.00,
        'min_order_amount' => 4000.00,
        'max_discount_amount' => 500.00,
        'usage_limit' => 500,
    ],
];
foreach ($coupons as $cp) {
    $stmt = $conn->prepare("INSERT INTO coupons (code, description, discount_type, discount_value, min_order_amount, max_discount_amount, usage_limit, is_active)
                            VALUES (?, ?, ?, ?, ?, ?, ?, 1)
                            ON DUPLICATE KEY UPDATE description = VALUES(description)");
    $stmt->bind_param('sssdddi', $cp['code'], $cp['description'], $cp['discount_type'], $cp['discount_value'], $cp['min_order_amount'], $cp['max_discount_amount'], $cp['usage_limit']);
    $stmt->execute();
    $stmt->close();
}
echo "[OK] Coupons seeded.\n";

echo "=== Seed Complete ===\n";
