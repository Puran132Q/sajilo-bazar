# Sajilo Bazar — PHP + MySQL E-Commerce

A fully functional e-commerce application with customer storefront and admin panel.

---

## 🚀 Quick Setup (XAMPP/WAMP)

### Step 1 — Copy Files
Place the `sajilo_bazar/` folder inside your web root:
- XAMPP: `C:/xampp/htdocs/sajilo_bazar/`
- WAMP:  `C:/wamp64/www/sajilo_bazar/`

### Step 2 — Start Services
Open XAMPP Control Panel → Start **Apache** and **MySQL**.

### Step 3 — Database (Auto-Setup)
The database creates itself automatically on first visit.
Just open your browser and go to:
```
http://localhost/sajilo_bazar/
```
The app will auto-create the `sajilo_bazar` database, tables, categories, and sample products.

### Step 4 — Fix Admin Password (IMPORTANT!)
Visit this URL once after first run:
```
http://localhost/sajilo_bazar/setup.php
```
You should see "✅ Setup complete!" — then delete `setup.php` for security.

---

## 🔐 Login Credentials

### Admin Login
| Field    | Value                      |
|----------|----------------------------|
| URL      | http://localhost/sajilo_bazar/login.php |
| Email    | admin@sajilobazar.com      |
| Password | admin123                   |

After login you are **automatically redirected** to the Admin Panel.

### Admin Panel Direct URL
```
http://localhost/sajilo_bazar/admin/
```

### Test Customer Login
Register a new account at:
```
http://localhost/sajilo_bazar/register.php
```

---

## eSewa Test Payment Credentials
| Field        | Value        |
|--------------|--------------|
| eSewa ID     | 9806800001   |
| Password     | Nepal@123    |
| Token/MPIN   | 123456       |

---

## 📁 File Structure
```
sajilo_bazar/
├── admin/
│   ├── index.php              # Admin dashboard
│   ├── add_product.php        # Add & list products
│   ├── edit_product.php       # Edit product
│   ├── delete_product.php     # Delete product
│   ├── orders.php             # Manage orders
│   ├── users.php              # View customers
│   └── admin_categories.php   # Manage categories
├── assets/images/products/    # Product image uploads
├── database.php               # DB connection (edit credentials here)
├── database.sql               # Manual import alternative
├── setup.php                  # Run once to fix admin password → then delete
├── index.php                  # Homepage
├── login.php                  # Login (auto-redirects admin → admin panel)
├── register.php
├── logout.php
├── cart.php
├── checkout.php               # Checkout with eSewa + COD
├── esewa_success.php          # eSewa callback (success)
├── esewa_failure.php          # eSewa callback (failure)
├── esewa_helper.php           # eSewa HMAC signature
├── esewa_config.php           # eSewa credentials
├── orders.php                 # Customer order history
├── order_detail.php
├── product.php
├── category.php               # Category listing with sort
├── categories.php             # All categories
├── search.php                 # Search + filter + sort
├── profile.php
├── wishlist.php
├── header.php / footer.php
├── style.css
└── script.js
```

---

## ⚙️ Database Config
Edit `database.php` if your MySQL credentials differ:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');   // change if needed
define('DB_PASS', '');       // change if needed
define('DB_NAME', 'sajilo_bazar');
```

---

## ✅ What's Fixed in This Version
- Sort by Category groups products visually under category headers
- Sort A→Z / Z→A (case-insensitive) on search + category pages
- eSewa payment: order is written to DB **only after** payment is verified
- COD order uses atomic transaction with rollback on error
- Cart is preserved if eSewa payment fails or is cancelled
- Duplicate eSewa callback handled gracefully
- Loading spinner on checkout submit button
- Minimum amount guard for eSewa (Rs. 10)
