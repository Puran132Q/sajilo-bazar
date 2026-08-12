<?php
// index.php - Main Homepage
// FIX: category filter tabs now link to category.php instead of filtering homepage
// FIX: badge-new span moved inside product-img-wrap area properly (CSS handles it)
// FIX: session_start before header.php to avoid warnings

if (session_status() === PHP_SESSION_NONE) session_start();

$pageTitle = "Home";
require_once 'header.php';

// Sort preference (for featured section)
$filterSort = $_GET['sort'] ?? 'newest';
$orderBy = match($filterSort) {
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'rating'     => 'p.rating DESC',
    default      => 'p.created_at DESC',
};

// Featured products (all featured, across all categories)
$featuredProducts = [];
$r = $db->query("SELECT p.*, c.name as cat_name, c.slug as cat_slug FROM products p INNER JOIN categories c ON p.category_id = c.id WHERE p.is_featured=1 ORDER BY $orderBy LIMIT 12");
while ($row = $r->fetch_assoc()) $featuredProducts[] = $row;

// Latest/New Products
$latestProducts = [];
$r2 = $db->query("SELECT p.*, c.name as cat_name, c.slug as cat_slug FROM products p INNER JOIN categories c ON p.category_id=c.id WHERE p.is_new=1 ORDER BY p.created_at DESC LIMIT 8");
while ($row = $r2->fetch_assoc()) $latestProducts[] = $row;

function renderStars($rating) {
    $full = floor($rating);
    $half = ($rating - $full) >= 0.5 ? 1 : 0;
    $empty = 5 - $full - $half;
    $html = '<span class="stars">';
    for ($i=0;$i<$full;$i++) $html .= '<i class="fas fa-star"></i>';
    if ($half) $html .= '<i class="fas fa-star-half-alt"></i>';
    for ($i=0;$i<$empty;$i++) $html .= '<i class="far fa-star"></i>';
    $html .= '</span>';
    return $html;
}

?>

<!-- HERO CAROUSEL -->
<div id="heroCarousel" class="carousel slide carousel-fade hero-carousel" data-bs-ride="carousel" data-bs-interval="4000">
    <div class="carousel-indicators">
        <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active"></button>
        <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="1"></button>
        <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="2"></button>
        <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="3"></button>
    </div>
    <div class="carousel-inner">
        <div class="carousel-item active">
            <div class="carousel-slide" style="background: linear-gradient(135deg, #0f0c29, #302b63, #24243e);">
                <div class="container h-100"><div class="row h-100 align-items-center"><div class="col-md-6">
                    <div class="slide-content">
                        <span class="slide-badge">📱 New Arrivals</span>
                        <h1 class="slide-title">Galaxy S24 Ultra<br><span>Latest Flagship</span></h1>
                        <p class="slide-sub">Powerful performance — Starting from Rs. 1,85,000</p>
                        <a href="category.php?slug=mobile-phones" class="btn btn-slide-primary">Shop Now <i class="fas fa-arrow-right ms-2"></i></a>
                    </div>
                </div><div class="col-md-6 d-none d-md-flex justify-content-center">
                    <div class="slide-img-placeholder phone-glow">📱</div>
                </div></div></div>
            </div>
        </div>
        <div class="carousel-item">
            <div class="carousel-slide" style="background: linear-gradient(135deg, #1a1a2e, #16213e, #0f3460);">
                <div class="container h-100"><div class="row h-100 align-items-center"><div class="col-md-6">
                    <div class="slide-content">
                        <span class="slide-badge">💻 New Arrivals</span>
                        <h1 class="slide-title">MacBook Air M3<br><span>Best in Class</span></h1>
                        <p class="slide-sub">Supercharged by Apple Silicon — Rs. 2,35,000</p>
                        <a href="category.php?slug=electronics" class="btn btn-slide-primary">Explore Now <i class="fas fa-arrow-right ms-2"></i></a>
                    </div>
                </div><div class="col-md-6 d-none d-md-flex justify-content-center">
                    <div class="slide-img-placeholder laptop-glow">💻</div>
                </div></div></div>
            </div>
        </div>
        <div class="carousel-item">
            <div class="carousel-slide" style="background: linear-gradient(135deg, #200122, #6f0000, #200122);">
                <div class="container h-100"><div class="row h-100 align-items-center"><div class="col-md-6">
                    <div class="slide-content">
                        <span class="slide-badge">👟 Fashion</span>
                        <h1 class="slide-title">Nike Air Max<br><span>New Collection</span></h1>
                        <p class="slide-sub">Exclusive styles for every occasion — Rs. 12,500</p>
                        <a href="category.php?slug=shoes" class="btn btn-slide-primary">Buy Now <i class="fas fa-arrow-right ms-2"></i></a>
                    </div>
                </div><div class="col-md-6 d-none d-md-flex justify-content-center">
                    <div class="slide-img-placeholder shoe-glow">👟</div>
                </div></div></div>
            </div>
        </div>
        <div class="carousel-item">
            <div class="carousel-slide" style="background: linear-gradient(135deg, #0a3d0a, #145a14, #1e7a1e);">
                <div class="container h-100"><div class="row h-100 align-items-center"><div class="col-md-6">
                    <div class="slide-content">
                        <span class="slide-badge">⚽ Sports</span>
                        <h1 class="slide-title">Sports &amp; Fitness<br><span>Top Gear</span></h1>
                        <p class="slide-sub">Premium sports equipment — Starting from Rs. 3,800</p>
                        <a href="category.php?slug=sports" class="btn btn-slide-primary">Shop Sports <i class="fas fa-arrow-right ms-2"></i></a>
                    </div>
                </div><div class="col-md-6 d-none d-md-flex justify-content-center">
                    <div class="slide-img-placeholder home-glow">⚽</div>
                </div></div></div>
            </div>
        </div>
    </div>
    <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
        <span class="carousel-arrow"><i class="fas fa-chevron-left"></i></span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
        <span class="carousel-arrow"><i class="fas fa-chevron-right"></i></span>
    </button>
