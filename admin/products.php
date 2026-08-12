<?php
// admin/products.php — Product listing with search, sort, delete
session_start();
require_once '../database.php';
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../login.php'); exit;
}

$db = getDB();

// Handle delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $did = intval($_GET['delete']);
    // Get image path to delete file
    $img = $db->query("SELECT image FROM products WHERE id=$did LIMIT 1")->fetch_assoc();
    if ($img && !empty($img['image'])) {
        $imgFile = __DIR__ . '/../' . $img['image'];
        if (file_exists($imgFile)) @unlink($imgFile);
    }
    $db->query("DELETE FROM products WHERE id=$did");
    header('Location: products.php?msg=deleted'); exit;
}

// Filters
$search = trim($_GET['search'] ?? '');
$catFilter = intval($_GET['cat'] ?? 0);
$sort = $_GET['sort'] ?? 'newest';

$where = [];
if ($search) {
    $esc = $db->real_escape_string($search);
    $where[] = "(p.name LIKE '%$esc%' OR p.description LIKE '%$esc%')";
}
if ($catFilter) $where[] = "p.category_id = $catFilter";
$whereStr = $where ? 'WHERE ' . implode(' AND ', $where) : '';

switch ($sort) {
    case 'name_asc':   $orderBy = 'p.name ASC';         break;
    case 'price_asc':  $orderBy = 'p.price ASC';        break;
    case 'price_desc': $orderBy = 'p.price DESC';       break;
    case 'stock_asc':  $orderBy = 'p.stock ASC';        break;
    default:           $orderBy = 'p.created_at DESC';  break;
}

$products = [];
$r = $db->query("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON p.category_id=c.id $whereStr ORDER BY $orderBy");
while ($row = $r->fetch_assoc()) $products[] = $row;

$cats = [];
$cr = $db->query("SELECT * FROM categories ORDER BY name");
while ($c = $cr->fetch_assoc()) $cats[] = $c;

