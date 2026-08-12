// ============================================================
// script.js — Sajilo Bazar Frontend JavaScript
// Responsive-enhanced: touch events, mobile-safe interactions
// ============================================================

'use strict';

/* ---------- SCROLL TO TOP ---------- */
const scrollBtn = document.getElementById('scrollTop');
window.addEventListener('scroll', () => {
    if (scrollBtn) scrollBtn.classList.toggle('show', window.scrollY > 400);
    const navbar = document.getElementById('mainNavbar');
    if (navbar) navbar.classList.toggle('scrolled', window.scrollY > 60);
}, { passive: true });
if (scrollBtn) scrollBtn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));

/* ---------- CLOSE MOBILE NAV ON LINK CLICK ---------- */
document.addEventListener('DOMContentLoaded', () => {
    const navLinks = document.querySelectorAll('#navMenu .nav-link:not(.dropdown-toggle)');
    const navMenu  = document.getElementById('navMenu');
    navLinks.forEach(link => {
        link.addEventListener('click', () => {
            if (navMenu && navMenu.classList.contains('show')) {
                const bsCollapse = bootstrap.Collapse.getInstance(navMenu);
                if (bsCollapse) bsCollapse.hide();
            }
        });
    });
});

/* ---------- ADD TO CART ---------- */
function addToCart(productId, btn) {
    if (!productId) return;
    const original = btn ? btn.innerHTML : '';
    if (btn) {
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Adding...';
        btn.classList.add('loading');
        btn.disabled = true;
    }
    fetch('ajax_cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=add&product_id=${encodeURIComponent(productId)}&quantity=1`
    })
    .then(r => r.json())
    .then(data => {
        if (btn) { btn.innerHTML = original; btn.classList.remove('loading'); btn.disabled = false; }
        if (data.success) {
            updateCartBadge(data.cart_count);
            showToast('✔ Added to cart!', 'success');
        } else {
            showToast(data.message || 'Please login to add items.', 'danger');
        }
    })
    .catch(() => {
        if (btn) { btn.innerHTML = original; btn.classList.remove('loading'); btn.disabled = false; }
        showToast('Something went wrong. Try again.', 'danger');
    });
}

/* ---------- UPDATE CART BADGE ---------- */
function updateCartBadge(count) {
    const badge = document.getElementById('cartBadge');
    if (badge) {
        badge.textContent = count || 0;
        badge.style.transform = 'scale(1.5)';
        setTimeout(() => badge.style.transform = '', 300);
    }
}

/* ---------- TOAST NOTIFICATION ---------- */
function showToast(msg, type = 'success') {
    const toastEl = document.getElementById('cartToast');
    const msgEl   = document.getElementById('toastMsg');
    if (!toastEl || !msgEl) return;
    toastEl.className = `toast align-items-center text-white border-0 bg-${type}`;
    msgEl.textContent = msg;
    const toast = bootstrap.Toast.getOrCreateInstance(toastEl, { delay: 3000 });
    toast.show();
}

/* ---------- WISHLIST TOGGLE ---------- */
document.addEventListener('click', e => {
    const btn = e.target.closest('.wishlist-btn');
    if (!btn) return;
    const productId = btn.dataset.id;
    const icon = btn.querySelector('i');
    fetch('ajax_wishlist.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=toggle&product_id=${encodeURIComponent(productId)}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            btn.classList.toggle('active', data.in_wishlist);
            if (icon) icon.className = data.in_wishlist ? 'fas fa-heart' : 'far fa-heart';
            showToast(data.in_wishlist ? '♥ Added to Wishlist' : 'Removed from Wishlist',
                      data.in_wishlist ? 'danger' : 'secondary');
        } else {
            showToast(data.message || 'Please login first.', 'warning');
        }
    })
    .catch(() => showToast('Error. Try again.', 'danger'));
});

