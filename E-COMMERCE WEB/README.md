# OMIIZ2CX – Digital Product Selling Website

**OMIIZ2CX** is a complete, production-grade, 100% responsive eCommerce platform designed specifically for selling and instantly delivering digital assets, source code templates, admin dashboards, UI/UX kits, icons, and microservices backend packages.

Built with clean **PHP**, **MySQL** (with automated fallback resilience), and modern **Material Design UI (MDBootstrap 5)**, OMIIZ2CX delivers a native app experience on mobile devices and an enterprise eCommerce layout on desktops.

---

## 🌟 Key Features Breakdown

### 📱 Mobile View (Native App Experience)
* **Material Design Inspired:** Native app aesthetics with tactile elevation, ripples, and smooth transitions.
* **Top AppBar:** Sticky header featuring the brand logo, live search modal trigger, dark/light theme switch, and user drawer.
* **Fixed Bottom Navigation Bar (4 Native Tabs):**
  1. 🏠 **Home:** Landing page and featured showcase.
  2. 🛍️ **Products:** Interactive catalog with category filter bottom-sheet.
  3. 🛒 **Cart:** Real-time badge counter updating on instant AJAX additions.
  4. 👤 **Profile / Sign In:** User account and downloads hub.
* **Touch-Friendly Controls:** Full-width mobile product cards with minimum 44px tap targets.
* **Offcanvas Navigation Drawer:** Swipeable quick access menu for mobile users.

### 💻 Desktop View (Professional eCommerce Experience)
* **Glassmorphism Sticky Navbar:** Brand logo, live search bar, category mega-dropdown, theme toggle, and account menu.
* **Product Catalog Grid:** 3 to 4 column responsive grid with instant badges (Featured, Sale), ratings, and quick preview.
* **Full-Width Hero Section:** Engaging typography, live stats (12k+ users, 100% verified code), and primary call-to-actions.
* **Responsive Admin Panel:** Dedicated desktop sidebar with collapsible mobile navigation.

---

### 🔹 User Features
1. **Authentication Suite:**
   * Signup & Login with secure bcrypt hashing (`password_hash`).
   * Forgot Password & Token-based Password Reset.
   * Profile Management (Update name, email, and password change).
2. **Catalog & Main Pages:**
   * **Landing Page:** Hero banner, curated category pills, featured assets, developer testimonials, FAQ accordion, and CTA banners.
   * **Product Listing:** Filter by category, price range, and sort by popularity, price (low-to-high, high-to-low), or newest.
   * **Product Detail Page:** Screenshot showcase, live demo launcher, specifications (version, file type, file size), commercial license badge, and related products.
3. **Cart & Secure Checkout:**
   * **Cart:** Real-time product list, item removal, and coupon code applicator.
   * **Checkout:** Customer billing form, configurable payment gateways (Stripe, Razorpay, PayPal, and instant Sandbox demo checkout).
   * **Taxes & Totals:** Automatic GST/VAT computation configurable by admin.
4. **Order Confirmation & Digital Deliveries:**
   * **Instant Delivery:** Token-signed, non-guessable download links generated immediately upon checkout.
   * **Download Gatekeeper (`download.php`):** Digital assets stored securely in protected directory; direct URLs are never exposed. Token expiry and maximum download counts are enforced.
   * **Invoicing:** Professional printable and downloadable HTML receipt with itemized calculations.
5. **Customer Support:**
   * Interactive searchable FAQ knowledge base.
   * Support ticket system allowing customers to open tickets and review conversation threads with administrators.

---

### 🔹 Admin Features (Backend Dashboard)
1. **Authentication & Roles:**
   * Secure admin login portal (`/admin/login.php`).
   * Role-based access control distinguishing **Super Admin** from **Catalog Editor**.
2. **Product Management:**
   * Create, edit, and delete digital products.
   * Secure digital file uploader (.zip, .rar, .pdf) stored in protected `storage/downloads/`.
   * Upload screenshot/preview thumbnails.
   * Set pricing, sale prices, demo links, versions, active/inactive visibility, and featured flags.
3. **Order & Payment Management:**
   * Comprehensive orders table with transaction IDs, customer details, and payment gateways.
   * Order details view with itemized tokens and download counters.
   * Refund management with status toggling and internal justification logs.
4. **User Management:**
   * View all registered buyers, total orders placed, and cumulative spend.
   * Block and unblock fraudulent users.
   * Manage staff access roles.