$totalProducts = count($products);
$lowStock = array_filter($products, fn($p) => $p['stock'] <= 5 && $p['stock'] > 0);
$outOfStock = array_filter($products, fn($p) => $p['stock'] == 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Products – Sajilo Bazar Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <?php require_once 'admin_style.php'; ?>
</head>
<body>

    <?php require_once 'sidebar.php'; ?>
    <div class="admin-content">
        <div class="admin-header">
            <div class="d-flex align-items-center gap-2">
            <button class="sidebar-toggle" onclick="openSidebar()" aria-label="Open menu"><i class="fas fa-bars"></i></button>
            <h5><i class="fas fa-box me-2" style="color:var(--primary)"></i>Products</h5>
        </div>
        <a href="add_product.php" class="btn btn-sm fw-bold" style="background:var(--primary);color:#fff;border:none;border-radius:8px;padding:7px 16px">
            <i class="fas fa-plus me-1"></i>Add Product
        </a>
    </div><!-- /.admin-header -->

        <div class="admin-page-body">

            <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-<?= $_GET['msg']==='deleted'?'warning':'success' ?> alert-dismissible fade show mb-3" role="alert">
                <i class="fas fa-<?= $_GET['msg']==='deleted'?'trash':'check-circle' ?> me-2"></i>
                <?= $_GET['msg']==='deleted' ? 'Product deleted successfully.' : 'Product saved successfully.' ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <!-- Stats row -->
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="d-flex align-items-center gap-3">
                            <div class="stat-icon" style="background:#fff3e0"><i class="fas fa-box" style="color:#f57224"></i></div>
                            <div><div class="fw-bold fs-4"><?= $totalProducts ?></div><div class="text-muted small">Total Products</div></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="d-flex align-items-center gap-3">
                            <div class="stat-icon" style="background:#fff8e1"><i class="fas fa-exclamation-triangle" style="color:#ffc107"></i></div>
                            <div><div class="fw-bold fs-4"><?= count($lowStock) ?></div><div class="text-muted small">Low Stock (≤5)</div></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="d-flex align-items-center gap-3">
                            <div class="stat-icon" style="background:#fce4ec"><i class="fas fa-times-circle" style="color:#e53935"></i></div>
                            <div><div class="fw-bold fs-4"><?= count($outOfStock) ?></div><div class="text-muted small">Out of Stock</div></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="d-flex align-items-center gap-3">
                            <div class="stat-icon" style="background:#e8f5e9"><i class="fas fa-th-large" style="color:#43a047"></i></div>
                            <div><div class="fw-bold fs-4"><?= count($cats) ?></div><div class="text-muted small">Categories</div></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-body p-3">
                    <form method="GET" class="row g-2 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold mb-1">Search</label>
                            <input type="text" name="search" class="form-control form-control-sm" placeholder="Product name or description…" value="<?= htmlspecialchars($search) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold mb-1">Category</label>
                            <select name="cat" class="form-select form-select-sm">
                                <option value="">All Categories</option>
                                <?php foreach ($cats as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= $catFilter==$c['id']?'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold mb-1">Sort By</label>
                            <select name="sort" class="form-select form-select-sm">
                                <option value="newest"    <?= $sort=='newest'    ?'selected':'' ?>>Newest First</option>
                                <option value="name_asc"  <?= $sort=='name_asc'  ?'selected':'' ?>>Name A–Z</option>
                                <option value="price_asc" <?= $sort=='price_asc' ?'selected':'' ?>>Price Low–High</option>
                                <option value="price_desc"<?= $sort=='price_desc'?'selected':'' ?>>Price High–Low</option>
                                <option value="stock_asc" <?= $sort=='stock_asc' ?'selected':'' ?>>Stock Low–High</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex gap-2">
                            <button type="submit" class="btn btn-sm fw-bold w-100" style="background:var(--primary);color:#fff;border:none">
                                <i class="fas fa-search me-1"></i>Filter
                            </button>
                            <a href="products.php" class="btn btn-sm btn-outline-secondary fw-bold"><i class="fas fa-times"></i></a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Products Table -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-list me-2" style="color:var(--primary)"></i>Products (<?= count($products) ?>)</span>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($products)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-box-open fa-3x mb-3 d-block"></i>
                        <p>No products found. <a href="add_product.php">Add your first product</a>.</p>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive desktop-table">
                        <table class="table table-hover mb-0 align-middle" style="font-size:13.5px">
                            <thead style="background:#f8f9fa">
                                <tr>
                                    <th style="width:50px">Image</th>
                                    <th>Product Name</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Stock</th>
                                    <th>Featured</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $prod):
                                    $imgPath = $prod['image'] ?? '';
                                    $imgExists = !empty($imgPath) && file_exists(__DIR__ . '/../' . $imgPath);
                                ?>
                                <tr>
                                    <td>
                                        <?php if ($imgExists): ?>
                                            <img src="../<?= htmlspecialchars($imgPath) ?>" style="width:44px;height:44px;object-fit:cover;border-radius:8px;border:1px solid #eee">
                                        <?php else: ?>
                                            <div style="width:44px;height:44px;border-radius:8px;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:16px">
                                                <?= strtoupper(substr($prod['name'],0,1)) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="fw-bold" style="max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($prod['name']) ?></div>
                                        <div class="text-muted" style="font-size:11px">ID: <?= $prod['id'] ?></div>
                                    </td>
                                    <td><span class="badge" style="background:#f0f0f0;color:#555;font-weight:500"><?= htmlspecialchars($prod['cat_name'] ?? '—') ?></span></td>
                                    <td>
                                        <div class="fw-bold" style="color:var(--primary)">Rs. <?= number_format($prod['price']) ?></div>
                                        <?php if (!empty($prod['sale_price'])): ?>
                                        <div style="font-size:11px;color:#28a745">Sale: Rs. <?= number_format($prod['sale_price']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($prod['stock'] == 0): ?>
                                            <span class="badge bg-danger">Out of Stock</span>
                                        <?php elseif ($prod['stock'] <= 5): ?>
                                            <span class="badge bg-warning text-dark"><?= $prod['stock'] ?> left</span>
                                        <?php else: ?>
                                            <span class="badge bg-success"><?= $prod['stock'] ?> in stock</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($prod['is_featured']): ?>
                                            <span class="badge" style="background:var(--primary)"><i class="fas fa-star me-1"></i>Featured</span>
                                        <?php else: ?>
                                            <span class="text-muted" style="font-size:12px">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <a href="edit_product.php?id=<?= $prod['id'] ?>" class="btn btn-sm btn-outline-primary fw-bold" style="font-size:12px;padding:4px 10px" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="../product.php?id=<?= $prod['id'] ?>" target="_blank" class="btn btn-sm btn-outline-secondary fw-bold" style="font-size:12px;padding:4px 10px" title="View on site">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="products.php?delete=<?= $prod['id'] ?>"
                                               class="btn btn-sm btn-outline-danger fw-bold" style="font-size:12px;padding:4px 10px" title="Delete"
                                               onclick="return confirm('Delete \'<?= addslashes($prod['name']) ?>\'? This cannot be undone.')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

            <!-- Mobile product cards -->
            <div class="mobile-card-list">
                <?php foreach ($products as $p): ?>
                <div class="m-data-card">
                    <div class="m-data-card-header">
                        <span class="fw-bold" style="font-size:14px"><?= htmlspecialchars(mb_strimwidth($p['name'],0,30,'…')) ?></span>
                        <?php if ($p['stock'] == 0): ?>
                            <span class="badge bg-danger">Out of Stock</span>
                        <?php elseif ($p['stock'] <= 5): ?>
                            <span class="badge bg-warning text-dark">Low Stock</span>
                        <?php else: ?>
                            <span class="badge bg-success">In Stock</span>
                        <?php endif; ?>
                    </div>
                    <div class="m-data-card-body">
                        <div>
                            <div class="m-data-label">Category</div>
                            <div class="m-data-value"><?= htmlspecialchars($p['cat_name'] ?? '–') ?></div>
                        </div>
                        <div>
                            <div class="m-data-label">Price</div>
                            <div class="m-data-value" style="color:var(--primary)">Rs. <?= number_format($p['price']) ?></div>
                        </div>
                        <div>
                            <div class="m-data-label">Stock</div>
                            <div class="m-data-value"><?= $p['stock'] ?></div>
                        </div>
                        <div>
                            <div class="m-data-label">Featured</div>
                            <div class="m-data-value"><?= $p['is_featured'] ? '✅' : '–' ?></div>
                        </div>
                    </div>
                    <div class="mt-2 d-flex gap-2">
                        <a href="edit_product.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary flex-grow-1" style="border-radius:8px;font-size:12px">
                            <i class="fas fa-edit me-1"></i>Edit
                        </a>
                        <a href="products.php?delete=<?= $p['id'] ?>" class="btn btn-sm btn-outline-danger" style="border-radius:8px;font-size:12px"
                           onclick="return confirm('Delete this product?')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if (empty($products)): ?>
                <div class="text-center text-muted py-4">No products found</div>
                <?php endif; ?>
            </div>

                    <?php endif; ?>
                </div>
            </div>

        </div><!-- /p-4 -->
    </div><!-- /admin-content -->
</div><!-- /flex -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
