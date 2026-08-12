<?php // admin/admin_style.php — Shared responsive styles for ALL admin pages ?>
<style>
/* ============================================================
   SAJILO BAZAR ADMIN — Responsive CSS
   Breakpoints: mobile(<768) | tablet(768-991) | desktop(992+)
   ============================================================ */

/* ---------- CSS Variables ---------- */
:root {
    --primary:      #f57224;
    --primary-dark: #d45e10;
    --primary-light:#fff3ec;
    --secondary:    #1a1a2e;
    --accent:       #ffc200;
    --success:      #28a745;
    --danger:       #dc3545;
    --info:         #17a2b8;
    --warning:      #ffc107;
    --bg:           #f4f6fa;
    --card-bg:      #ffffff;
    --border:       #e8e8e8;
    --text:         #1a1a2e;
    --text-muted:   #888;
    --sidebar-w:    240px;
    --header-h:     62px;
    --font-head:    'Syne', sans-serif;
    --font-body:    'DM Sans', sans-serif;
    --radius:       14px;
    --radius-sm:    8px;
    --shadow:       0 2px 16px rgba(0,0,0,.06);
    --shadow-hover: 0 8px 30px rgba(0,0,0,.1);
    --transition:   all .22s cubic-bezier(.4,0,.2,1);
}

/* ---------- Reset ---------- */
*, *::before, *::after { box-sizing: border-box; }
body {
    font-family: var(--font-body);
    background: var(--bg);
    color: var(--text);
    margin: 0;
    font-size: 14px;
    line-height: 1.5;
}

/* ============================================================
   SIDEBAR
   ============================================================ */
.admin-sidebar {
    width: var(--sidebar-w);
    background: var(--secondary);
    height: 100vh;
    position: fixed;
    top: 0; left: 0;
    z-index: 200;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    transition: transform .3s cubic-bezier(.4,0,.2,1);
}
.admin-logo {
    padding: 18px 20px;
    border-bottom: 1px solid rgba(255,255,255,.08);
    display: flex;
    align-items: center;
    gap: 10px;
    color: #fff;
    font-family: var(--font-head);
    font-size: 18px;
    font-weight: 800;
    flex-shrink: 0;
}
.admin-logo i { color: var(--primary); }
.admin-nav {
    padding: 12px 0;
    flex: 1;
    overflow-y: auto;
    scrollbar-width: thin;
    scrollbar-color: rgba(255,255,255,.1) transparent;
}
.admin-nav a {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 11px 20px;
    color: rgba(255,255,255,.65);
    font-size: 13.5px;
    font-weight: 500;
    text-decoration: none;
    transition: var(--transition);
    border-left: 3px solid transparent;
    white-space: nowrap;
}
.admin-nav a i {
    width: 18px;
    text-align: center;
    font-size: 14px;
    flex-shrink: 0;
}
.admin-nav a:hover,
.admin-nav a.active {
    color: #fff;
    background: rgba(255,255,255,.08);
    border-left-color: var(--primary);
}
.admin-nav a .nav-badge {
    margin-left: auto;
    background: var(--primary);
    color: #fff;
    font-size: 10px;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 20px;
    min-width: 20px;
    text-align: center;
}

/* Sidebar footer (user + logout) */
.sidebar-footer {
    padding: 14px 16px;
    border-top: 1px solid rgba(255,255,255,.08);
    flex-shrink: 0;
}
.sidebar-user {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 10px;
}
.sidebar-avatar {
    width: 36px; height: 36px;
    border-radius: 50%;
    background: var(--primary);
    display: flex; align-items: center; justify-content: center;
    font-weight: 800; font-size: 14px; color: #fff;
    flex-shrink: 0;
}
.sidebar-user-name {
    color: #fff;
    font-size: 13px; font-weight: 600;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 140px;
}
.sidebar-user-role {
    color: rgba(255,255,255,.4);
    font-size: 11px;
}
.btn-logout {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 9px 14px;
    border-radius: var(--radius-sm);
    background: rgba(220,53,69,.15);
    color: #ff6b6b;
    text-decoration: none;
    font-size: 13px; font-weight: 600;
    transition: var(--transition);
    width: 100%;
}
.btn-logout:hover { background: rgba(220,53,69,.3); color: #ff6b6b; }

/* ============================================================
   SIDEBAR OVERLAY (mobile)
   ============================================================ */
.sidebar-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.5);
    z-index: 199;
    backdrop-filter: blur(2px);
}
.sidebar-overlay.active { display: block; }

/* ============================================================
   ADMIN CONTENT AREA
   ============================================================ */