</div>

<!-- TRUST BADGES -->
<div class="trust-bar">
    <div class="container">
        <div class="row g-2 text-center">
            <div class="col-6 col-md-3"><div class="trust-item"><i class="fas fa-shipping-fast"></i><span>Fast Delivery</span></div></div>
            <div class="col-6 col-md-3"><div class="trust-item"><i class="fas fa-shield-alt"></i><span>Secure Payment</span></div></div>
            <div class="col-6 col-md-3"><div class="trust-item"><i class="fas fa-undo-alt"></i><span>Easy Returns</span></div></div>
            <div class="col-6 col-md-3"><div class="trust-item"><i class="fas fa-headset"></i><span>24/7 Support</span></div></div>
        </div>
    </div>
</div>

<!-- CATEGORIES -->
<section class="section-categories py-5">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Shop by <span>Category</span></h2>
            <a href="categories.php" class="section-link">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="row g-3">
            <?php foreach ($categories as $i => $cat): ?>
            <div class="col-lg-2 col-md-4 col-6">
                <!-- FIX: categories now link to category.php?slug=... -->
                <a href="category.php?slug=<?= htmlspecialchars($cat['slug']) ?>" class="category-card" style="--delay: <?= $i * 0.08 ?>s">
                    <div class="cat-icon"><i class="fas <?= $cat['icon'] ?? 'fa-tag' ?>"></i></div>
                    <div class="cat-name"><?= htmlspecialchars($cat['name']) ?></div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- FEATURED PRODUCTS with Category Filter + Sort -->
