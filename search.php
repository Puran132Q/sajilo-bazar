<?php
// search.php — Fixed: Sort by Category, A→Z, Z→A, Price, Rating, Newest
require_once 'database.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$db     = getDB();
$q      = trim($_GET['q'] ?? '');
$catId  = intval($_GET['cat'] ?? 0);
$sort   = $_GET['sort'] ?? 'relevance';
$minP   = intval($_GET['min'] ?? 0);
$maxP   = intval($_GET['max'] ?? 0);

$pageTitle = $q ? 'Search: ' . $q : 'Browse Products';

$products   = [];
$totalCount = 0;

// Build WHERE clause
$where = [];
if ($q) {
    $esc     = $db->real_escape_string($q);
    $where[] = "(p.name LIKE '%$esc%' OR p.description LIKE '%$esc%' OR c.name LIKE '%$esc%')";
}
if ($catId) $where[] = "p.category_id = $catId";
if ($minP > 0)  $where[] = "p.price >= $minP";
if ($maxP > 0 && $maxP >= $minP) $where[] = "p.price <= $maxP";
$whereStr = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Sort mapping — all options covered
switch ($sort) {
    case 'price_asc':  $orderStr = 'p.price ASC';                             break;
    case 'price_desc': $orderStr = 'p.price DESC';                            break;
    case 'rating':     $orderStr = 'p.rating DESC, p.reviews_count DESC';     break;
    case 'newest':     $orderStr = 'p.created_at DESC';                       break;
    case 'name_asc':   $orderStr = 'LOWER(p.name) ASC';                       break;
    case 'name_desc':  $orderStr = 'LOWER(p.name) DESC';                      break;
    case 'category':   $orderStr = 'LOWER(c.name) ASC, LOWER(p.name) ASC';   break;
    default:           $orderStr = 'p.rating DESC, p.reviews_count DESC';     break;
}

$r = $db->query(
    "SELECT p.*, c.name as cat_name
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     $whereStr
     ORDER BY $orderStr"
);
while ($row = $r->fetch_assoc()) $products[] = $row;
$totalCount = count($products);

// All categories for sidebar
$cats = [];
$catR = $db->query("SELECT * FROM categories ORDER BY name");
while ($c = $catR->fetch_assoc()) $cats[] = $c;

function renderStars($rating) {
    $f = floor($rating); $h = ($rating - $f) >= .5 ? 1 : 0; $e = 5 - $f - $h;
    $s = '<span class="stars">';
    for ($i=0;$i<$f;$i++) $s .= '<i class="fas fa-star"></i>';
    if ($h) $s .= '<i class="fas fa-star-half-alt"></i>';
    for ($i=0;$i<$e;$i++) $s .= '<i class="far fa-star"></i>';
    return $s . '</span>';
}

require_once 'header.php';
?>

<div class="page-hero py-3">
    <div class="container">
        <?php if ($q): ?>
        <h1 class="h4 fw-bold mb-1">Search: "<span style="color:var(--accent)"><?= htmlspecialchars($q) ?></span>"</h1>
        <p class="mb-0 opacity-75"><?= $totalCount ?> product<?= $totalCount != 1 ? 's' : '' ?> found</p>
        <?php else: ?>
        <h1 class="h4 fw-bold mb-0">Browse Products</h1>
        <?php endif; ?>
    </div>
</div>

