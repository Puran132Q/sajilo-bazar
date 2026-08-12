<?php
// wishlist.php
$pageTitle = 'My Wishlist';
require_once 'header.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=wishlist.php'); exit;
}

$db  = getDB();
$uid = intval($_SESSION['user_id']);

$wishItems = [];
$r = $db->query("
    SELECT w.id as wish_id, w.added_at, p.*, c.name as cat_name
    FROM wishlist w
    JOIN products p ON w.product_id = p.id
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE w.user_id = $uid
    ORDER BY w.added_at DESC
");
while ($row = $r->fetch_assoc()) $wishItems[] = $row;

function renderStars($r) {
    $f=floor($r);$h=($r-$f)>=.5?1:0;$e=5-$f-$h;
    $s='<span class="stars">';for($i=0;$i<$f;$i++)$s.='<i class="fas fa-star"></i>';if($h)$s.='<i class="fas fa-star-half-alt"></i>';for($i=0;$i<$e;$i++)$s.='<i class="far fa-star"></i>';return $s.'</span>';
}
?>

<div class="page-hero">
    <div class="container">
        <h1 class="h3 fw-bold mb-1"><i class="fas fa-heart me-2"></i>My Wishlist</h1>
    </div>
</div>

<div class="container py-4">
    <div class="row g-4">
        <!-- Sidebar -->
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm" style="border-radius:14px">
                <div class="list-group list-group-flush" style="border-radius:14px;overflow:hidden">
                    <a href="profile.php" class="list-group-item list-group-item-action"><i class="fas fa-user me-2 text-primary"></i>My Profile</a>
                    <a href="orders.php" class="list-group-item list-group-item-action"><i class="fas fa-box me-2 text-primary"></i>My Orders</a>
                    <a href="wishlist.php" class="list-group-item list-group-item-action active" style="background:var(--primary);border-color:transparent"><i class="fas fa-heart me-2"></i>Wishlist</a>
                    <a href="logout.php" class="list-group-item list-group-item-action text-danger"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
                </div>
            </div>
        </div>

        <!-- Wishlist Grid -->
        <div class="col-lg-9">
            <?php if (empty($wishItems)): ?>
            <div class="empty-state">
                <i class="fas fa-heart d-block" style="color:#ffd0d0"></i>
                <h4>Your wishlist is empty</h4>
                <p class="text-muted">Save items you love and find them here anytime.</p>
                <a href="index.php" class="btn btn-primary mt-2" style="background:var(--primary);border:none;border-radius:10px"><i class="fas fa-store me-2"></i>Discover Products</a>
            </div>
            <?php else: ?>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="mb-0 fw-bold"><?= count($wishItems) ?> saved item<?= count($wishItems)!=1?'s':'' ?></h6>
            </div>
            <div class="row g-3">
                <?php foreach ($wishItems as $item): ?>
                <div class="col-md-6 col-lg-4" id="wish_item_<?= $item['id'] ?>">
                    <div class="product-card position-relative">
                        <button class="wishlist-btn active" data-id="<?= $item['id'] ?>" title="Remove from wishlist">
                            <i class="fas fa-heart"></i>
                        </button>
                        <a href="product.php?id=<?= $item['id'] ?>" class="product-img-link">
                            <div class="product-img-wrap">
                                <?php if (!empty($item['image']) && file_exists(__DIR__ . '/' . $item['image'])): ?>
                                    <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" style="width:100%;height:100%;object-fit:cover;">
                                <?php else: ?>
                                    <div class="product-img-placeholder"><?= strtoupper(substr($item['name'],0,1)) ?></div>
                                <?php endif; ?>
                            </div>
                        </a>
                        <div class="product-info">
                            <span class="product-cat"><?= htmlspecialchars($item['cat_name'] ?? '') ?></span>
                            <a href="product.php?id=<?= $item['id'] ?>" class="product-name"><?= htmlspecialchars($item['name']) ?></a>
                            <div class="product-rating"><?= renderStars($item['rating']) ?><span class="review-count">(<?= $item['reviews_count'] ?>)</span></div>
                            <div class="product-price-row">
                                <span class="price-sale">Rs. <?= number_format($item['price']) ?></span>
                            </div>
                            <div class="product-actions">
                                <button class="btn-add-cart" onclick="addToCart(<?= $item['id'] ?>, this)">
                                    <i class="fas fa-cart-plus me-1"></i>Add to Cart
                                </button>
                                <a href="product.php?id=<?= $item['id'] ?>" class="btn-view"><i class="fas fa-eye"></i></a>
                            </div>
                            <div class="mt-2 text-muted" style="font-size:11px">
                                <i class="fas fa-clock me-1"></i>Saved <?= date('M j', strtotime($item['added_at'])) ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>
