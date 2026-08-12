<?php
// product.php
require_once 'database.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$db = getDB();
$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location: index.php'); exit; }

$r    = $db->query("SELECT p.*, c.name as cat_name, c.slug as cat_slug FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE p.id=$id LIMIT 1");
$prod = $r->fetch_assoc();
if (!$prod) { header('Location: index.php'); exit; }

$pageTitle = $prod['name'];
$uid = intval($_SESSION['user_id'] ?? 0);

// Handle review submission
$reviewMsg = $reviewErr = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!$uid) {
        $reviewErr = 'Please login to submit a review.';
    } else {
        $rating  = intval($_POST['review_rating'] ?? 0);
        $title   = trim($_POST['review_title'] ?? '');
        $review  = trim($_POST['review_text'] ?? '');
        if ($rating < 1 || $rating > 5) {
            $reviewErr = 'Please select a rating between 1 and 5 stars.';
        } else {
            $stmt = $db->prepare("INSERT INTO product_reviews (product_id, user_id, rating, title, review) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE rating=VALUES(rating), title=VALUES(title), review=VALUES(review), created_at=NOW()");
            $stmt->bind_param('iiiss', $id, $uid, $rating, $title, $review);
            if ($stmt->execute()) {
                // Recalculate product rating
                $avg = $db->query("SELECT AVG(rating) as avg, COUNT(*) as cnt FROM product_reviews WHERE product_id=$id")->fetch_assoc();
                $db->query("UPDATE products SET rating=".round($avg['avg'],1).", reviews_count=".$avg['cnt']." WHERE id=$id");
                $reviewMsg = 'Your review has been submitted. Thank you!';
            } else {
                $reviewErr = 'Could not submit review. Please try again.';
            }
        }
    }
}

// Reload product after possible rating update
$r    = $db->query("SELECT p.*, c.name as cat_name, c.slug as cat_slug FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE p.id=$id LIMIT 1");
$prod = $r->fetch_assoc();

// Fetch reviews
$reviews = [];
$rv = $db->query("SELECT pr.*, u.name as reviewer FROM product_reviews pr JOIN users u ON pr.user_id=u.id WHERE pr.product_id=$id ORDER BY pr.created_at DESC LIMIT 20");
while ($row = $rv->fetch_assoc()) $reviews[] = $row;

// Has user already reviewed?
$userReview = null;
if ($uid) {
    $userReview = $db->query("SELECT * FROM product_reviews WHERE user_id=$uid AND product_id=$id LIMIT 1")->fetch_assoc();
}

// Related products
$relatedResult = $db->query("SELECT * FROM products WHERE category_id={$prod['category_id']} AND id != $id LIMIT 4");
$related = [];
while ($rr = $relatedResult->fetch_assoc()) $related[] = $rr;

function renderStars($rating, $interactive=false, $name='') {
    if ($interactive) {
        $h = '<span class="star-rating-input">';
        for ($i=5; $i>=1; $i--) {
            $h .= "<input type='radio' id='star{$i}_{$name}' name='$name' value='$i'><label for='star{$i}_{$name}'><i class='fas fa-star'></i></label>";
        }
        return $h . '</span>';
    }
    $full=floor($rating); $half=($rating-$full)>=0.5?1:0; $empty=5-$full-$half;
    $h='<span class="stars">'; for($i=0;$i<$full;$i++) $h.='<i class="fas fa-star"></i>'; if($half) $h.='<i class="fas fa-star-half-alt"></i>'; for($i=0;$i<$empty;$i++) $h.='<i class="far fa-star"></i>'; $h.='</span>'; return $h;
}

