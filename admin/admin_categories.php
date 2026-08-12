<?php
// admin/admin_categories.php — Category Management
session_start();
require_once '../database.php';
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../login.php'); exit;
}

$db = getDB();
$success = $error = '';

// Add category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $name = trim($_POST['name'] ?? '');
        $icon = trim($_POST['icon'] ?? 'fa-tag');
        $desc = trim($_POST['description'] ?? '');
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $name));
        if (!$name) {
            $error = 'Category name is required.';
        } else {
            $stmt = $db->prepare("INSERT INTO categories (name, slug, icon, description) VALUES (?,?,?,?)");
            $stmt->bind_param('ssss', $name, $slug, $icon, $desc);
            $success = $stmt->execute() ? "Category \"$name\" added!" : ('Error: ' . $db->error);
        }
    } elseif ($_POST['action'] === 'delete') {
        $cid = intval($_POST['cat_id']);
        // Move products to uncategorized
        $db->query("UPDATE products SET category_id=NULL WHERE category_id=$cid");
        $db->query("DELETE FROM categories WHERE id=$cid");
        $success = 'Category deleted.';
    }
}

$categories = [];
$r = $db->query("SELECT c.*, COUNT(p.id) as product_count FROM categories c LEFT JOIN products p ON p.category_id=c.id GROUP BY c.id ORDER BY c.name");
while ($row = $r->fetch_assoc()) $categories[] = $row;

