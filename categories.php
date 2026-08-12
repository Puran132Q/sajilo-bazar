<?php
// categories.php - All Categories Page
$pageTitle = 'All Categories';
require_once 'header.php';

// FIX: Single query gets all product counts — no more N+1 queries
$db2 = getDB();
$countMap = [];
$cr2 = $db2->query("SELECT category_id, COUNT(*) as cnt FROM products GROUP BY category_id");
while ($row = $cr2->fetch_assoc()) {
    $countMap[$row['category_id']] = (int)$row['cnt'];
}
?>

<div class="page-hero">
    <div class="container">
        <h1 class="h3 fw-bold mb-1"><i class="fas fa-th-large me-2"></i>All Categories</h1>
    </div>
</div>

<div class="container py-5">
    <?php if (empty($categories)): ?>
        <div class="empty-state">
            <i class="fas fa-th-large d-block"></i>
            <h4>No categories found</h4>
            <a href="index.php" class="btn btn-primary mt-2" style="background:var(--primary);border:none;border-radius:10px">Go Home</a>
        </div>
    <?php else: ?>
    <div class="row g-4">
        <?php
        $catColors = ['#F57C00','#7B1FA2','#C62828','#1565C0','#2E7D32','#00838F','#AD1457'];
        foreach ($categories as $i => $cat):
            $color = $catColors[$i % count($catColors)];
            $cnt = $countMap[$cat['id']] ?? 0;
        ?>
        <div class="col-lg-3 col-md-4 col-6">
            <a href="category.php?slug=<?= htmlspecialchars($cat['slug']) ?>" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100 text-center p-4 category-all-card" style="border-radius:16px;transition:all .2s;cursor:pointer">
                    <div class="mx-auto mb-3 d-flex align-items-center justify-content-center" style="width:72px;height:72px;border-radius:18px;background:<?= $color ?>18">
                        <i class="fas <?= htmlspecialchars($cat['icon'] ?? 'fa-tag') ?> fa-2x" style="color:<?= $color ?>"></i>
                    </div>
                    <h6 class="fw-bold mb-1" style="color:#1a1a1a"><?= htmlspecialchars($cat['name']) ?></h6>
                    <p class="mb-0 text-muted" style="font-size:13px"><?= $cnt ?> product<?= $cnt!=1?'s':'' ?></p>
                    <div class="mt-3">
                        <span class="btn btn-sm fw-bold px-3" style="background:<?= $color ?>;color:#fff;border-radius:8px;font-size:12px">
                            Browse <i class="fas fa-arrow-right ms-1"></i>
                        </span>
                    </div>
                </div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<style>
.category-all-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 32px rgba(0,0,0,0.12) !important;
}
</style>

<?php require_once 'footer.php'; ?>