require_once 'header.php';
?>
<style>
.star-rating-input { display:flex; flex-direction:row-reverse; gap:4px; }
.star-rating-input input { display:none; }
.star-rating-input label { cursor:pointer; color:#ddd; font-size:24px; transition:color .2s; }
.star-rating-input input:checked ~ label,
.star-rating-input label:hover,
.star-rating-input label:hover ~ label { color:#f57224; }
.review-card { border:1px solid #f0f0f0; border-radius:12px; padding:16px; margin-bottom:12px; background:#fff; }
.btn-buy-now-lg { background:linear-gradient(135deg,#f57224,#e04e0a); color:#fff; border:none; border-radius:10px; padding:10px 24px; font-weight:700; font-size:15px; cursor:pointer; display:inline-flex; align-items:center; gap:8px; text-decoration:none; transition:all .2s; }
.btn-buy-now-lg:hover { background:linear-gradient(135deg,#e04e0a,#c03d00); color:#fff; transform:translateY(-1px); }
</style>

<div class="page-hero py-3">
    <div class="container">
    </div>
</div>

<div class="container py-4">
    <div class="row g-4">
        <!-- Product Image -->
        <div class="col-md-5">
            <div class="card border-0 shadow-sm p-4" style="border-radius:16px">
                <div style="aspect-ratio:1;background:linear-gradient(135deg,#f5f5f5,#ebebeb);border-radius:12px;display:flex;align-items:center;justify-content:center;overflow:hidden">
                    <?php if (!empty($prod['image']) && file_exists(__DIR__ . '/' . $prod['image'])): ?>
                        <img src="<?= htmlspecialchars($prod['image']) ?>" alt="<?= htmlspecialchars($prod['name']) ?>" style="width:100%;height:100%;object-fit:contain;padding:10px">
                    <?php else: ?>
                        <div style="width:140px;height:140px;background:var(--primary);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:60px;font-weight:800;color:#fff;font-family:'Syne',sans-serif;box-shadow:0 12px 40px rgba(245,114,36,.35)">
                            <?= strtoupper(substr($prod['name'],0,1)) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Product Details -->
        <div class="col-md-7">
            <span class="badge mb-2" style="background:var(--primary-light);color:var(--primary);font-size:12px"><?= htmlspecialchars($prod['cat_name']) ?></span>
            <h1 class="h3 fw-bold mb-3" style="font-family:'Syne',sans-serif"><?= htmlspecialchars($prod['name']) ?></h1>
            <div class="d-flex align-items-center gap-3 mb-3">
                <?= renderStars($prod['rating']) ?>
                <span class="text-muted"><?= number_format($prod['reviews_count']) ?> reviews</span>
                <span class="<?= $prod['stock'] > 0 ? 'text-success' : 'text-danger' ?> fw-bold">
                    <i class="fas fa-<?= $prod['stock'] > 0 ? 'check-circle' : 'times-circle' ?> me-1"></i>
                    <?= $prod['stock'] > 0 ? 'In Stock ('.$prod['stock'].' left)' : 'Out of Stock' ?>
                </span>
            </div>

            <div class="mb-4 p-3 rounded" style="background:var(--primary-light);border-radius:12px !important">
                <?php if (!empty($prod['sale_price'])): ?>
                <span class="d-block" style="font-size:32px;font-weight:800;color:var(--primary);font-family:'Syne',sans-serif">Rs. <?= number_format($prod['sale_price']) ?></span>
                <span class="text-muted text-decoration-line-through" style="font-size:16px">Rs. <?= number_format($prod['price']) ?></span>
                <span class="badge bg-danger ms-2"><?= round((($prod['price']-$prod['sale_price'])/$prod['price'])*100) ?>% OFF</span>
                <?php else: ?>
                <span class="d-block" style="font-size:32px;font-weight:800;color:var(--primary);font-family:'Syne',sans-serif">Rs. <?= number_format($prod['price']) ?></span>
                <?php endif; ?>
            </div>

            <?php if ($prod['description']): ?>
            <p class="text-muted mb-4"><?= nl2br(htmlspecialchars($prod['description'])) ?></p>
            <?php endif; ?>

            <?php if ($prod['stock'] > 0): ?>
            <div class="d-flex gap-2 flex-wrap mb-4">
                <button class="btn btn-outline-dark px-4 py-2 fw-bold" style="border-radius:10px;font-size:15px" onclick="addToCart(<?= $prod['id'] ?>, this)">
                    <i class="fas fa-cart-plus me-2"></i>Add to Cart
                </button>
                <a href="checkout.php?buy_now=<?= $prod['id'] ?>" class="btn-buy-now-lg">
                    <i class="fas fa-bolt"></i>Buy Now
                </a>
                <button class="btn btn-outline-danger px-4 py-2 fw-bold wishlist-btn" data-id="<?= $prod['id'] ?>" style="border-radius:10px;font-size:15px">
                    <i class="far fa-heart me-2"></i>Wishlist
                </button>
            </div>
            <?php else: ?>
            <div class="d-flex gap-2 flex-wrap mb-4">
                <button class="btn btn-outline-danger px-4 py-2 fw-bold wishlist-btn" data-id="<?= $prod['id'] ?>" style="border-radius:10px;font-size:15px">
                    <i class="far fa-heart me-2"></i>Wishlist
                </button>
            </div>
            <?php endif; ?>

            <!-- Trust badges -->
            <div class="row g-2 mt-2">
                <div class="col-4 text-center p-2 rounded" style="background:#f8f9fa">
                    <i class="fas fa-shipping-fast text-primary mb-1 d-block"></i>
                    <span style="font-size:11px;font-weight:600">Fast Delivery</span>
                </div>
                <div class="col-4 text-center p-2 rounded" style="background:#f8f9fa">
                    <i class="fas fa-shield-alt text-success mb-1 d-block"></i>
                    <span style="font-size:11px;font-weight:600">Genuine Product</span>
                </div>
                <div class="col-4 text-center p-2 rounded" style="background:#f8f9fa">
                    <i class="fas fa-undo text-warning mb-1 d-block"></i>
                    <span style="font-size:11px;font-weight:600">Easy Returns</span>
                </div>
            </div>
        </div>
    </div>

    <!-- ===== REVIEWS SECTION ===== -->
    <div class="mt-5">
        <h4 class="fw-bold mb-4" style="font-family:'Syne',sans-serif">
            <i class="fas fa-star me-2" style="color:var(--primary)"></i>
            Customer Reviews
            <span class="badge ms-2" style="background:var(--primary);font-size:14px"><?= $prod['reviews_count'] ?></span>
        </h4>

        <div class="row g-4">
            <!-- Rating Summary -->
            <div class="col-md-3">
                <div class="card border-0 shadow-sm text-center p-4" style="border-radius:16px">
                    <div style="font-size:56px;font-weight:800;color:var(--primary);font-family:'Syne',sans-serif;line-height:1"><?= number_format($prod['rating'],1) ?></div>
                    <div class="my-2" style="color:#f57224;font-size:20px">
                        <?= renderStars($prod['rating']) ?>
                    </div>
                    <div class="text-muted small"><?= $prod['reviews_count'] ?> reviews</div>
                </div>
            </div>

            <!-- Write Review -->
            <div class="col-md-9">
                <?php if ($reviewMsg): ?>
                <div class="alert alert-success mb-3" style="border-radius:12px"><i class="fas fa-check-circle me-2"></i><?= $reviewMsg ?></div>
                <?php endif; ?>
                <?php if ($reviewErr): ?>
                <div class="alert alert-danger mb-3" style="border-radius:12px"><i class="fas fa-exclamation-circle me-2"></i><?= $reviewErr ?></div>
                <?php endif; ?>

                <?php if ($uid): ?>
                <div class="card border-0 shadow-sm mb-4" style="border-radius:16px">
                    <div class="card-body p-4">
                        <h6 class="fw-bold mb-3"><?= $userReview ? '✏️ Edit Your Review' : '✍️ Write a Review' ?></h6>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label fw-bold small">Your Rating *</label><br>
                                <?= renderStars(0, true, 'review_rating') ?>
                            </div>
                            <div class="mb-3">
                                <input type="text" name="review_title" class="form-control" placeholder="Review title (optional)" value="<?= htmlspecialchars($userReview['title'] ?? '') ?>">
                            </div>
                            <div class="mb-3">
                                <textarea name="review_text" class="form-control" rows="3" placeholder="Share your experience with this product..."><?= htmlspecialchars($userReview['review'] ?? '') ?></textarea>
                            </div>
                            <button type="submit" name="submit_review" class="btn fw-bold" style="background:var(--primary);color:#fff;border-radius:10px">
                                <i class="fas fa-paper-plane me-2"></i>Submit Review
                            </button>
                        </form>
                    </div>
                </div>
                <?php else: ?>
                <div class="alert alert-info mb-4" style="border-radius:12px">
                    <i class="fas fa-info-circle me-2"></i>
                    <a href="login.php" style="color:var(--primary);font-weight:700">Login</a> to write a review.
                </div>
                <?php endif; ?>

                <!-- Reviews List -->
                <?php if (empty($reviews)): ?>
                <div class="text-muted text-center py-4">
                    <i class="fas fa-comment-slash fa-2x mb-2 d-block"></i>
                    No reviews yet. Be the first to review!
                </div>
                <?php else: ?>
                <?php foreach ($reviews as $rev): ?>
                <div class="review-card">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <span class="fw-bold"><?= htmlspecialchars($rev['reviewer']) ?></span>
                            <span class="ms-2" style="color:#f57224"><?= renderStars($rev['rating']) ?></span>
                        </div>
                        <span class="text-muted small"><?= date('M j, Y', strtotime($rev['created_at'])) ?></span>
                    </div>
                    <?php if ($rev['title']): ?>
                    <div class="fw-bold small mb-1"><?= htmlspecialchars($rev['title']) ?></div>
                    <?php endif; ?>
                    <?php if ($rev['review']): ?>
                    <p class="mb-0 text-muted small"><?= nl2br(htmlspecialchars($rev['review'])) ?></p>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Related Products -->
    <?php if ($related): ?>
    <div class="mt-5">
        <h4 class="fw-bold mb-3" style="font-family:'Syne',sans-serif">Related Products</h4>
        <div class="row g-3">
            <?php foreach ($related as $rp): ?>
            <div class="col-lg-3 col-md-6 col-6">
                <div class="product-card">
                    <a href="product.php?id=<?= $rp['id'] ?>" class="product-img-link">
                        <div class="product-img-wrap">
                            <?php if (!empty($rp['image']) && file_exists(__DIR__ . '/' . $rp['image'])): ?>
                                <img src="<?= htmlspecialchars($rp['image']) ?>" alt="<?= htmlspecialchars($rp['name']) ?>" style="width:100%;height:100%;object-fit:cover;">
                            <?php else: ?>
                                <div class="product-img-placeholder"><?= substr($rp['name'],0,1) ?></div>
                            <?php endif; ?>
                        </div>
                    </a>
                    <div class="product-info">
                        <a href="product.php?id=<?= $rp['id'] ?>" class="product-name"><?= htmlspecialchars($rp['name']) ?></a>
                        <div class="product-price-row">
                            <span class="price-sale">Rs. <?= number_format($rp['price']) ?></span>
                        </div>
                        <div class="product-actions">
                            <button class="btn-add-cart" onclick="addToCart(<?= $rp['id'] ?>, this)"><i class="fas fa-cart-plus me-1"></i>Cart</button>
                            <a href="checkout.php?buy_now=<?= $rp['id'] ?>" class="btn-buy-now"><i class="fas fa-bolt me-1"></i>Buy</a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once 'footer.php'; ?>
