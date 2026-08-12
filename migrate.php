<?php
// migrate.php - Run once to fix database
// Visit: http://localhost/sajilo_bazar/migrate.php then DELETE this file!
require_once 'database.php';
$db = getDB();
$results = [];

// ── 1. Schema patches ────────────────────────────────────────────────────────
$patches = [
    "Add notes to orders"        => "ALTER TABLE orders ADD COLUMN IF NOT EXISTS notes TEXT DEFAULT NULL AFTER shipping_address",
    "Add transaction_uuid"       => "ALTER TABLE orders ADD COLUMN IF NOT EXISTS transaction_uuid VARCHAR(100) DEFAULT NULL",
    "Add esewa_ref_id"           => "ALTER TABLE orders ADD COLUMN IF NOT EXISTS esewa_ref_id VARCHAR(100) DEFAULT NULL",
    "Add otp_code to users"      => "ALTER TABLE users ADD COLUMN IF NOT EXISTS otp_code VARCHAR(10) DEFAULT NULL",
    "Add otp_expiry to users"    => "ALTER TABLE users ADD COLUMN IF NOT EXISTS otp_expiry DATETIME DEFAULT NULL",
    "Create product_reviews"     => "CREATE TABLE IF NOT EXISTS product_reviews (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL,
        user_id INT NOT NULL,
        rating TINYINT NOT NULL,
        title VARCHAR(200) DEFAULT NULL,
        review TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE KEY one_review (user_id, product_id)
    )",
];
foreach ($patches as $label => $sql) {
    $results[] = $db->query($sql) ? ['ok', $label] : ['err', $label.': '.$db->error];
}

// ── 2. Ensure categories exist with CORRECT IDs ───────────────────────────────
$cats = [
    [1, 'Electronics',     'electronics',     'fa-laptop'],
    [2, 'Fashion',         'fashion',         'fa-tshirt'],
    [3, 'Shoes',           'shoes',           'fa-shoe-prints'],
    [4, 'Mobile Phones',   'mobile-phones',   'fa-mobile-alt'],
    [5, 'Home Appliances', 'home-appliances', 'fa-blender'],
    [6, 'Sports',          'sports',          'fa-football-ball'],
];
foreach ($cats as [$id, $name, $slug, $icon]) {
    // If slug exists with wrong id, remap it
    $row = $db->query("SELECT id FROM categories WHERE slug='$slug' LIMIT 1")->fetch_assoc();
    if ($row && (int)$row['id'] !== $id) {
        $oldId = (int)$row['id'];
        $db->query("UPDATE products SET category_id=$id WHERE category_id=$oldId");
        $db->query("UPDATE categories SET id=$id WHERE id=$oldId");
        $results[] = ['ok', "Remapped category '$slug': ID $oldId → $id (and updated products)"];
    } elseif (!$row) {
        $db->query("INSERT INTO categories (id,name,slug,icon) VALUES ($id,'$name','$slug','$icon')");
        $results[] = ['ok', "Inserted missing category '$name' (ID $id)"];
    } else {
        $results[] = ['ok', "Category '$slug' already has correct ID $id ✓"];
    }
}
$db->query("ALTER TABLE categories AUTO_INCREMENT = 7");

// ── 3. Fix products by NAME to correct category ───────────────────────────────
// This is the key fix - regardless of what IDs exist, assign by product name
$productCatFixes = [
    // Electronics (1)
    'macbook-air-m3'          => 1,
    'sony-wh1000xm5'          => 1,
    'dell-27-4k-monitor'      => 1,
    'logitech-mx-master'      => 1,
    // Fashion (2)
    'mens-polo-shirt'         => 2,
    'womens-kurti-set'        => 2,
    // Shoes (3)
    'nike-air-max-270'        => 3,
    'adidas-ultraboost-22'    => 3,
    // Mobile Phones (4)
    'samsung-galaxy-s24-ultra'=> 4,
    'iphone-15-pro-max'       => 4,
    'realme-c55'              => 4,
    // Home Appliances (5)
    'haier-ac-1-5-ton'        => 5,
    'philips-air-fryer'       => 5,
    // Sports (6)
    'yonex-badminton-racket'  => 6,
    'cosco-football-size5'    => 6,
    'nivia-cricket-kit-junior'=> 6,
];
$fixed = 0;
foreach ($productCatFixes as $slug => $catId) {
    $db->query("UPDATE products SET category_id=$catId WHERE slug='$slug'");
    $fixed += $db->affected_rows;
}
$results[] = ['ok', "Fixed category_id for $fixed products by slug"];

// ── 4. Add missing Sports/Shoes products if not present ──────────────────────
$missing = [
    ['slug'=>'cosco-football-size5',      'cat'=>6, 'name'=>"Cosco Football Size 5",       'price'=>3800, 'sale'=>3200, 'stock'=>80,  'desc'=>'Official match ball, durable PU material',                         'rating'=>4.3, 'rev'=>95,  'feat'=>1,'new'=>1],
    ['slug'=>'nivia-cricket-kit-junior',  'cat'=>6, 'name'=>"Nivia Cricket Kit Junior",     'price'=>8500, 'sale'=>7000, 'stock'=>40,  'desc'=>'Complete junior cricket set — bat, pads, gloves, helmet',          'rating'=>4.2, 'rev'=>62,  'feat'=>0,'new'=>1],
    ['slug'=>'adidas-ultraboost-22',      'cat'=>3, 'name'=>"Adidas Ultraboost 22",         'price'=>15500,'sale'=>13000,'stock'=>45,  'desc'=>'Premium running shoes with BOOST midsole cushioning',              'rating'=>4.7, 'rev'=>430, 'feat'=>1,'new'=>1],
    ['slug'=>'philips-air-fryer',         'cat'=>5, 'name'=>"Philips Air Fryer HD9200",     'price'=>18500,'sale'=>15000,'stock'=>30,  'desc'=>'4.1L capacity, Rapid Air technology, 90% less fat',               'rating'=>4.5, 'rev'=>280, 'feat'=>0,'new'=>1],
];
foreach ($missing as $p) {
    $exists = $db->query("SELECT id FROM products WHERE slug='{$p['slug']}' LIMIT 1")->fetch_assoc();
    if (!$exists) {
        $stmt = $db->prepare("INSERT INTO products (category_id,name,slug,description,price,sale_price,stock,rating,reviews_count,is_featured,is_new) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param('isssdddiii', $p['cat'],$p['name'],$p['slug'],$p['desc'],$p['price'],$p['sale'],$p['stock'],$p['rating'],$p['rev'],$p['feat'],$p['new']);
        $stmt->execute();
        $results[] = ['ok', "Added missing product: {$p['name']}"];
    }
}
?>
<!DOCTYPE html><html><head><title>Migration – Sajilo Bazar</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="p-4 bg-light">
<div class="container" style="max-width:640px">
<h4 class="mb-3 fw-bold">🛠️ Sajilo Bazar — Database Migration</h4>
<?php foreach($results as [$s,$m]): ?>
<div class="alert alert-<?= $s==='ok'?'success':'danger' ?> py-2 mb-2 small">
    <?= $s==='ok'?'✅':'❌' ?> <?= htmlspecialchars($m) ?>
</div>
<?php endforeach; ?>
<div class="alert alert-warning mt-3 fw-bold">⚠️ Delete <code>migrate.php</code> after running!</div>
<a href="index.php" class="btn btn-primary">← Back to Site</a>
</div></body></html>