<div class="container py-4">
    <div class="row g-4">

        <!-- Filters Sidebar -->
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm mb-3" style="border-radius:14px">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-filter me-2 text-primary"></i>Filters</h6>
                </div>
                <div class="card-body p-3">
                    <form method="GET" action="search.php">
                        <input type="hidden" name="q" value="<?= htmlspecialchars($q) ?>">

                        <label class="form-label fw-bold small mt-1">Category</label>
                        <select name="cat" class="form-select form-select-sm mb-3">
                            <option value="">All Categories</option>
                            <?php foreach ($cats as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= $catId==$c['id']?'selected':'' ?>>
                                <?= htmlspecialchars($c['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>

                        <label class="form-label fw-bold small">Price Range (Rs.)</label>
                        <div class="row g-2 mb-3">
                            <div class="col-6"><input type="number" name="min" class="form-control form-control-sm" placeholder="Min" min="0" value="<?= $minP ?: '' ?>"></div>
                            <div class="col-6"><input type="number" name="max" class="form-control form-control-sm" placeholder="Max" min="0" value="<?= $maxP ?: '' ?>"></div>
                        </div>

                        <label class="form-label fw-bold small">Sort By</label>
                        <select name="sort" class="form-select form-select-sm mb-3">
                            <option value="relevance" <?= $sort=='relevance'?'selected':'' ?>>Relevance</option>
                            <option value="newest"    <?= $sort=='newest'   ?'selected':'' ?>>Newest First</option>
                            <option value="name_asc"  <?= $sort=='name_asc' ?'selected':'' ?>>Name: A → Z</option>
                            <option value="name_desc" <?= $sort=='name_desc'?'selected':'' ?>>Name: Z → A</option>
                            <option value="price_asc" <?= $sort=='price_asc'?'selected':'' ?>>Price: Low to High</option>
                            <option value="price_desc"<?= $sort=='price_desc'?'selected':'' ?>>Price: High to Low</option>
                            <option value="rating"    <?= $sort=='rating'   ?'selected':'' ?>>Best Rated</option>
                            <option value="category"  <?= $sort=='category' ?'selected':'' ?>>Sort by Category</option>
                        </select>

                        <button type="submit" class="btn w-100 fw-bold" style="background:var(--primary);color:#fff;border:none;border-radius:8px">
                            <i class="fas fa-search me-1"></i>Apply Filters
                        </button>
                        <?php if ($q || $catId || $minP || $maxP || $sort !== 'relevance'): ?>
                        <a href="search.php<?= $q?'?q='.urlencode($q):'' ?>" class="btn btn-outline-secondary w-100 mt-2 fw-bold" style="border-radius:8px;font-size:13px">
                            <i class="fas fa-times me-1"></i>Reset Filters
                        </a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm" style="border-radius:14px">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-fire me-2 text-danger"></i>Trending</h6>
                </div>
                <div class="card-body p-3">
                    <?php foreach (['Samsung','iPhone','Nike','MacBook','Headphones','Kurti'] as $trend): ?>
                    <a href="search.php?q=<?= urlencode($trend) ?>" class="badge fw-normal mb-1 me-1 text-decoration-none"
                       style="background:var(--primary-light);color:var(--primary);padding:6px 10px;border-radius:6px;font-size:12px">
                        <?= $trend ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Results -->
        <div class="col-lg-9">
            <?php if (empty($products)): ?>
            <div class="empty-state">
                <i class="fas fa-box-open d-block"></i>
                <h4>No products found</h4>
                <p class="text-muted">Try different keywords or remove some filters.</p>
                <a href="index.php" class="btn btn-primary mt-2" style="background:var(--primary);border:none;border-radius:10px">Browse All Products</a>
            </div>
            <?php else: ?>

            <!-- Quick sort bar (top of results) -->
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <p class="mb-0 text-muted small">Showing <strong><?= $totalCount ?></strong> result<?= $totalCount!=1?'s':'' ?></p>
                <form method="GET" action="search.php" class="d-flex align-items-center gap-2">
                    <?php if ($q):    ?><input type="hidden" name="q"   value="<?= htmlspecialchars($q) ?>"><?php endif; ?>
                    <?php if ($catId):?><input type="hidden" name="cat" value="<?= $catId ?>"><?php endif; ?>
                    <?php if ($minP): ?><input type="hidden" name="min" value="<?= $minP ?>"><?php endif; ?>
                    <?php if ($maxP): ?><input type="hidden" name="max" value="<?= $maxP ?>"><?php endif; ?>
                    <label class="small text-muted mb-0">Sort:</label>
                    <select name="sort" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                        <option value="relevance" <?= $sort=='relevance'?'selected':'' ?>>Relevance</option>
                        <option value="newest"    <?= $sort=='newest'   ?'selected':'' ?>>Newest</option>
                        <option value="name_asc"  <?= $sort=='name_asc' ?'selected':'' ?>>A → Z</option>
                        <option value="name_desc" <?= $sort=='name_desc'?'selected':'' ?>>Z → A</option>
                        <option value="price_asc" <?= $sort=='price_asc'?'selected':'' ?>>Price ↑</option>
                        <option value="price_desc"<?= $sort=='price_desc'?'selected':'' ?>>Price ↓</option>
                        <option value="rating"    <?= $sort=='rating'   ?'selected':'' ?>>Best Rated</option>
                        <option value="category"  <?= $sort=='category' ?'selected':'' ?>>By Category</option>
                    </select>
                </form>
            </div>

            <?php if ($sort === 'category'): ?>
                <?php
                // Group products by category name for visual grouping
                $grouped = [];
                foreach ($products as $prod) {
                    $key = $prod['cat_name'] ?? 'Uncategorized';
                    $grouped[$key][] = $prod;
                }
                // Already sorted by SQL; ksort ensures PHP-level case-insensitive consistency
                uksort($grouped, 'strcasecmp');
                ?>
                <?php foreach ($grouped as $catName => $catProds): ?>
                <div class="mb-4">
                    <h6 class="fw-bold mb-3 d-flex align-items-center gap-2"
                        style="border-left:4px solid var(--primary);padding-left:10px;color:var(--primary)">
                        <i class="fas fa-tag"></i>
                        <?= htmlspecialchars($catName) ?>
                        <span class="badge ms-1" style="background:var(--primary);font-size:11px"><?= count($catProds) ?></span>
                    </h6>
                    <div class="row g-3">
                        <?php foreach ($catProds as $prod): ?>
                        <div class="col-lg-4 col-md-6 col-6">
                            <div class="product-card">
                                <button class="wishlist-btn" data-id="<?= $prod['id'] ?>"><i class="far fa-heart"></i></button>
                                <a href="product.php?id=<?= $prod['id'] ?>" class="product-img-link">
                                    <div class="product-img-wrap">
                                        <?php if (!empty($prod['image']) && file_exists(__DIR__ . '/' . $prod['image'])): ?>
                                            <img src="<?= htmlspecialchars($prod['image']) ?>" alt="" style="width:100%;height:100%;object-fit:cover">
                                        <?php else: ?>
                                            <div class="product-img-placeholder"><?= strtoupper(substr($prod['name'],0,1)) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </a>
                                <div class="product-info">
                                    <span class="product-cat"><?= htmlspecialchars($prod['cat_name'] ?? '') ?></span>
                                    <a href="product.php?id=<?= $prod['id'] ?>" class="product-name"><?= htmlspecialchars($prod['name']) ?></a>
                                    <div class="product-rating"><?= renderStars($prod['rating']) ?><span class="review-count">(<?= $prod['reviews_count'] ?>)</span></div>
                                    <div class="product-price-row">
                                        <?php if (!empty($prod['sale_price'])): ?>
                                            <span class="price-sale">Rs. <?= number_format($prod['sale_price']) ?></span>
                                            <span class="price-original">Rs. <?= number_format($prod['price']) ?></span>
                                        <?php else: ?>
                                            <span class="price-sale">Rs. <?= number_format($prod['price']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="product-actions">
                                        <button class="btn-add-cart" onclick="addToCart(<?= $prod['id'] ?>, this)"><i class="fas fa-cart-plus me-1"></i>Add to Cart</button>
                                        <a href="product.php?id=<?= $prod['id'] ?>" class="btn-view"><i class="fas fa-eye"></i></a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>

            <?php else: ?>
            <div class="row g-3">
                <?php foreach ($products as $prod): ?>
                <div class="col-lg-4 col-md-6 col-6">
                    <div class="product-card">
                        <button class="wishlist-btn" data-id="<?= $prod['id'] ?>"><i class="far fa-heart"></i></button>
                        <a href="product.php?id=<?= $prod['id'] ?>" class="product-img-link">
                            <div class="product-img-wrap">
                                <?php if (!empty($prod['image']) && file_exists(__DIR__ . '/' . $prod['image'])): ?>
                                    <img src="<?= htmlspecialchars($prod['image']) ?>" alt="" style="width:100%;height:100%;object-fit:cover">
                                <?php else: ?>
                                    <div class="product-img-placeholder"><?= strtoupper(substr($prod['name'],0,1)) ?></div>
                                <?php endif; ?>
                            </div>
                        </a>
                        <div class="product-info">
                            <span class="product-cat"><?= htmlspecialchars($prod['cat_name'] ?? '') ?></span>
                            <a href="product.php?id=<?= $prod['id'] ?>" class="product-name"><?= htmlspecialchars($prod['name']) ?></a>
                            <div class="product-rating"><?= renderStars($prod['rating']) ?><span class="review-count">(<?= $prod['reviews_count'] ?>)</span></div>
                            <div class="product-price-row">
                                <?php if (!empty($prod['sale_price'])): ?>
                                    <span class="price-sale">Rs. <?= number_format($prod['sale_price']) ?></span>
                                    <span class="price-original">Rs. <?= number_format($prod['price']) ?></span>
                                <?php else: ?>
                                    <span class="price-sale">Rs. <?= number_format($prod['price']) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="product-actions">
                                <button class="btn-add-cart" onclick="addToCart(<?= $prod['id'] ?>, this)"><i class="fas fa-cart-plus me-1"></i>Add to Cart</button>
                                <a href="product.php?id=<?= $prod['id'] ?>" class="btn-view"><i class="fas fa-eye"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>