.admin-content {
    margin-left: var(--sidebar-w);
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}

/* ============================================================
   TOP HEADER BAR
   ============================================================ */
.admin-header {
    background: var(--card-bg);
    padding: 0 24px;
    height: var(--header-h);
    border-bottom: 1px solid var(--border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: sticky;
    top: 0;
    z-index: 90;
    gap: 12px;
    flex-shrink: 0;
}
.admin-header h5 {
    font-family: var(--font-head);
    font-weight: 800;
    margin: 0;
    font-size: 17px;
    white-space: nowrap;
}

/* Hamburger toggle (hidden on desktop) */
.sidebar-toggle {
    display: none;
    background: none;
    border: none;
    color: var(--text);
    font-size: 20px;
    padding: 4px 8px;
    cursor: pointer;
    border-radius: var(--radius-sm);
    transition: var(--transition);
    flex-shrink: 0;
}
.sidebar-toggle:hover { background: var(--primary-light); color: var(--primary); }

/* ============================================================
   CARD SYSTEM
   ============================================================ */
.card {
    border: none !important;
    border-radius: var(--radius) !important;
    box-shadow: var(--shadow) !important;
    background: var(--card-bg);
}
.card-header {
    background: var(--card-bg) !important;
    border-bottom: 1px solid #f0f0f0 !important;
    font-weight: 700;
    font-family: var(--font-head);
    border-radius: var(--radius) var(--radius) 0 0 !important;
    padding: 14px 20px;
}
.card-body { padding: 20px; }

/* ============================================================
   STAT CARDS
   ============================================================ */
.stat-card {
    background: var(--card-bg);
    border-radius: 16px;
    padding: 20px;
    box-shadow: var(--shadow);
    transition: var(--transition);
    cursor: default;
    height: 100%;
}
.stat-card:hover { transform: translateY(-3px); box-shadow: var(--shadow-hover); }
.stat-icon {
    width: 50px; height: 50px;
    border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 19px;
    flex-shrink: 0;
}
.stat-value {
    font-family: var(--font-head);
    font-size: 26px;
    font-weight: 800;
    line-height: 1.1;
    margin-top: 10px;
}
.stat-label { font-size: 12px; color: var(--text-muted); margin-top: 4px; }

/* ============================================================
   TABLE STYLES
   ============================================================ */
.table th {
    font-size: 11px;
    font-weight: 700;
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: .5px;
    border-bottom: 2px solid #f0f0f0 !important;
    padding: 12px 16px;
    white-space: nowrap;
}
.table td {
    vertical-align: middle;
    font-size: 13px;
    padding: 10px 16px;
    border-bottom: 1px solid #f8f8f8;
}
.table tbody tr:last-child td { border-bottom: none; }
.table tbody tr:hover td { background: #fafbfc; }
.table-responsive { border-radius: 0 0 var(--radius) var(--radius); overflow-x: auto; -webkit-overflow-scrolling: touch; }

/* ============================================================
   FORM CONTROLS
   ============================================================ */
.form-control:focus, .form-select:focus {
    border-color: var(--primary) !important;
    box-shadow: 0 0 0 3px rgba(245,114,36,.15) !important;
}
.form-label { font-weight: 600; font-size: 13px; color: var(--text); margin-bottom: 6px; }
.form-control, .form-select {
    border-radius: var(--radius-sm);
    font-size: 14px;
    border-color: var(--border);
}
.form-text { font-size: 12px; color: var(--text-muted); }

/* ============================================================
   BUTTONS
   ============================================================ */
.btn-primary-custom {
    background: var(--primary);
    color: #fff;
    border: none;
    border-radius: 10px;
    font-weight: 600;
    padding: 9px 20px;
    font-size: 14px;
    transition: var(--transition);
}
.btn-primary-custom:hover { background: var(--primary-dark); color: #fff; }

/* ============================================================
   BADGE
   ============================================================ */
.badge { font-weight: 600; font-size: 11px; }

/* ============================================================
   PAGE CONTENT PADDING
   ============================================================ */
.admin-page-body {
    padding: 24px;
    flex: 1;
}

/* ============================================================
   MOBILE CARD TABLE (replaces table rows on xs)
   ============================================================ */
.mobile-card-list { display: none; }

/* ============================================================
   ████ RESPONSIVE MEDIA QUERIES ████
   ============================================================ */

/* ─────────────────────────────
   TABLET: 768px – 991px
   ─────────────────────────────*/
@media (min-width: 768px) and (max-width: 991.98px) {
    :root { --sidebar-w: 200px; }

    .admin-logo { font-size: 16px; padding: 16px; }
    .admin-nav a { font-size: 13px; padding: 10px 16px; gap: 8px; }
    .admin-logo span { display: none; } /* hide text, show icon only — optional */

    .admin-header { padding: 0 18px; }
    .admin-header h5 { font-size: 15px; }
    .admin-page-body { padding: 18px; }

    .stat-value { font-size: 22px; }
    .stat-card { padding: 16px; }
}

/* ─────────────────────────────
   MOBILE: < 768px
   ─────────────────────────────*/
@media (max-width: 767.98px) {

    /* Sidebar becomes an off-canvas drawer */
    .admin-sidebar {
        transform: translateX(-100%);
        width: 260px;
        box-shadow: 4px 0 24px rgba(0,0,0,.25);
    }
    .admin-sidebar.open { transform: translateX(0); }

    /* Content fills full width */
    .admin-content { margin-left: 0; }

    /* Show hamburger toggle */
    .sidebar-toggle { display: flex; align-items: center; justify-content: center; }

    /* Header adjustments */
    .admin-header { padding: 0 14px; height: 56px; gap: 8px; }
    .admin-header h5 { font-size: 14px; }
    .admin-header .d-flex.gap-3 { gap: 8px !important; }
    .admin-header .text-muted.small { display: none; } /* hide date on mobile */

    /* Page body */
    .admin-page-body { padding: 14px; }

    /* Stat cards — 2 per row */
    .stat-card { padding: 14px; }
    .stat-value { font-size: 20px; margin-top: 8px; }
    .stat-icon { width: 42px; height: 42px; font-size: 16px; border-radius: 10px; }
    .stat-label { font-size: 11px; }

    /* Card headers */
    .card-header { padding: 12px 16px; font-size: 14px; }
    .card-body { padding: 14px; }

    /* Tables — horizontal scroll with min-width */
    .table-responsive table { min-width: 520px; }
    .table th { font-size: 10px; padding: 10px 12px; }
    .table td { font-size: 12px; padding: 8px 12px; }

    /* Mobile card-list alternative for key tables */
    .desktop-table { display: none !important; }
    .mobile-card-list { display: block; }

    /* Mobile order/product cards */
    .m-data-card {
        background: #fff;
        border-radius: var(--radius-sm);
        padding: 14px;
        margin-bottom: 10px;
        box-shadow: var(--shadow);
    }
    .m-data-card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 8px;
    }
    .m-data-card-body {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 6px 12px;
        font-size: 12px;
    }
    .m-data-label { color: var(--text-muted); font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .3px; }
    .m-data-value { font-weight: 600; font-size: 13px; color: var(--text); }

    /* Quick actions — stack on mobile */
    .quick-actions-row .btn { width: 100%; justify-content: center; }

    /* Alert adjustments */
    .alert { font-size: 13px; padding: 12px 14px; }
    .alert .ms-auto { margin-top: 8px; }

    /* Form grid — single column */
    .admin-form-grid > .col-md-6,
    .admin-form-grid > .col-lg-4,
    .admin-form-grid > .col-lg-8 {
        flex: 0 0 100%;
        max-width: 100%;
    }

    /* Filter rows — stack */
    .filter-row { flex-direction: column !important; gap: 10px !important; }
    .filter-row .form-select,
    .filter-row .form-control { width: 100% !important; }

    /* Reports charts */
    .chart-container { height: 200px !important; }

    /* Settings sections */
    .settings-grid > .col-md-3 { display: none; } /* hide settings nav on mobile */
    .settings-grid > .col-md-9 { flex: 0 0 100%; max-width: 100%; }
}

/* ─────────────────────────────
   EXTRA SMALL: < 480px
   ─────────────────────────────*/
@media (max-width: 479.98px) {
    .admin-page-body { padding: 10px; }
    .stat-card { padding: 12px; }
    .stat-value { font-size: 18px; }
    .admin-header h5 { font-size: 13px; }
    .m-data-card-body { grid-template-columns: 1fr; }
    .card-header { font-size: 13px; }
}

/* ─────────────────────────────
   Print
   ─────────────────────────────*/
@media print {
    .admin-sidebar,
    .admin-header,
    .sidebar-toggle,
    .sidebar-overlay,
    .btn,
    .quick-actions-row { display: none !important; }
    .admin-content { margin-left: 0 !important; }
    .admin-page-body { padding: 0 !important; }
    body { background: #fff; font-size: 11pt; }
}

/* ─────────────────────────────
   Reduced motion
   ─────────────────────────────*/
@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after { transition-duration: .01ms !important; }
    .admin-sidebar { transition: none !important; }
}
</style>
