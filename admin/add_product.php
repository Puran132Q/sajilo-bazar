<?php
// admin/add_product.php
session_start();
require_once '../database.php';
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../login.php'); exit;
}

$db   = getDB();
$cats = [];
$cr   = $db->query("SELECT * FROM categories ORDER BY name");
while ($c = $cr->fetch_assoc()) $cats[] = $c;

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name      = trim($_POST['name'] ?? '');
    $catId     = intval($_POST['category_id'] ?? 0);
    $desc      = trim($_POST['description'] ?? '');
    $price     = floatval($_POST['price'] ?? 0);
    $salePrice = $_POST['sale_price'] !== '' ? floatval($_POST['sale_price']) : null;
    $stock     = intval($_POST['stock'] ?? 0);
    $featured  = isset($_POST['is_featured']) ? 1 : 0;
    $newArr    = isset($_POST['is_new']) ? 1 : 0;
    $slug      = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $name)) . '-' . time();
    $imagePath = '';

    if (!$name || !$price) {
        $error = 'Name and price are required.';
    } else {
        // Handle image upload if a file was selected
        if (!empty($_FILES['image']['name'])) {
            $uploadDir = '../assets/images/products/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $ext     = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            if (!in_array($ext, $allowed)) {
                $error = 'Only JPG, PNG, WEBP or GIF images allowed.';
            } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                $error = 'Image must be under 5MB.';
            } else {
                $filename  = $slug . '.' . $ext;
                $imagePath = 'assets/images/products/' . $filename;
                if (!move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $filename)) {
                    $error = 'Upload failed — check folder permissions on assets/images/products/';
                    $imagePath = '';
                }
            }
        }

        if (empty($error)) {
            $stmt = $db->prepare("INSERT INTO products (category_id, name, slug, description, price, sale_price, stock, image, is_featured, is_new) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('isssddisii', $catId, $name, $slug, $desc, $price, $salePrice, $stock, $imagePath, $featured, $newArr);
            if ($stmt->execute()) {
                $success = "Product &quot;$name&quot; added successfully!";
            } else {
                $error = 'Database error: ' . $db->error;
            }
        }
    }
}

