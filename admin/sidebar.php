<?php
// admin/sidebar.php — Shared responsive sidebar for all admin pages
$_cur = basename($_SERVER['PHP_SELF']);
$navItems = [
    ['index.php',            'fa-tachometer-alt', 'Dashboard'],
    ['products.php',         'fa-box',            'Products'],
    ['orders.php',           'fa-receipt',        'Orders'],
    ['users.php',            'fa-users',          'Customers'],
    ['admin_categories.php', 'fa-th-large',       'Categories'],
    ['reports.php',          'fa-chart-bar',      'Reports'],
    ['settings.php',         'fa-cog',            'Settings'],
];
?>

<!-- Mobile overlay (click to close sidebar) -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<!-- SIDEBAR -->
<div class="admin-sidebar" id="adminSidebar">
    <!-- Logo -->
    <div class="admin-logo">
        <i class="fas fa-shopping-bag"></i>
        <span>Sajilo Bazar</span>
    </div>

    <!-- Nav links -->
    <nav class="admin-nav">
        <?php foreach ($navItems as $item):
            $active = ($_cur === $item[0]) ? ' active' : '';
        ?>
        <a href="<?= $item[0] ?>" class="<?= $active ?>">
            <i class="fas <?= $item[1] ?>"></i>
            <?= $item[2] ?>
        </a>
        <?php endforeach; ?>
    </nav>

    <!-- User + Logout -->
    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="sidebar-avatar">
                <?= strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 1)) ?>
            </div>
            <div style="overflow:hidden; flex:1">
                <div class="sidebar-user-name"><?= htmlspecialchars($_SESSION['user_name'] ?? 'Admin') ?></div>
                <div class="sidebar-user-role">Administrator</div>
            </div>
        </div>
        <a href="../logout.php" class="btn-logout">
            <i class="fas fa-sign-out-alt"></i>Logout
        </a>
    </div>
</div>

<script>
function openSidebar() {
    document.getElementById('adminSidebar').classList.add('open');
    document.getElementById('sidebarOverlay').classList.add('active');
    document.body.style.overflow = 'hidden';
}
function closeSidebar() {
    document.getElementById('adminSidebar').classList.remove('open');
    document.getElementById('sidebarOverlay').classList.remove('active');
    document.body.style.overflow = '';
}
// Close on Escape key
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeSidebar(); });
</script>
