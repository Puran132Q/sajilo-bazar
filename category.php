<?php
// category.php
require_once 'database.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$db   = getDB();
$slug = trim($_GET['slug'] ?? '');
if (!$slug) { header('Location: index.php'); exit; }

// FIX: use prepared statement instead of real_escape_string
$stmt = $db->prepare("SELECT * FROM categories WHERE slug=? LIMIT 1");
$stmt->bind_param('s', $slug);
$stmt->execute();
$cat = $stmt->get_result()->fetch_assoc();
if (!$cat) { header('Location: index.php'); exit; }

$pageTitle = $cat['name'];

$sort = $_GET['sort'] ?? 'newest';
switch ($sort) {
    case 'price_asc':  $order = 'p.price ASC';        break;
    case 'price_desc': $order = 'p.price DESC';        break;
    case 'rating':     $order = 'p.rating DESC';       break;
    case 'name_asc':   $order = 'LOWER(p.name) ASC';   break;
    case 'name_desc':  $order = 'LOWER(p.name) DESC';  break;
    default:           $order = 'p.created_at DESC';   break;
}

$products = [];
$catSlug = $db->real_escape_string($cat['slug']);
$catName = $db->real_escape_string($cat['name']);
$r = $db->query(
    "SELECT p.*, '$catName' as cat_name, '$catSlug' as cat_slug
     FROM products p
     INNER JOIN categories c ON p.category_id = c.id
     WHERE c.slug = '$catSlug'
     ORDER BY $order"
);
while ($row = $r->fetch_assoc()) $products[] = $row;

function renderStars($rating) {
    $full = floor($rating); $half = ($rating - $full) >= 0.5 ? 1 : 0; $empty = 5 - $full - $half;
    $h = '<span class="stars">';
    for ($i=0;$i<$full;$i++)  $h .= '<i class="fas fa-star"></i>';
    if ($half)                 $h .= '<i class="fas fa-star-half-alt"></i>';
    for ($i=0;$i<$empty;$i++) $h .= '<i class="far fa-star"></i>';
    return $h . '</span>';
}

require_once 'header.php';
?>

<div class="page-hero">
    <div class="container">
        <div class="d-flex align-items-center gap-3 mb-2">
            <div style="background:var(--primary);width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center">
                <i class="fas <?= $cat['icon'] ?? 'fa-tag' ?> text-white fa-lg"></i>
            </div>
            <div>
                <h1 class="h3 mb-0 fw-bold"><?= htmlspecialchars($cat['name']) ?></h1>
            </div>
        </div>
    </div>
</div>

<div class="container py-4">
    <!-- Category tabs (same as homepage) — current category highlighted -->
    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="index.php" class="btn btn-sm fw-bold btn-outline-secondary" style="border-radius:20px">
            <i class="fas fa-th me-1"></i>All
        </a>
        <?php foreach ($categories as $c): ?>
        <a href="category.php?slug=<?= htmlspecialchars($c['slug']) ?>"
           class="btn btn-sm fw-bold <?= $c['slug'] === $cat['slug'] ? 'btn-dark' : 'btn-outline-secondary' ?>"
           style="border-radius:20px">
            <i class="fas <?= $c['icon'] ?? 'fa-tag' ?> me-1"></i><?= htmlspecialchars($c['name']) ?>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- Sort Bar -->
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <p class="mb-0 text-muted small">
            <?= count($products) ?> product<?= count($products) != 1 ? 's' : '' ?> in
            <strong><?= htmlspecialchars($cat['name']) ?></strong>
        </p>
        <form class="d-flex gap-2 align-items-center">
            <input type="hidden" name="slug" value="<?= htmlspecialchars($slug) ?>">
            <label class="small text-muted mb-0">Sort by:</label>
            <select name="sort" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                <option value="newest"    <?= $sort=='newest'    ?'selected':'' ?>>Newest</option>
                <option value="name_asc"  <?= $sort=='name_asc'  ?'selected':'' ?>>Name: A → Z</option>
                <option value="name_desc" <?= $sort=='name_desc' ?'selected':'' ?>>Name: Z → A</option>
                <option value="price_asc" <?= $sort=='price_asc' ?'selected':'' ?>>Price: Low to High</option>
                <option value="price_desc"<?= $sort=='price_desc'?'selected':'' ?>>Price: High to Low</option>
                <option value="rating"    <?= $sort=='rating'    ?'selected':'' ?>>Best Rated</option>
            </select>
        </form>
    </div>

    <?php if (empty($products)): ?>
    <div class="empty-state">
        <i class="fas fa-box-open d-block"></i>
        <h4>No products in this category yet</h4>
        <p class="text-muted">Check back soon or explore other categories.</p>
        <a href="categories.php" class="btn btn-primary mt-2" style="background:var(--primary);border:none;border-radius:10px">
            <i class="fas fa-th-large me-2"></i>Browse Categories
        </a>
    </div>
    <?php else: ?>
    <div class="row g-3">
        <?php foreach ($products as $prod): ?>
        <div class="col-lg-3 col-md-6 col-6">
            <div class="product-card">
                <button class="wishlist-btn" data-id="<?= $prod['id'] ?>"><i class="far fa-heart"></i></button>
                <a href="product.php?id=<?= $prod['id'] ?>" class="product-img-link">
                    <div class="product-img-wrap">
                        <?php
                        // FIX: check !empty first, then verify file exists with __DIR__
                        $imgPath = $prod['image'] ?? '';
                        $imgExists = !empty($imgPath) && file_exists(__DIR__ . '/' . $imgPath);
                        ?>
                        <?php if ($imgExists): ?>
                            <img src="<?= htmlspecialchars($imgPath) ?>" alt="<?= htmlspecialchars($prod['name']) ?>"
                                 style="width:100%;height:100%;object-fit:cover">
                        <?php else: ?>
                            <div class="product-img-placeholder"><?= strtoupper(substr($prod['name'],0,1)) ?></div>
                        <?php endif; ?>
                    </div>
                </a>
                <div class="product-info">
                    <a href="product.php?id=<?= $prod['id'] ?>" class="product-name"><?= htmlspecialchars($prod['name']) ?></a>
                    <div class="product-rating">
                        <?= renderStars($prod['rating']) ?>
                        <span class="review-count">(<?= $prod['reviews_count'] ?>)</span>
                    </div>
                    <div class="product-price-row">
                        <?php if (!empty($prod['sale_price'])): ?>
                            <span class="price-sale">Rs. <?= number_format($prod['sale_price']) ?></span>
                            <span class="price-original">Rs. <?= number_format($prod['price']) ?></span>
                        <?php else: ?>
                            <span class="price-sale">Rs. <?= number_format($prod['price']) ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($prod['stock'] > 0): ?>
                    <div class="product-actions">
                        <button class="btn-add-cart" onclick="addToCart(<?= $prod['id'] ?>, this)">
                            <i class="fas fa-cart-plus me-1"></i>Cart
                        </button>
                        <a href="checkout.php?buy_now=<?= $prod['id'] ?>" class="btn-buy-now">
                            <i class="fas fa-bolt me-1"></i>Buy
                        </a>
                        <a href="product.php?id=<?= $prod['id'] ?>" class="btn-view"><i class="fas fa-eye"></i></a>
                    </div>
                    <?php else: ?>
                    <div class="mt-2"><span class="badge bg-danger">Out of Stock</span></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once 'footer.php'; ?>