// List all products
$products = [];
$pr = $db->query("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON p.category_id=c.id ORDER BY p.created_at DESC");
while ($row = $pr->fetch_assoc()) $products[] = $row;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Manage Products – Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root{--primary:#f57224;--secondary:#1a1a2e;--font-head:'Syne',sans-serif;--font-body:'DM Sans',sans-serif}
        body{font-family:var(--font-body);background:#f4f6fa}
        .admin-sidebar{width:240px;background:var(--secondary);height:100vh;position:fixed;top:0;left:0;z-index:100;display:flex;flex-direction:column;overflow:hidden}
        .admin-logo{padding:20px;border-bottom:1px solid rgba(255,255,255,.1);color:#fff;font-family:var(--font-head);font-size:18px;font-weight:800;display:flex;align-items:center;gap:10px}
        .admin-logo i{color:var(--primary)}
        .admin-nav{padding:16px 0;flex:1;overflow-y:auto}
        .admin-nav a{display:flex;align-items:center;gap:10px;padding:11px 20px;color:rgba(255,255,255,.7);font-size:14px;text-decoration:none;transition:all .2s;border-left:3px solid transparent}
        .admin-nav a:hover,.admin-nav a.active{color:#fff;background:rgba(255,255,255,.07);border-left-color:var(--primary)}
        .admin-content{margin-left:240px;padding:28px}
        .card{border:none;border-radius:14px;box-shadow:0 2px 16px rgba(0,0,0,.06)}
        .card-header{background:#fff;border-bottom:1px solid #f0f0f0;font-weight:700;font-family:var(--font-head)}
    </style>
</head>
<body>
<div class="admin-sidebar">
    <div class="admin-logo"><i class="fas fa-shopping-bag"></i>Sajilo Bazar</div>
    <nav class="admin-nav">
        <a href="index.php"><i class="fas fa-tachometer-alt"></i>Dashboard</a>
        <a href="add_product.php" class="active"><i class="fas fa-box"></i>Products</a>
        <a href="orders.php"><i class="fas fa-receipt"></i>Orders</a>
        <a href="users.php"><i class="fas fa-users"></i>Customers</a>
        <a href="admin_categories.php"><i class="fas fa-th-large"></i>Categories</a>
        <a href="reports.php"><i class="fas fa-chart-bar"></i>Reports</a>
        <a href="settings.php"><i class="fas fa-cog"></i>Settings</a>
    </nav>
        <div style="padding:14px 16px;border-top:1px solid rgba(255,255,255,.1)">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px">
            <div style="width:36px;height:36px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:14px;color:#fff;flex-shrink:0">
                <?= strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 1)) ?>
            </div>
            <div style="overflow:hidden">
                <div style="color:#fff;font-size:13px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:140px">
                    <?= htmlspecialchars($_SESSION['user_name'] ?? 'Admin') ?>
                </div>
                <div style="color:rgba(255,255,255,.4);font-size:11px">Administrator</div>
            </div>
        </div>
        <a href="../logout.php"
           style="display:flex;align-items:center;gap:8px;padding:9px 14px;border-radius:8px;background:rgba(220,53,69,.15);color:#ff6b6b;text-decoration:none;font-size:13px;font-weight:600;transition:all .2s"
           onmouseover="this.style.background='rgba(220,53,69,.3)'"
           onmouseout="this.style.background='rgba(220,53,69,.15)'">
            <i class="fas fa-sign-out-alt"></i>Logout
        </a>
    </div>
</div>

<div class="admin-content">
    <h4 class="fw-bold mb-4" style="font-family:'Syne',sans-serif"><i class="fas fa-plus me-2" style="color:var(--primary)"></i>Add New Product</h4>

    <?php if ($success): ?><div class="alert alert-success mb-3"><i class="fas fa-check-circle me-2"></i><?= $success ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger mb-3"><i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <!-- Add Product Form -->
    <div class="card mb-4">
        <div class="card-header py-3">Product Information</div>
        <div class="card-body p-4">
            <form method="POST" enctype="multipart/form-data">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label fw-bold small">Product Name *</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">Category</label>
                        <select name="category_id" class="form-select">
                            <option value="">Select Category</option>
                            <?php foreach ($cats as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold small">Description</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">Price (Rs.) *</label>
                        <input type="number" name="price" class="form-control" step="0.01" min="0" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">Sale Price (Rs.) <span class="text-muted fw-normal">optional</span></label>
                        <input type="number" name="sale_price" class="form-control" step="0.01" min="0" placeholder="Leave blank if no discount">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">Stock Quantity</label>
                        <input type="number" name="stock" class="form-control" min="0" value="0">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">Product Image</label>
                        <input type="file" name="image" id="imageInput" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
                        <div class="form-text">JPG, PNG, WEBP or GIF — max 5MB</div>
                        <div id="imgPreviewWrap" class="mt-2" style="display:none">
                            <img id="imgPreview" src="" alt="Preview"
                                 style="width:100%;max-height:140px;object-fit:contain;border-radius:8px;border:1px solid #eee;padding:4px;background:#fafafa">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_featured" id="featured" checked>
                            <label class="form-check-label fw-bold small" for="featured">Mark as Featured Product</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_new" id="isnew" checked>
                            <label class="form-check-label fw-bold small" for="isnew">Mark as New Arrival</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn fw-bold px-4" style="background:var(--primary);color:#fff;border:none;border-radius:10px">
                            <i class="fas fa-plus me-2"></i>Add Product
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Products List -->
    <div class="card">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <span><i class="fas fa-list me-2 text-primary"></i>All Products (<?= count($products) ?>)</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0" style="font-size:13px">
                <thead style="background:#f8f9fa">
                    <tr><th class="px-3 py-3">Image</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Featured</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $p): ?>
                    <tr>
                        <td class="px-3 py-2">
                            <?php if (!empty($p['image']) && file_exists('../' . $p['image'])): ?>
                                <img src="../<?= htmlspecialchars($p['image']) ?>" alt=""
                                     style="width:48px;height:48px;object-fit:cover;border-radius:8px;border:1px solid #eee">
                            <?php else: ?>
                                <div style="width:48px;height:48px;background:var(--primary);border-radius:8px;display:flex;align-items:center;justify-content:center;font-weight:800;color:#fff;font-size:18px">
                                    <?= strtoupper(substr($p['name'],0,1)) ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="py-2 fw-bold"><?= htmlspecialchars($p['name']) ?></td>
                        <td class="py-2 text-muted"><?= htmlspecialchars($p['cat_name'] ?? '—') ?></td>
                        <td class="py-2">Rs. <?= number_format($p['price']) ?></td>
                        <td class="py-2"><span class="badge <?= $p['stock']<=5?'bg-danger':'bg-success' ?>"><?= $p['stock'] ?></span></td>
                        <td class="py-2"><?= $p['is_featured'] ? '<i class="fas fa-star text-warning"></i>' : '<i class="far fa-star text-muted"></i>' ?></td>
                        <td class="py-2">
                            <a href="edit_product.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-warning" style="border-radius:6px;font-size:11px"><i class="fas fa-edit"></i></a>
                            <a href="../product.php?id=<?= $p['id'] ?>" target="_blank" class="btn btn-sm btn-outline-primary" style="border-radius:6px;font-size:11px"><i class="fas fa-eye"></i></a>
                            <a href="delete_product.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-danger" style="border-radius:6px;font-size:11px" onclick="return confirm('Delete this product?')"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Live image preview before upload
document.getElementById('imageInput').addEventListener('change', function () {
    const file = this.files[0];
    const wrap  = document.getElementById('imgPreviewWrap');
    const img   = document.getElementById('imgPreview');
    if (file) {
        const reader = new FileReader();
        reader.onload = e => { img.src = e.target.result; wrap.style.display = 'block'; };
        reader.readAsDataURL(file);
    } else {
        wrap.style.display = 'none';
        img.src = '';
    }
});
</script>
</body>
</html>