/* ---------- CART QUANTITY UPDATE ---------- */
function updateQty(cartId, delta) {
    const input = document.getElementById(`qty_${cartId}`);
    if (!input) return;
    let newQty = Math.max(1, parseInt(input.value) + delta);
    input.value = newQty;
    fetch('ajax_cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=update&cart_id=${encodeURIComponent(cartId)}&quantity=${newQty}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            updateCartBadge(data.cart_count);
            // Update per-row line total
            if (data.line_total !== undefined) {
                const lt = document.getElementById(`line_total_${cartId}`);
                if (lt) lt.textContent = 'Rs. ' + Number(data.line_total).toLocaleString('en-IN');
            }
            // Update order summary subtotal
            if (data.subtotal !== undefined) {
                const sub = document.getElementById('cartSubtotal');
                if (sub) sub.textContent = 'Rs. ' + Number(data.subtotal).toLocaleString('en-IN');
            }
            // Update shipping
            if (data.shipping !== undefined) {
                const ship = document.getElementById('cartShipping');
                if (ship) {
                    if (data.shipping > 0) {
                        ship.textContent = 'Rs. ' + Number(data.shipping).toLocaleString('en-IN');
                        ship.className = 'text-danger';
                    } else {
                        ship.textContent = 'FREE';
                        ship.className = 'text-success fw-bold';
                    }
                }
                const shipMsg = document.getElementById('shippingMsg');
                if (shipMsg) shipMsg.style.display = data.shipping > 0 ? 'block' : 'none';
            }
            // Update cart total
            if (data.total !== undefined) {
                const tot = document.getElementById('cartTotal');
                if (tot) tot.textContent = 'Rs. ' + Number(data.total).toLocaleString('en-IN');
            }
        }
    })
    .catch(() => showToast('Update failed.', 'danger'));
}

/* ---------- REMOVE CART ITEM ---------- */
function removeCartItem(cartId) {
    if (!confirm('Remove this item from cart?')) return;
    fetch('ajax_cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=remove&cart_id=${encodeURIComponent(cartId)}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const row = document.getElementById(`cart_row_${cartId}`);
            if (row) row.remove();
            updateCartBadge(data.cart_count);
            if (data.subtotal !== undefined) {
                const sub = document.getElementById('cartSubtotal');
                if (sub) sub.textContent = 'Rs. ' + Number(data.subtotal).toLocaleString('en-IN');
            }
            if (data.shipping !== undefined) {
                const ship = document.getElementById('cartShipping');
                if (ship) {
                    if (data.shipping > 0) {
                        ship.textContent = 'Rs. ' + Number(data.shipping).toLocaleString('en-IN');
                        ship.className = 'text-danger';
                    } else {
                        ship.textContent = 'FREE';
                        ship.className = 'text-success fw-bold';
                    }
                }
            }
            if (data.total !== undefined) {
                const tot = document.getElementById('cartTotal');
                if (tot) tot.textContent = 'Rs. ' + Number(data.total).toLocaleString('en-IN');
            }
            showToast('Item removed.', 'secondary');
            // If cart is now empty, reload to show empty state
            if (data.cart_count === 0) { location.reload(); }
        }
    })
    .catch(() => showToast('Error removing item.', 'danger'));
}

/* ---------- RESPONSIVE: Detect small screens for UX hints ---------- */
function isMobile() { return window.innerWidth < 768; }
function isTablet() { return window.innerWidth >= 768 && window.innerWidth < 992; }

/* ---------- CATEGORY FILTER (homepage featured products) ---------- */
document.addEventListener('DOMContentLoaded', function () {
    const btns  = document.querySelectorAll('.cat-filter-btn');
    const items = document.querySelectorAll('.featured-prod-item');
    const noRes = document.getElementById('noFilterResults');

    btns.forEach(function (btn) {
        btn.addEventListener('click', function () {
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

            // On mobile, scroll to grid after filter
            if (isMobile()) {
                const grid = document.getElementById('featuredProductGrid');
                if (grid) grid.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });
});

/* ---------- LAZY IMAGE LOADING (IntersectionObserver) ---------- */
document.addEventListener('DOMContentLoaded', () => {
    if ('IntersectionObserver' in window) {
        const lazyImgs = document.querySelectorAll('img[data-src]');
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    img.removeAttribute('data-src');
                    observer.unobserve(img);
                }
            });
        }, { rootMargin: '200px' });
        lazyImgs.forEach(img => observer.observe(img));
    }
});
