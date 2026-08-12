<?php
// header.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'database.php';

// Get cart count
$cartCount = 0;
if (isset($_SESSION['user_id'])) {
    $db = getDB();
    $uid = intval($_SESSION['user_id']);
    $r = $db->query("SELECT SUM(quantity) as total FROM cart WHERE user_id=$uid");
    $row = $r->fetch_assoc();
    $cartCount = $row['total'] ?? 0;
} elseif (isset($_SESSION['session_id'])) {
    $db = getDB();
    $sid = $db->real_escape_string($_SESSION['session_id']);
    $r = $db->query("SELECT SUM(quantity) as total FROM cart WHERE session_id='$sid'");
    $row = $r->fetch_assoc();
    $cartCount = $row['total'] ?? 0;
}

// Get categories
$db = getDB();
$catResult = $db->query("SELECT * FROM categories ORDER BY name");
$categories = [];
while ($navCat = $catResult->fetch_assoc()) $categories[] = $navCat;

$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <!-- ✅ VIEWPORT META: essential for responsive design -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - Sajilo Bazar' : "Sajilo Bazar - Nepal's Online Shopping Hub" ?></title>
    <meta name="description" content="Shop online in Nepal - Electronics, Fashion, Mobile Phones, Home Appliances & more at best prices.">
    <meta name="theme-color" content="#f57224">

    <!-- Open Graph / Social sharing -->
    <meta property="og:title" content="Sajilo Bazar - Nepal's Online Shopping Hub">
    <meta property="og:description" content="Shop electronics, fashion, mobiles & more at best prices.">
    <meta property="og:type" content="website">

    <!-- Bootstrap 5.3 — responsive grid, flex utilities, components -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;1,9..40,300&display=swap" rel="stylesheet">
    <!-- Custom Responsive CSS -->
    <link href="style.css" rel="stylesheet">
</head>
<body>

<!-- ============================================================
     STICKY RESPONSIVE NAVBAR
     - Desktop (lg+):  Logo | Search | Nav Links | Icons
     - Tablet  (md):   Logo | Search | Icons | Hamburger
     - Mobile  (xs-sm): Logo | Icons | Hamburger → collapsible menu
     ============================================================ -->
<nav class="navbar navbar-expand-lg sticky-top main-navbar" id="mainNavbar">
    <div class="container-fluid px-3 px-lg-4 d-flex align-items-center gap-2">

        <!-- LOGO -->
        <a class="navbar-brand logo-brand me-0 me-lg-3" href="index.php">
            <span class="logo-icon"><i class="fas fa-shopping-bag"></i></span>
            <span class="logo-text">Sajilo<span class="logo-accent"> Bazar</span></span>
        </a>

        <!-- SEARCH BAR — visible on md+ (hidden on xs/sm, shown in collapse) -->
        <form class="search-form d-none d-md-flex flex-grow-1 mx-2 mx-lg-4" action="search.php" method="GET">
            <div class="search-wrapper">
                <select class="search-cat-select" name="cat" aria-label="Filter by category">
                    <option value="">All</option>
                    <?php foreach ($categories as $navCat): ?>
                    <option value="<?= $navCat['id'] ?>"
                        <?= isset($_GET['cat']) && $_GET['cat']==$navCat['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($navCat['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="q" class="search-input"
                    placeholder="Search products, brands..."
                    value="<?= htmlspecialchars($_GET['q'] ?? '') ?>"
                    aria-label="Search">
                <button type="submit" class="search-btn" aria-label="Search"><i class="fas fa-search"></i></button>
            </div>
        </form>

        <!-- RIGHT ICONS (always visible) -->
        <div class="d-flex align-items-center nav-right-icons gap-1 gap-sm-2 ms-auto ms-md-0">

            <?php if (isset($_SESSION['user_id'])): ?>
            <div class="dropdown">
                <a href="#" class="nav-icon-btn dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fas fa-user-circle fa-lg"></i>
                    <span class="d-none d-xl-inline ms-1"><?= htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]) ?></span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end user-dropdown shadow">
                    <li class="dropdown-header">
                        <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong>
                        <div class="text-muted small"><?= htmlspecialchars($_SESSION['user_email']) ?></div>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2 text-primary"></i>My Profile</a></li>
                    <li><a class="dropdown-item" href="orders.php"><i class="fas fa-box me-2 text-success"></i>My Orders</a></li>
                    <li><a class="dropdown-item" href="wishlist.php"><i class="fas fa-heart me-2 text-danger"></i>Wishlist</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                </ul>
            </div>
            <?php else: ?>
            <a href="login.php" class="nav-icon-btn" title="Login">
                <i class="fas fa-user fa-lg"></i>
                <span class="d-none d-xl-inline ms-1">Login</span>
            </a>
            <a href="register.php" class="btn btn-register d-none d-lg-flex">Register</a>
            <?php endif; ?>

            <!-- CART -->
            <a href="cart.php" class="nav-icon-btn cart-icon-btn" title="Cart">
                <i class="fas fa-shopping-cart fa-lg"></i>
                <span class="cart-badge" id="cartBadge"><?= $cartCount ?></span>
            </a>

            <!-- HAMBURGER — visible below lg -->
            <button class="navbar-toggler ms-1" type="button"
                    data-bs-toggle="collapse" data-bs-target="#navMenu"
                    aria-controls="navMenu" aria-expanded="false" aria-label="Toggle navigation">
                <i class="fas fa-bars"></i>
            </button>
        </div>

        <!-- COLLAPSIBLE NAV (hamburger menu on mobile/tablet) -->
        <div class="collapse navbar-collapse" id="navMenu">

            <!-- Mobile-only search (xs/sm — md+ has search in header row) -->
            <form class="d-md-none mt-3 mb-2" action="search.php" method="GET">
                <div class="input-group">
                    <input type="text" name="q" class="form-control"
                           placeholder="Search products..."
                           value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
                    <button class="btn btn-warning" type="submit"><i class="fas fa-search"></i></button>
                </div>
            </form>

            <ul class="navbar-nav ms-auto mb-2 mb-lg-0 nav-main-links">
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage=='index.php'?'active':'' ?>" href="index.php">
                        <i class="fas fa-home me-1"></i><span class="d-lg-none">Home</span>
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        <i class="fas fa-th-large me-1"></i>Categories
                    </a>
                    <ul class="dropdown-menu mega-dropdown shadow">
                        <?php foreach ($categories as $navCat): ?>
                        <li>
                            <a class="dropdown-item" href="category.php?slug=<?= $navCat['slug'] ?>">
                                <i class="fas <?= $navCat['icon'] ?? 'fa-tag' ?> me-2 text-primary"></i>
                                <?= htmlspecialchars($navCat['name']) ?>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage=='contact.php'?'active':'' ?>" href="contact.php">
                        <i class="fas fa-envelope me-1"></i>Contact
                    </a>
                </li>
                <!-- Register link visible in mobile menu -->
                <?php if (!isset($_SESSION['user_id'])): ?>
                <li class="nav-item d-lg-none">
                    <a class="nav-link" href="register.php">
                        <i class="fas fa-user-plus me-1"></i>Register
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </div>

    </div>
</nav>