<section class="section-products py-5" style="background:#f8f9fa">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Featured <span>Products</span></h2>
        </div>

        <!-- Category filter tabs — filter THIS page's products (no navigation away) -->
        <div class="d-flex flex-wrap gap-2 mb-3 align-items-center justify-content-between">
            <div class="d-flex flex-wrap gap-2" id="catFilterBtns">
                <button type="button"
                   class="btn btn-sm fw-bold btn-dark cat-filter-btn active"
                   data-cat="all"
                   style="border-radius:20px"><i class="fas fa-th me-1"></i>All</button>
                <?php foreach ($categories as $cat): ?>
                <button type="button"
                   class="btn btn-sm fw-bold btn-outline-secondary cat-filter-btn"
                   data-cat="<?= htmlspecialchars($cat['slug']) ?>"
                   style="border-radius:20px">
                    <i class="fas <?= $cat['icon'] ?? 'fa-tag' ?> me-1"></i><?= htmlspecialchars($cat['name']) ?>
                </button>
                <?php endforeach; ?>
            </div>
            <!-- Sort -->
            <form class="d-flex align-items-center gap-2" method="GET">
                <label class="small text-muted mb-0 text-nowrap">Sort:</label>
                <select name="sort" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="newest"    <?= $filterSort=='newest'    ?'selected':'' ?>>Newest</option>
                    <option value="price_asc" <?= $filterSort=='price_asc' ?'selected':'' ?>>Price ↑</option>
                    <option value="price_desc"<?= $filterSort=='price_desc'?'selected':'' ?>>Price ↓</option>
                    <option value="rating"    <?= $filterSort=='rating'    ?'selected':'' ?>>Best Rated</option>
                </select>
            </form>
        </div>

        <?php if (empty($featuredProducts)): ?>
        <div class="text-center py-5 text-muted">
            <i class="fas fa-box-open fa-3x mb-3 d-block"></i>
            <p>No featured products yet.</p>
        </div>
        <?php else: ?>
        <div class="row g-3" id="featuredProductGrid">
            <?php foreach ($featuredProducts as $prod): ?>
            <div class="col-lg-3 col-md-6 col-6 featured-prod-item" data-cat="<?= htmlspecialchars($prod['cat_slug'] ?? '') ?>">
                <div class="product-card">
                    <button class="wishlist-btn" data-id="<?= $prod['id'] ?>"><i class="far fa-heart"></i></button>
                    <?php if ($prod['is_new']): ?>
                    <span class="badge-new">NEW</span>
                    <?php endif; ?>
                    <a href="product.php?id=<?= $prod['id'] ?>" class="product-img-link">
                        <div class="product-img-wrap">
                            <?php if (!empty($prod['image']) && file_exists(__DIR__ . '/' . $prod['image'])): ?>
                                <img src="<?= htmlspecialchars($prod['image']) ?>" alt="<?= htmlspecialchars($prod['name']) ?>" style="width:100%;height:100%;object-fit:cover">
                            <?php else: ?>
                                <div class="product-img-placeholder"><?= strtoupper(substr($prod['name'],0,1)) ?></div>
                            <?php endif; ?>
                        </div>
                    </a>
                    <div class="product-info">
                        <div class="product-cat-badge"><?= htmlspecialchars($prod['cat_name']) ?></div>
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
                                <i class="fas fa-bolt me-1"></i>Buy Now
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
        <!-- shown when a filter has no matching products -->
        <div id="noFilterResults" class="text-center py-5 text-muted d-none">
            <i class="fas fa-box-open fa-3x mb-3 d-block"></i>
            <p>No featured products in this category.</p>
        </div>
        <?php endif; ?>
    </div>
</section>

<script>
// Category filter — show/hide product cards without page reload
document.addEventListener('DOMContentLoaded', function () {
    const btns  = document.querySelectorAll('.cat-filter-btn');
    const items = document.querySelectorAll('.featured-prod-item');
    const noRes = document.getElementById('noFilterResults');

    btns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            // Update active button
            btns.forEach(function (b) {
                b.classList.remove('active', 'btn-dark', 'btn-secondary');
                b.classList.add('btn-outline-secondary');
            });
            this.classList.remove('btn-outline-secondary');
            this.classList.add('active', 'btn-dark');

            var selected = this.getAttribute('data-cat');
            var visible  = 0;

            items.forEach(function (item) {
                if (selected === 'all' || item.getAttribute('data-cat') === selected) {
                    item.style.display = '';
                    visible++;
                } else {
                    item.style.display = 'none';
                }
            });

            if (noRes) noRes.classList.toggle('d-none', visible > 0);
        });
    });
});
</script>

<!-- LATEST PRODUCTS -->
<section class="section-products py-5">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">New <span>Arrivals</span></h2>
            <a href="categories.php" class="section-link">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="row g-3">
            <?php foreach ($latestProducts as $prod): ?>
            <div class="col-lg-3 col-md-6 col-6">
                <div class="product-card">
                    <button class="wishlist-btn" data-id="<?= $prod['id'] ?>"><i class="far fa-heart"></i></button>
                    <span class="badge-new">NEW</span>
                    <a href="product.php?id=<?= $prod['id'] ?>" class="product-img-link">
                        <div class="product-img-wrap">
                            <?php if (!empty($prod['image']) && file_exists(__DIR__ . '/' . $prod['image'])): ?>
                                <img src="<?= htmlspecialchars($prod['image']) ?>" alt="<?= htmlspecialchars($prod['name']) ?>" style="width:100%;height:100%;object-fit:cover">
                            <?php else: ?>
                                <div class="product-img-placeholder"><?= strtoupper(substr($prod['name'],0,1)) ?></div>
                            <?php endif; ?>
                        </div>
                    </a>
                    <div class="product-info">
                        <div class="product-cat-badge"><?= htmlspecialchars($prod['cat_name']) ?></div>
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
                                <i class="fas fa-bolt me-1"></i>Buy Now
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
    </div>
</section>

<?php require_once 'footer.php'; ?>
