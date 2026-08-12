# 🛒 Sajilo Bazar

A PHP + MySQL based e-commerce web application with a customer storefront and an admin management panel.

Sajilo Bazar is designed to provide a simple and convenient online shopping experience for customers while allowing administrators to manage products, categories, users, and orders efficiently.

---

## 📌 Project Overview

Sajilo Bazar is a full-featured academic e-commerce project developed using PHP and MySQL.

The platform provides:

- Customer registration and authentication
- Product browsing and searching
- Product categories and filtering
- Shopping cart and wishlist
- Product reviews
- Checkout and order management
- Cash on Delivery (COD)
- eSewa sandbox payment integration
- Email OTP verification
- Admin dashboard for managing the platform

---

## 🚀 Features

### 👤 Customer Features

- User Registration
- User Login & Logout
- Email OTP Verification
- Forgot & Reset Password
- User Profile Management
- Browse Products
- Product Categories
- Product Search
- Product Filtering
- Product Sorting
- Shopping Cart
- Wishlist
- Product Reviews
- Order Placement
- Order History
- Order Details
- Cash on Delivery
- eSewa Sandbox Payment

### 🔐 Admin Features

- Admin Authentication
- Admin Dashboard
- Product Management
- Add Products
- Edit Products
- Delete Products
- Category Management
- Order Management
- Customer/User Management
- View Orders
- Manage Products and Categories

---

## 💳 Payment Integration

Sajilo Bazar includes:

- **Cash on Delivery (COD)**
- **eSewa Sandbox Payment Gateway**

The eSewa integration uses transaction verification and HMAC-SHA256 based signature handling.

> eSewa sandbox/test credentials are not included in this repository. Use the credentials provided by eSewa for your local testing environment.

---

## 🛠️ Technologies Used

| Technology | Purpose |
|------------|---------|
| PHP | Backend development |
| MySQL | Database |
| HTML5 | Web structure |
| CSS3 | Styling |
| Bootstrap | Responsive UI |
| JavaScript | Client-side functionality |
| PHPMailer | Email/OTP functionality |
| eSewa API | Payment integration |
| Apache | Local web server |
| XAMPP | Local development environment |
| Git & GitHub | Version control |

---

## 📁 Project Structure

```text
sajilo-bazar/
│
├── admin/
│   ├── index.php
│   ├── add_product.php
│   ├── edit_product.php
│   ├── delete_product.php
│   ├── orders.php
│   ├── users.php
│   └── admin_categories.php
│
├── assets/
│   └── images/
│       └── products/
│
├── PHPMailer/
│
├── ajax_cart.php
├── ajax_wishlist.php
├── cart.php
├── categories.php
├── category.php
├── checkout.php
├── contact.php
├── esewa_failure.php
├── esewa_helper.php
├── esewa_success.php
├── footer.php
├── forgot_password.php
├── header.php
├── index.php
├── login.php
├── logout.php
├── migrate.php
├── order_detail.php
├── orders.php
├── product.php
├── profile.php
├── register.php
├── reset_password.php
├── search.php
├── setup.php
├── sitemap.php
├── verify_otp.php
├── wishlist.php
│
├── database.sql
├── README.md
├── SETUP.md
├── script.js
└── style.css


## 👨‍💻 Developer

**Puran Chaudhary**  
B.Sc. CSIT Student | Web Developer

GitHub: https://github.com/Puran132Q
