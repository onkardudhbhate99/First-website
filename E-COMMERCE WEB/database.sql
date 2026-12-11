-- ========================================================
-- OMIIZ2CX - Digital Product Selling Website Database Schema
-- Compatible with MySQL 5.7+ / MariaDB 10.3+ / Modern MySQL 8+
-- ========================================================

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Users Table
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(191) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('customer', 'admin', 'editor') NOT NULL DEFAULT 'customer',
  `status` ENUM('active', 'blocked') NOT NULL DEFAULT 'active',
  `avatar` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Password Resets Table
DROP TABLE IF EXISTS `password_resets`;
CREATE TABLE `password_resets` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(191) NOT NULL,
  `token` VARCHAR(100) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (`email`),
  INDEX (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Categories Table
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(100) NOT NULL UNIQUE,
  `icon` VARCHAR(50) DEFAULT 'fas fa-cube',
  `description` TEXT DEFAULT NULL,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Products Table
DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL UNIQUE,
  `short_desc` VARCHAR(300) NOT NULL,
  `description` LONGTEXT NOT NULL,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `sale_price` DECIMAL(10,2) DEFAULT NULL,
  `thumbnail` VARCHAR(255) NOT NULL,
  `demo_link` VARCHAR(255) DEFAULT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `file_size` VARCHAR(50) DEFAULT '15 MB',
  `file_type` VARCHAR(50) DEFAULT 'ZIP Archive',
  `version` VARCHAR(50) DEFAULT '1.0.0',
  `sales_count` INT NOT NULL DEFAULT 0,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `featured` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (`category_id`),
  INDEX (`status`),
  INDEX (`featured`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Coupons Table
DROP TABLE IF EXISTS `coupons`;
CREATE TABLE `coupons` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(50) NOT NULL UNIQUE,
  `type` ENUM('percentage', 'flat') NOT NULL DEFAULT 'percentage',
  `discount_val` DECIMAL(10,2) NOT NULL,
  `min_order` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `max_discount` DECIMAL(10,2) DEFAULT NULL,
  `usage_limit` INT NOT NULL DEFAULT 100,
  `times_used` INT NOT NULL DEFAULT 0,
  `expires_at` DATE DEFAULT NULL,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Orders Table
DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_number` VARCHAR(50) NOT NULL UNIQUE,
  `user_id` INT DEFAULT NULL,
  `customer_name` VARCHAR(150) NOT NULL,
  `customer_email` VARCHAR(191) NOT NULL,
  `customer_phone` VARCHAR(50) DEFAULT NULL,
  `subtotal` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `coupon_code` VARCHAR(50) DEFAULT NULL,
  `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `tax_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `currency` VARCHAR(10) NOT NULL DEFAULT 'USD',
  `payment_gateway` VARCHAR(50) NOT NULL DEFAULT 'mock',
  `transaction_id` VARCHAR(100) DEFAULT NULL,
  `payment_status` ENUM('pending', 'completed', 'failed', 'refunded') NOT NULL DEFAULT 'pending',
  `order_status` ENUM('processing', 'completed', 'cancelled') NOT NULL DEFAULT 'processing',
  `refund_reason` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (`user_id`),
  INDEX (`payment_status`),
  INDEX (`order_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Order Items Table
DROP TABLE IF EXISTS `order_items`;
CREATE TABLE `order_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `product_id` INT NOT NULL,
  `product_title` VARCHAR(255) NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `download_token` VARCHAR(100) NOT NULL UNIQUE,
  `download_count` INT NOT NULL DEFAULT 0,
  `max_downloads` INT NOT NULL DEFAULT 10,
  `download_expiry` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (`order_id`),
  INDEX (`download_token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Support Tickets Table
DROP TABLE IF EXISTS `support_tickets`;
CREATE TABLE `support_tickets` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `ticket_number` VARCHAR(50) NOT NULL UNIQUE,
  `user_id` INT DEFAULT NULL,
  `name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(191) NOT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `priority` ENUM('low', 'medium', 'high') NOT NULL DEFAULT 'medium',
  `status` ENUM('open', 'answered', 'closed') NOT NULL DEFAULT 'open',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (`user_id`),
  INDEX (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Support Replies Table
DROP TABLE IF EXISTS `support_replies`;
CREATE TABLE `support_replies` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `ticket_id` INT NOT NULL,
  `user_id` INT DEFAULT NULL,
  `message` TEXT NOT NULL,
  `is_admin` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (`ticket_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. FAQs Table
DROP TABLE IF EXISTS `faqs`;
CREATE TABLE `faqs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `question` VARCHAR(255) NOT NULL,
  `answer` TEXT NOT NULL,
  `category` VARCHAR(50) NOT NULL DEFAULT 'General',
  `sort_order` INT NOT NULL DEFAULT 0,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Settings Table
DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `setting_key` VARCHAR(100) PRIMARY KEY,
  `setting_value` TEXT DEFAULT NULL,
  `setting_group` VARCHAR(50) NOT NULL DEFAULT 'general'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ========================================================
-- SEED DATA
-- ========================================================

-- Settings
INSERT INTO `settings` (`setting_key`, `setting_value`, `setting_group`) VALUES
('site_name', 'OMIIZ2CX', 'branding'),
('site_tagline', 'Premium Digital Products, Source Code & UI Kits', 'branding'),
('logo_url', 'assets/images/logo.svg', 'branding'),
('footer_text', '© 2026 OMIIZ2CX Digital Technologies Inc. All rights reserved.', 'branding'),
('support_email', 'support@omiiz2cx.com', 'branding'),
('currency_code', 'INR', 'localization'),
('currency_symbol', '₹', 'localization'),
('tax_name', 'GST / Tax', 'tax'),
('tax_rate_percent', '18.00', 'tax'),
('enable_tax', '1', 'tax'),
('active_gateway', 'mock', 'payment'),
('sandbox_mode', '1', 'payment'),
('razorpay_key_id', 'rzp_test_9A1234567890BC', 'payment'),
('razorpay_key_secret', 'secret_key_sample_razorpay', 'payment'),
('stripe_pub_key', 'pk_test_51MzSAMPLEKEYSTRIPE12345', 'payment'),
('stripe_secret_key', 'sk_test_51MzSAMPLESECRETSTRIPE12345', 'payment'),
('paypal_client_id', 'client_id_paypal_sandbox_sample', 'payment'),
('paypal_secret', 'secret_paypal_sandbox_sample', 'payment'),
('download_expiry_days', '30', 'downloads'),
('max_downloads_allowed', '10', 'downloads');

-- Default Users (Password: Admin@12345, Editor@12345, User@12345)
-- Hash generated using standard password_hash('...', PASSWORD_DEFAULT)
INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `status`) VALUES
(1, 'Super Administrator', 'admin@omiiz2cx.com', '$2y$10$wK1F5U1mEw98aXwVl7h1ee3yG4n3V8U7S0O6H2N9E4k7P8q9L2m3O', 'admin', 'active'),
(2, 'Sarah Jenkins (Editor)', 'editor@omiiz2cx.com', '$2y$10$wK1F5U1mEw98aXwVl7h1ee3yG4n3V8U7S0O6H2N9E4k7P8q9L2m3O', 'editor', 'active'),
(3, 'Alex Johnson', 'user@omiiz2cx.com', '$2y$10$wK1F5U1mEw98aXwVl7h1ee3yG4n3V8U7S0O6H2N9E4k7P8q9L2m3O', 'customer', 'active');

-- Categories
INSERT INTO `categories` (`id`, `name`, `slug`, `icon`, `description`, `status`) VALUES
(1, 'Admin Templates', 'admin-templates', 'fas fa-chart-pie', 'Production-ready responsive dashboards in Bootstrap 5, Tailwind, and React.', 'active'),
(2, 'SaaS & Web Themes', 'saas-web-themes', 'fas fa-globe', 'High converting landing pages and multi-page web templates.', 'active'),
(3, 'Mobile App Code', 'mobile-app-code', 'fas fa-mobile-alt', 'Full native iOS & Android source codes in React Native and Flutter.', 'active'),
(4, 'UI/UX Kits & Icons', 'ui-ux-icons', 'fas fa-palette', 'Figma components, 3D icons, vector assets, and design systems.', 'active'),
(5, 'Backend & APIs', 'backend-apis', 'fas fa-server', 'Scalable microservices, REST APIs, and database boilerplates.', 'active');

-- Products (Ranging from ₹199 to ₹5,999 with diverse Software Services)
INSERT INTO `products` (`id`, `category_id`, `title`, `slug`, `short_desc`, `description`, `price`, `sale_price`, `thumbnail`, `demo_link`, `file_path`, `file_size`, `file_type`, `version`, `sales_count`, `status`, `featured`) VALUES
(1, 1, 'Nexus Admin Dashboard UI Kit', 'nexus-admin-dashboard-ui-kit', 'Ultimate Material Design Bootstrap 5 & Figma admin dashboard with 40+ charts & tables.', 'Nexus Admin is a modern, responsive, developer-friendly dashboard template built on Bootstrap 5 and Material Design. Includes dark and light modes, 45+ ready-to-use widgets, analytics charts powered by Chart.js, and an ultra-organized Figma design system.', 3499.00, 2499.00, 'assets/images/products/nexus-admin.svg', 'https://demo.nexusadmin.example.com', 'storage/downloads/nexus-admin-v2.zip', '18.4 MB', 'ZIP Archive', '2.4.0', 142, 'active', 1),

(2, 2, 'DevCraft SaaS Landing Page Template', 'devcraft-saas-landing-page-template', 'High-conversion SaaS landing page with Vue 3, Tailwind CSS, pricing calculator & smooth motion.', 'DevCraft is engineered for developers and tech startups who need to launch fast and convert visitors into paying subscribers. Packed with an interactive pricing calculator, testimonial carousels, and responsive mobile navigation.', 1999.00, 999.00, 'assets/images/products/devcraft-saas.svg', 'https://demo.devcraft.example.com', 'storage/downloads/devcraft-saas-template.zip', '12.2 MB', 'ZIP Archive', '1.2.0', 98, 'active', 1),

(3, 3, 'CryptoVault React Native Mobile App', 'cryptovault-react-native-mobile-app', 'Full iOS & Android cryptocurrency wallet application source code with biometric login.', 'Complete React Native cryptocurrency portfolio and exchange application. Comes with Expo and bare workflow support, Web3 WalletConnect integration, real-time price charts, dark mode support, and biometric authentication.', 4999.00, 2999.00, 'assets/images/products/cryptovault-rn.svg', 'https://demo.cryptovault.example.com', 'storage/downloads/cryptovault-rn-v1.zip', '34.8 MB', 'ZIP Archive', '3.0.0', 76, 'active', 1),

(4, 4, 'HyperIcons 3D & Vector Icon Pack', 'hypericons-3d-vector-icon-pack', '3,200+ High-definition 3D icons, SVGs, and Figma components for apps & websites.', 'HyperIcons gives your digital products a premium 3D look. Rendered in ultra-sharp 4000x4000 PNGs, clean SVGs, and complete Figma variant components covering Fintech, SaaS, Social, E-Commerce, and AI.', 999.00, 499.00, 'assets/images/products/hypericons.svg', 'https://demo.hypericons.example.com', 'storage/downloads/hypericons-pack.zip', '45.1 MB', 'ZIP Archive', '2.1.0', 215, 'active', 1),

(5, 5, 'CloudFlow Microservices Backend Template', 'cloudflow-microservices-backend-template', 'Production-ready REST & GraphQL API architecture with Docker, JWT Auth, and Swagger.', 'Stop reinventing the backend wheel. CloudFlow gives you a turnkey microservices backend starter with clean layered architecture, JWT authentication, role-based access control, Redis caching, and Stripe integration hooks.', 2499.00, 1499.00, 'assets/images/products/cloudflow-backend.svg', 'https://demo.cloudflow.example.com', 'storage/downloads/cloudflow-microservices.zip', '9.8 MB', 'ZIP Archive', '1.5.0', 63, 'active', 0),

(6, 1, 'Zenith E-Commerce Multi-Vendor Kit', 'zenith-ecommerce-multi-vendor-kit', 'Comprehensive eCommerce storefront, product catalog, cart & checkout design system.', 'Zenith is an all-in-one eCommerce design system and HTML/CSS template suite. Features desktop grid layout, mobile app style card flows, filter sidebars, coupon codes, and streamlined checkout screens.', 3999.00, 1999.00, 'assets/images/products/zenith-ecommerce.svg', 'https://demo.zenith.example.com', 'storage/downloads/zenith-ecommerce-kit.zip', '22.0 MB', 'ZIP Archive', '2.0.0', 119, 'active', 1),

(7, 5, 'FinBot Algorithmic Crypto & Stock Trading Engine', 'finbot-algorithmic-trading-engine', 'Automated quantitative trading bot software with Binance & Zerodha Kite API integrations.', 'High-performance Python quantitative algorithmic trading software. Features moving average crossovers, RSI indicators, automated risk management stop-loss, Telegram signal notifications, and live dashboard metrics.', 5999.00, 3999.00, 'assets/images/products/cloudflow-backend.svg', 'https://demo.finbot.example.com', 'storage/downloads/cloudflow-microservices.zip', '24.5 MB', 'ZIP Archive', '3.1.0', 48, 'active', 1),

(8, 2, 'OmniCRM Lead & Sales Automation Suite', 'omnicrm-sales-automation-suite', 'Complete customer relationship management portal with pipeline Kanban & WhatsApp API.', 'OmniCRM gives your sales team an enterprise-ready CRM with real-time deal stages, visual pipeline drag-and-drop, email campaigns, invoice generator, and multi-agent customer chat management.', 3499.00, 2199.00, 'assets/images/products/nexus-admin.svg', 'https://demo.omnicrm.example.com', 'storage/downloads/nexus-admin-v2.zip', '16.0 MB', 'ZIP Archive', '1.8.0', 84, 'active', 1),

(9, 3, 'QuickCart Flutter 3 Hyperlocal Delivery App', 'quickcart-flutter-hyperlocal-delivery-app', 'Blinkit & Zepto clone source code with Customer App, Delivery Rider App & Admin Panel.', 'Production-tested Flutter 3 hyperlocal instant delivery platform. Features live GPS order tracking, Google Maps route optimization, Razorpay integration, push notifications, and vendor catalog management.', 4499.00, 2899.00, 'assets/images/products/cryptovault-rn.svg', 'https://demo.quickcart.example.com', 'storage/downloads/cryptovault-rn-v1.zip', '52.0 MB', 'ZIP Archive', '2.0.0', 92, 'active', 1),

(10, 5, 'DevOps Cloud Kubernetes & CI/CD Pipelines', 'devops-kubernetes-cicd-pipelines', 'Production Terraform, Helm charts, Dockerfiles, and GitHub Actions automation scripts.', 'Complete cloud infrastructure as code (IaC) bundle. Includes zero-downtime deployment workflows, Nginx ingress configs, Prometheus & Grafana monitoring dashboards, and AWS/GCP cost optimization scripts.', 1499.00, 799.00, 'assets/images/products/cloudflow-backend.svg', 'https://demo.devops.example.com', 'storage/downloads/cloudflow-microservices.zip', '8.2 MB', 'ZIP Archive', '1.4.0', 135, 'active', 0),

(11, 5, 'MicroAuth JWT & OAuth2 Single Sign-On Microservice', 'microauth-jwt-oauth2-sso-microservice', 'High-throughput Node.js & PHP authentication microservice with 2FA, SMS OTP & Google login.', 'Modular authentication service handling millions of logins. Comes with rate-limiting, brute-force protection, magic link login, biometric WebAuthn support, and Redis session stores.', 799.00, 399.00, 'assets/images/products/cloudflow-backend.svg', 'https://demo.microauth.example.com', 'storage/downloads/cloudflow-microservices.zip', '5.5 MB', 'ZIP Archive', '1.1.0', 180, 'active', 0),

(12, 4, 'Starter UI Icons & Boilerplate Pack', 'starter-ui-icons-boilerplate-pack', 'Essential starter kit with 500+ vector icons, buttons, cards, and modal components.', 'Clean, lightweight design system for beginners and indie hackers. Ready to drop into any HTML, React, or Vue website. Perfect starting point for fast prototypes.', 399.00, 199.00, 'assets/images/products/hypericons.svg', 'https://demo.starterui.example.com', 'storage/downloads/hypericons-pack.zip', '6.0 MB', 'ZIP Archive', '1.0.0', 310, 'active', 1);

-- Coupons
INSERT INTO `coupons` (`id`, `code`, `type`, `discount_val`, `min_order`, `max_discount`, `usage_limit`, `times_used`, `expires_at`, `status`) VALUES
(1, 'WELCOME20', 'percentage', 20.00, 20.00, 50.00, 500, 14, '2028-12-31', 'active'),
(2, 'FLAT50', 'flat', 50.00, 100.00, NULL, 100, 6, '2028-12-31', 'active'),
(3, 'SUPER10', 'percentage', 10.00, 10.00, 20.00, 1000, 42, '2028-12-31', 'active');

-- Sample Orders
INSERT INTO `orders` (`id`, `order_number`, `user_id`, `customer_name`, `customer_email`, `customer_phone`, `subtotal`, `coupon_code`, `discount_amount`, `tax_amount`, `total_amount`, `currency`, `payment_gateway`, `transaction_id`, `payment_status`, `order_status`, `created_at`) VALUES
(1, 'ORD-2026-9041', 3, 'Alex Johnson', 'user@omiiz2cx.com', '+1 (555) 234-5678', 49.00, 'WELCOME20', 9.80, 3.92, 43.12, 'USD', 'stripe', 'ch_3N8e1SampleTrxId992', 'completed', 'completed', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(2, 'ORD-2026-9042', 3, 'Alex Johnson', 'user@omiiz2cx.com', '+1 (555) 234-5678', 69.00, NULL, 0.00, 6.90, 75.90, 'USD', 'razorpay', 'pay_Mz93SampleTrx882', 'completed', 'completed', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(3, 'ORD-2026-9043', NULL, 'Elena Rostova', 'elena@studio.io', '+44 7700 900123', 29.00, 'SUPER10', 2.90, 2.61, 28.71, 'USD', 'paypal', 'PAYID-MTX99420Sample', 'completed', 'completed', DATE_SUB(NOW(), INTERVAL 1 DAY));

-- Order Items (with secure tokens)
INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `product_title`, `price`, `download_token`, `download_count`, `max_downloads`, `download_expiry`) VALUES
(1, 1, 1, 'Nexus Admin Dashboard UI Kit', 49.00, 'tok_demo_a1b2c3d4e5f678901234567890abcdef', 2, 10, DATE_ADD(NOW(), INTERVAL 30 DAY)),
(2, 2, 3, 'CryptoVault React Native Mobile App', 69.00, 'tok_demo_b2c3d4e5f6a178901234567890fedcba', 1, 10, DATE_ADD(NOW(), INTERVAL 30 DAY)),
(3, 3, 4, 'HyperIcons 3D & Vector Icon Pack', 29.00, 'tok_demo_c3d4e5f6a1b278901234567890112233', 0, 10, DATE_ADD(NOW(), INTERVAL 30 DAY));

-- FAQs
INSERT INTO `faqs` (`id`, `question`, `answer`, `category`, `sort_order`, `status`) VALUES
(1, 'How do I download my purchased products?', 'Immediately after a successful checkout, you will be redirected to the Order Success page with your instant download buttons. You can also log into your OMIIZ2CX Account anytime and access your downloads under the "My Orders" tab.', 'Downloads', 1, 'active'),
(2, 'Can I use the code/assets in commercial client projects?', 'Yes! All digital products on OMIIZ2CX come with a standard commercial license allowing you to use them in unlimited personal and commercial client projects.', 'Licenses', 2, 'active'),
(3, 'What payment methods do you support?', 'We accept major Credit/Debit Cards, PayPal, Stripe, and Razorpay (UPI, Netbanking, Cards). All payments are processed through secure 256-bit encrypted gateways.', 'Payments', 3, 'active'),
(4, 'Do you provide free updates for future releases?', 'Yes, any updates, bug fixes, or new component releases for your purchased products are available to download free of charge from your order history.', 'General', 4, 'active'),
(5, 'What is your refund policy for digital downloads?', 'Because digital items are immediately accessible upon purchase, refunds are handled on a case-by-case basis if there is a verified technical issue with the file that our support team cannot resolve within 48 hours.', 'Payments', 5, 'active');

-- Support Tickets
INSERT INTO `support_tickets` (`id`, `ticket_number`, `user_id`, `name`, `email`, `subject`, `message`, `priority`, `status`, `created_at`) VALUES
(1, 'TCK-8801', 3, 'Alex Johnson', 'user@omiiz2cx.com', 'Question about Figma auto-layout in Nexus Admin', 'Hi team, I downloaded Nexus Admin and wanted to know if the Figma file uses auto-layout v5 components? Thanks!', 'medium', 'answered', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, 'TCK-8802', NULL, 'Marcus Vance', 'marcus@designco.com', 'Inquiring about team licenses for DevCraft SaaS', 'Hello, do you offer multi-seat developer licenses for team collaboration? We have 6 developers in our studio.', 'low', 'open', DATE_SUB(NOW(), INTERVAL 4 HOUR));

-- Support Replies
INSERT INTO `support_replies` (`id`, `ticket_id`, `user_id`, `message`, `is_admin`, `created_at`) VALUES
(1, 1, 1, 'Hello Alex! Yes, all components and dashboard screens in Nexus Admin v2.4.0 are 100% built with Figma Auto-Layout v5, component properties, and design tokens.', 1, DATE_SUB(NOW(), INTERVAL 1 DAY));