5. **Coupons & Discounts:**
   * Create percentage (%) or flat ($) discount coupons.
   * Configure minimum order amounts, max discount caps, usage limits, and expiration dates.
6. **Reports & Financial Analytics:**
   * Overview dashboard with 4 metric cards: Gross Subtotal, Coupon Discounts, Tax Collected (GST/VAT), and Net Revenue.
   * Sales trend line chart and category distribution doughnut chart powered by Chart.js.
   * Top-selling products ranking.
7. **Support Inquiries:**
   * Manage customer support tickets, filter by status, and post official staff replies.
   * Manage FAQ entries for the public knowledge base.
8. **Settings:**
   * **Payment Gateways:** Active gateway toggle, sandbox mode switch, Razorpay Key ID/Secret, Stripe Public/Secret keys, PayPal Client ID/Secret.
   * **Branding:** Website name, tagline, logo asset path, footer text, support email.
   * **Localization & Tax:** Currency symbol (e.g., $, €, ₹), currency code (USD, EUR, INR), tax name (GST/VAT), tax rate %, enable/disable tax toggle.
   * **Delivery Limits:** Token expiration days and maximum downloads per purchase.

---

## 🗄️ Database Architecture (`database.sql`)

| Table | Description |
| :--- | :--- |
| `users` | User credentials, roles (`admin`, `editor`, `customer`), and statuses (`active`, `blocked`). |
| `categories` | Product collections (Admin Templates, SaaS Themes, Mobile Apps, UI Kits, Backend APIs). |
| `products` | Digital catalog, pricing, sale prices, file paths, versions, demo links, and sales counters. |
| `orders` | Completed orders, transaction IDs, tax, discounts, customer info, and payment statuses. |
| `order_items` | Purchased items with unique cryptographic `download_token`, download count, and expiry. |
| `coupons` | Promo codes, discount rules, minimum order thresholds, and usage limits. |
| `support_tickets` | Customer support inquiries, priority levels, and open/answered/closed statuses. |
| `support_replies` | Threaded conversation responses between customers and support staff. |
| `faqs` | Categorized questions and answers for the public knowledge base. |
| `settings` | Dynamic key-value store for payment API keys, tax rates, branding, and download rules. |

---

## 🔑 Default Login Credentials

| Role | Email | Password | Access Level |
| :--- | :--- | :--- | :--- |
| **Super Admin** | `admin@omiiz2cx.com` | `Admin@12345` | Full Dashboard &amp; Settings |
| **Catalog Editor** | `editor@omiiz2cx.com` | `Editor@12345` | Products, Orders &amp; Support |
| **Demo Customer** | `user@omiiz2cx.com` | `User@12345` | Storefront &amp; Purchases |

---

## 🚀 Setup & Installation

### Option 1: Web Installer (Recommended)
1. Place the project folder into your web server root (e.g. `C:\xampp\htdocs\E-COMMERCE WEB` or your virtual host directory).
2. Start your Apache and MySQL services (via XAMPP, Laragon, or standalone PHP).
3. Open your browser and navigate to:
   ```
   http://localhost/E-COMMERCE%20WEB/install.php
   ```
4. Click **"Run 1-Click MySQL Installation"** or configure your custom database parameters. The installer will automatically create `omiiz2cx_db`, import all tables, and seed the demo data.

### Option 2: Manual MySQL Import
1. Create a database named `omiiz2cx_db`:
   ```sql
   CREATE DATABASE omiiz2cx_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
2. Import `database.sql` via phpMyAdmin, MySQL Workbench, or the CLI:
   ```bash
   mysql -u root -p omiiz2cx_db < database.sql
   ```
3. Open `config/config.php` and verify your database credentials if different from `root` with no password.
4. Launch your browser and navigate to `http://localhost/E-COMMERCE%20WEB/`.

---

## 🔒 Security Measures
* **Protected Downloads:** `storage/downloads/` is shielded with `.htaccess` (`Require all denied`). File streaming is handled exclusively through `download.php` after cryptographic token and payment status verification.
* **Prepared Statements:** All database interactions use PDO prepared statements to eliminate SQL injection risks.
* **Password Hashing:** Passwords utilize standard `PASSWORD_DEFAULT` (bcrypt).
* **CSRF Protection:** State-changing forms utilize cryptographically secure session tokens.
* **Safe Output:** All dynamic text rendered to HTML is sanitized via `htmlspecialchars` through the `e()` helper.