$sidebarStyle = '
    :root{--primary:#f57224;--secondary:#1a1a2e}
    body{font-family:\'DM Sans\',sans-serif;background:#f4f6fa}
    .admin-sidebar{width:240px;background:var(--secondary);min-height:100vh;position:fixed;top:0;left:0;z-index:100}
    .admin-logo{padding:20px;border-bottom:1px solid rgba(255,255,255,.1);color:#fff;font-family:\'Syne\',sans-serif;font-size:18px;font-weight:800;display:flex;align-items:center;gap:10px}
    .admin-logo i{color:var(--primary)}
    .admin-nav{padding:16px 0}
    .admin-nav a{display:flex;align-items:center;gap:10px;padding:11px 20px;color:rgba(255,255,255,.7);font-size:14px;text-decoration:none;transition:all .2s;border-left:3px solid transparent}
    .admin-nav a:hover,.admin-nav a.active{color:#fff;background:rgba(255,255,255,.07);border-left-color:var(--primary)}
    .admin-content{margin-left:240px;padding:28px}
    .card{border:none;border-radius:14px;box-shadow:0 2px 16px rgba(0,0,0,.06)}
    .card-header{background:#fff;border-bottom:1px solid #f0f0f0;font-weight:700;font-family:\'Syne\',sans-serif}
    .form-control:focus,.form-select:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(245,114,36,.15)}
';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Categories – Sajilo Bazar Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <style><?= $sidebarStyle ?></style>
</head>
<body>
<div class="admin-sidebar" style="display:flex;flex-direction:column;height:100vh;overflow:hidden">
    <div class="admin-logo"><i class="fas fa-shopping-bag"></i>Sajilo Bazar</div>
    <nav class="admin-nav" style="flex:1;overflow-y:auto">
        <a href="index.php"><i class="fas fa-tachometer-alt"></i>Dashboard</a>
        <a href="add_product.php"><i class="fas fa-box"></i>Products</a>
        <a href="orders.php"><i class="fas fa-receipt"></i>Orders</a>
        <a href="users.php"><i class="fas fa-users"></i>Customers</a>
        <a href="admin_categories.php" class="active"><i class="fas fa-th-large"></i>Categories</a>
        <a href="reports.php"><i class="fas fa-chart-bar"></i>Reports</a>
        <a href="settings.php"><i class="fas fa-cog"></i>Settings</a>
    </nav>
    <div style="padding:14px 16px;border-top:1px solid rgba(255,255,255,.1)">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px">
            <div style="width:36px;height:36px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:14px;color:#fff;flex-shrink:0">
                <?= strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 1)) ?>
            </div>
            <div style="overflow:hidden">
                <div style="color:#fff;font-size:13px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:140px"><?= htmlspecialchars($_SESSION['user_name'] ?? 'Admin') ?></div>
                <div style="color:rgba(255,255,255,.4);font-size:11px">Administrator</div>
            </div>
        </div>
        <a href="../logout.php" style="display:flex;align-items:center;gap:8px;padding:9px 14px;border-radius:8px;background:rgba(220,53,69,.15);color:#ff6b6b;text-decoration:none;font-size:13px;font-weight:600;transition:all .2s" onmouseover="this.style.background='rgba(220,53,69,.3)'" onmouseout="this.style.background='rgba(220,53,69,.15)'"><i class="fas fa-sign-out-alt"></i>Logout</a>
    </div>
</div>

<div class="admin-content">
    <h4 class="fw-bold mb-4" style="font-family:'Syne',sans-serif"><i class="fas fa-th-large me-2" style="color:var(--primary)"></i>Category Management</h4>

    <?php if ($success): ?><div class="alert alert-success mb-3"><i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger mb-3"><i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <!-- Add Category -->
    <div class="card mb-4">
        <div class="card-header py-3"><i class="fas fa-plus me-2 text-primary"></i>Add New Category</div>
        <div class="card-body p-4">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">Category Name *</label>
                        <input type="text" name="name" class="form-control" required placeholder="e.g. Electronics">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">FontAwesome Icon Class</label>
                        <input type="text" name="icon" class="form-control" placeholder="fa-laptop" value="fa-tag">
                        <div class="form-text">From <a href="https://fontawesome.com/icons" target="_blank">fontawesome.com/icons</a></div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">Description (optional)</label>
                        <input type="text" name="description" class="form-control" placeholder="Short description">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn fw-bold px-4" style="background:var(--primary);color:#fff;border:none;border-radius:10px">
                            <i class="fas fa-plus me-2"></i>Add Category
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Categories List -->
    <div class="card">
        <div class="card-header py-3"><i class="fas fa-list me-2 text-primary"></i>All Categories (<?= count($categories) ?>)</div>
        <div class="table-responsive">
            <table class="table table-hover mb-0" style="font-size:13px">
                <thead style="background:#f8f9fa">
                    <tr>
                        <th class="px-3 py-3">Icon</th>
                        <th>Name</th>
                        <th>Slug</th>
                        <th>Products</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td class="px-3 py-2">
                            <div style="width:38px;height:38px;background:var(--primary);border-radius:8px;display:flex;align-items:center;justify-content:center">
                                <i class="fas <?= htmlspecialchars($cat['icon'] ?? 'fa-tag') ?> text-white"></i>
                            </div>
                        </td>
                        <td class="py-2 fw-bold"><?= htmlspecialchars($cat['name']) ?></td>
                        <td class="py-2"><code style="font-size:12px"><?= htmlspecialchars($cat['slug']) ?></code></td>
                        <td class="py-2">
                            <a href="../category.php?slug=<?= htmlspecialchars($cat['slug']) ?>" target="_blank" class="badge text-decoration-none" style="background:var(--primary)">
                                <?= $cat['product_count'] ?> products
                            </a>
                        </td>
                        <td class="py-2">
                            <form method="POST" style="display:inline" onsubmit="return confirm('Delete this category? Products will become uncategorized.')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="cat_id" value="<?= $cat['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger" style="border-radius:6px;font-size:11px">
                                    <i class="fas fa-trash me-1"></i>Delete
                                </button>
                            </form>
                            <a href="../category.php?slug=<?= htmlspecialchars($cat['slug']) ?>" target="_blank" class="btn btn-sm btn-outline-primary ms-1" style="border-radius:6px;font-size:11px">
                                <i class="fas fa-eye me-1"></i>View
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($categories)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">No categories yet</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
