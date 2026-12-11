<?php
/**
 * OMIIZ2CX - Database Connection & Dynamic Settings Loader
 * Supports MySQL PDO with automatic SQLite fallback for zero-downtime portability
 */

class Database {
    private static ?PDO $instance = null;
    private static string $driver = 'mysql';

    public static function getConnection(): PDO {
        if (self::$instance !== null) {
            return self::$instance;
        }

        // Try MySQL First
        try {
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            self::$driver = 'mysql';
            return self::$instance;
        } catch (PDOException $e) {
            // Check if database doesn't exist yet, attempt auto-creation
            if ($e->getCode() == 1049 || strpos($e->getMessage(), 'Unknown database') !== false) {
                try {
                    $rootDsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=" . DB_CHARSET;
                    $rootPdo = new PDO($rootDsn, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                    $rootPdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                    
                    // Reconnect to newly created DB
                    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
                    self::$instance = new PDO($dsn, DB_USER, DB_PASS, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                    ]);
                    // Auto-seed schema
                    self::importSqlFile(APP_ROOT . '/database.sql', self::$instance);
                    self::$driver = 'mysql';
                    return self::$instance;
                } catch (Exception $ex) {
                    // Fall through to SQLite fallback
                }
            }

            // Fallback to SQLite so the website can run immediately in any test/development environment
            try {
                $sqlitePath = STORAGE_PATH . '/database.sqlite';
                $isNew = !file_exists($sqlitePath) || filesize($sqlitePath) < 1000;
                self::$instance = new PDO("sqlite:" . $sqlitePath, null, null, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                ]);
                self::$driver = 'sqlite';

                if ($isNew) {
                    self::initializeSqliteDatabase(self::$instance);
                }

                return self::$instance;
            } catch (Exception $sqlex) {
                die("Database Connection Error: " . htmlspecialchars($e->getMessage()));
            }
        }
    }

    public static function getDriver(): string {
        return self::$driver;
    }

    public static function importSqlFile(string $filePath, PDO $pdo): void {
        if (!file_exists($filePath)) return;
        $sql = file_get_contents($filePath);
        // Remove comments
        $lines = explode("\n", $sql);
        $cleanSql = '';
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if (empty($trimmed) || str_starts_with($trimmed, '--') || str_starts_with($trimmed, '#')) {
                continue;
            }
            $cleanSql .= $line . "\n";
        }
        $queries = array_filter(array_map('trim', explode(';', $cleanSql)));
        foreach ($queries as $query) {
            if (!empty($query)) {
                try {
                    $pdo->exec($query);
                } catch (Exception $e) {
                    // Ignore minor statements like foreign key checks
                }
            }
        }
    }

    private static function initializeSqliteDatabase(PDO $pdo): void {
        // Create SQLite compatible schema
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT 'customer',
                status TEXT NOT NULL DEFAULT 'active',
                avatar TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS password_resets (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                email TEXT NOT NULL,
                token TEXT NOT NULL,
                expires_at DATETIME NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS categories (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                slug TEXT NOT NULL UNIQUE,
                icon TEXT DEFAULT 'fas fa-cube',
                description TEXT,
                status TEXT NOT NULL DEFAULT 'active',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS products (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                category_id INTEGER NOT NULL,
                title TEXT NOT NULL,
                slug TEXT NOT NULL UNIQUE,
                short_desc TEXT NOT NULL,
                description TEXT NOT NULL,
                price REAL NOT NULL DEFAULT 0.0,
                sale_price REAL DEFAULT NULL,
                thumbnail TEXT NOT NULL,
                demo_link TEXT,
                file_path TEXT NOT NULL,
                file_size TEXT DEFAULT '15 MB',
                file_type TEXT DEFAULT 'ZIP Archive',
                version TEXT DEFAULT '1.0.0',
                sales_count INTEGER NOT NULL DEFAULT 0,
                status TEXT NOT NULL DEFAULT 'active',
                featured INTEGER NOT NULL DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS coupons (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                code TEXT NOT NULL UNIQUE,
                type TEXT NOT NULL DEFAULT 'percentage',
                discount_val REAL NOT NULL,
                min_order REAL NOT NULL DEFAULT 0.0,
                max_discount REAL DEFAULT NULL,
                usage_limit INTEGER NOT NULL DEFAULT 100,
                times_used INTEGER NOT NULL DEFAULT 0,
                expires_at DATE DEFAULT NULL,
                status TEXT NOT NULL DEFAULT 'active',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS orders (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                order_number TEXT NOT NULL UNIQUE,
                user_id INTEGER,
                customer_name TEXT NOT NULL,
                customer_email TEXT NOT NULL,
                customer_phone TEXT,
                subtotal REAL NOT NULL DEFAULT 0.0,
                coupon_code TEXT,
                discount_amount REAL NOT NULL DEFAULT 0.0,
                tax_amount REAL NOT NULL DEFAULT 0.0,
                total_amount REAL NOT NULL DEFAULT 0.0,
                currency TEXT NOT NULL DEFAULT 'USD',
                payment_gateway TEXT NOT NULL DEFAULT 'mock',
                transaction_id TEXT,
                payment_status TEXT NOT NULL DEFAULT 'pending',
                order_status TEXT NOT NULL DEFAULT 'processing',
                refund_reason TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS order_items (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                order_id INTEGER NOT NULL,
                product_id INTEGER NOT NULL,
                product_title TEXT NOT NULL,
                price REAL NOT NULL,
                download_token TEXT NOT NULL UNIQUE,
                download_count INTEGER NOT NULL DEFAULT 0,
                max_downloads INTEGER NOT NULL DEFAULT 10,
                download_expiry DATETIME,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS support_tickets (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                ticket_number TEXT NOT NULL UNIQUE,
                user_id INTEGER,
                name TEXT NOT NULL,
                email TEXT NOT NULL,
                subject TEXT NOT NULL,
                message TEXT NOT NULL,
                priority TEXT NOT NULL DEFAULT 'medium',
                status TEXT NOT NULL DEFAULT 'open',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS support_replies (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                ticket_id INTEGER NOT NULL,
                user_id INTEGER,
                message TEXT NOT NULL,
                is_admin INTEGER NOT NULL DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS faqs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                question TEXT NOT NULL,
                answer TEXT NOT NULL,
                category TEXT NOT NULL DEFAULT 'General',
                sort_order INTEGER NOT NULL DEFAULT 0,
                status TEXT NOT NULL DEFAULT 'active',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS settings (
                setting_key TEXT PRIMARY KEY,
                setting_value TEXT,
                setting_group TEXT NOT NULL DEFAULT 'general'
            );
        ");

        // Seed users (Admin@12345, Editor@12345, User@12345)
        $hash = password_hash('Admin@12345', PASSWORD_DEFAULT);
        $userHash = password_hash('User@12345', PASSWORD_DEFAULT);
        $editorHash = password_hash('Editor@12345', PASSWORD_DEFAULT);

        $pdo->exec("
            INSERT OR IGNORE INTO users (id, name, email, password, role, status) VALUES
            (1, 'Super Administrator', 'admin@omiiz2cx.com', '{$hash}', 'admin', 'active'),
            (2, 'Sarah Jenkins (Editor)', 'editor@omiiz2cx.com', '{$editorHash}', 'editor', 'active'),
            (3, 'Alex Johnson', 'user@omiiz2cx.com', '{$userHash}', 'customer', 'active');

            INSERT OR IGNORE INTO categories (id, name, slug, icon, description, status) VALUES
            (1, 'Admin Templates', 'admin-templates', 'fas fa-chart-pie', 'Production-ready responsive dashboards in Bootstrap 5 & Tailwind.', 'active'),
            (2, 'SaaS & Web Themes', 'saas-web-themes', 'fas fa-globe', 'High converting landing pages and modern web templates.', 'active'),
            (3, 'Mobile App Code', 'mobile-app-code', 'fas fa-mobile-alt', 'Full native iOS & Android source code in React Native and Flutter.', 'active'),
            (4, 'UI/UX Kits & Icons', 'ui-ux-icons', 'fas fa-palette', 'Figma components, 3D icons, and vector assets.', 'active'),
            (5, 'Backend & APIs', 'backend-apis', 'fas fa-server', 'Scalable microservices, REST APIs, and database boilerplates.', 'active');

            INSERT OR IGNORE INTO products (id, category_id, title, slug, short_desc, description, price, sale_price, thumbnail, demo_link, file_path, file_size, file_type, version, sales_count, status, featured) VALUES
            (1, 1, 'Nexus Admin Dashboard UI Kit', 'nexus-admin-dashboard-ui-kit', 'Ultimate Material Design Bootstrap 5 & Figma admin dashboard with 40+ charts & tables.', 'Nexus Admin is a modern, responsive, developer-friendly dashboard template built on Bootstrap 5 and Material Design.', 3499.00, 2499.00, 'assets/images/products/nexus-admin.svg', 'https://demo.nexusadmin.example.com', 'storage/downloads/nexus-admin-v2.zip', '18.4 MB', 'ZIP Archive', '2.4.0', 142, 'active', 1),
            (2, 2, 'DevCraft SaaS Landing Page Template', 'devcraft-saas-landing-page-template', 'High-conversion SaaS landing page with Vue 3, Tailwind CSS, pricing calculator & smooth motion.', 'DevCraft is engineered for developers and tech startups who need to launch fast and convert visitors into paying subscribers.', 1999.00, 999.00, 'assets/images/products/devcraft-saas.svg', 'https://demo.devcraft.example.com', 'storage/downloads/devcraft-saas-template.zip', '12.2 MB', 'ZIP Archive', '1.2.0', 98, 'active', 1),
            (3, 3, 'CryptoVault React Native Mobile App', 'cryptovault-react-native-mobile-app', 'Full iOS & Android cryptocurrency wallet application source code with biometric login.', 'Complete React Native cryptocurrency portfolio and exchange application. Comes with Expo and bare workflow support.', 4999.00, 2999.00, 'assets/images/products/cryptovault-rn.svg', 'https://demo.cryptovault.example.com', 'storage/downloads/cryptovault-rn-v1.zip', '34.8 MB', 'ZIP Archive', '3.0.0', 76, 'active', 1),
            (4, 4, 'HyperIcons 3D & Vector Icon Pack', 'hypericons-3d-vector-icon-pack', '3,200+ High-definition 3D icons, SVGs, and Figma components for apps & websites.', 'HyperIcons gives your digital products a premium 3D look. Rendered in ultra-sharp 4000x4000 PNGs, clean SVGs, and complete Figma variant components.', 999.00, 499.00, 'assets/images/products/hypericons.svg', 'https://demo.hypericons.example.com', 'storage/downloads/hypericons-pack.zip', '45.1 MB', 'ZIP Archive', '2.1.0', 215, 'active', 1),
            (5, 5, 'CloudFlow Microservices Backend Template', 'cloudflow-microservices-backend-template', 'Production-ready REST & GraphQL API architecture with Docker, JWT Auth, and Swagger.', 'Stop reinventing the backend wheel. CloudFlow gives you a turnkey microservices backend starter with clean layered architecture.', 2499.00, 1499.00, 'assets/images/products/cloudflow-backend.svg', 'https://demo.cloudflow.example.com', 'storage/downloads/cloudflow-microservices.zip', '9.8 MB', 'ZIP Archive', '1.5.0', 63, 'active', 0),
            (6, 1, 'Zenith E-Commerce Multi-Vendor Kit', 'zenith-ecommerce-multi-vendor-kit', 'Comprehensive eCommerce storefront, product catalog, cart & checkout design system.', 'Zenith is an all-in-one eCommerce design system and HTML/CSS template suite.', 3999.00, 1999.00, 'assets/images/products/zenith-ecommerce.svg', 'https://demo.zenith.example.com', 'storage/downloads/zenith-ecommerce-kit.zip', '22.0 MB', 'ZIP Archive', '2.0.0', 119, 'active', 1),
            (7, 5, 'FinBot Quantitative Crypto & Stock Trading Bot', 'finbot-quantitative-trading-bot', 'Automated quantitative trading engine with Zerodha Kite & Binance API integrations.', 'High-performance Python trading bot with moving average indicators, automated risk management stop-loss, and Telegram signals.', 5999.00, 3999.00, 'assets/images/products/cloudflow-backend.svg', 'https://demo.finbot.example.com', 'storage/downloads/cloudflow-microservices.zip', '24.5 MB', 'ZIP Archive', '3.1.0', 48, 'active', 1),
            (8, 2, 'OmniCRM Lead & Sales Automation Suite', 'omnicrm-sales-automation-suite', 'Complete customer relationship management portal with Kanban pipeline & WhatsApp API.', 'OmniCRM gives your sales team visual deal stages, pipeline drag-and-drop, email automation, and multi-agent chat.', 3499.00, 2199.00, 'assets/images/products/nexus-admin.svg', 'https://demo.omnicrm.example.com', 'storage/downloads/nexus-admin-v2.zip', '16.0 MB', 'ZIP Archive', '1.8.0', 84, 'active', 1),
            (9, 3, 'QuickCart Flutter 3 Hyperlocal Delivery App', 'quickcart-flutter-hyperlocal-delivery-app', 'Blinkit & Zepto clone source code with Customer App, Delivery Rider App & Admin Panel.', 'Production-tested Flutter 3 instant delivery platform with live GPS order tracking, Google Maps route optimization, and Razorpay integration.', 4499.00, 2899.00, 'assets/images/products/cryptovault-rn.svg', 'https://demo.quickcart.example.com', 'storage/downloads/cryptovault-rn-v1.zip', '52.0 MB', 'ZIP Archive', '2.0.0', 92, 'active', 1),
            (10, 5, 'DevOps Cloud Kubernetes & CI/CD Pipelines', 'devops-kubernetes-cicd-pipelines', 'Production Terraform, Helm charts, Dockerfiles, and GitHub Actions automation scripts.', 'Complete cloud infrastructure as code (IaC) bundle with Nginx ingress configs and Prometheus monitoring.', 1499.00, 799.00, 'assets/images/products/cloudflow-backend.svg', 'https://demo.devops.example.com', 'storage/downloads/cloudflow-microservices.zip', '8.2 MB', 'ZIP Archive', '1.4.0', 135, 'active', 0),
            (11, 5, 'MicroAuth JWT & OAuth2 Single Sign-On Microservice', 'microauth-jwt-oauth2-sso-microservice', 'High-throughput Node.js & PHP authentication microservice with 2FA & Google login.', 'Modular authentication service with rate-limiting, brute-force protection, magic link login, and biometric WebAuthn.', 799.00, 399.00, 'assets/images/products/cloudflow-backend.svg', 'https://demo.microauth.example.com', 'storage/downloads/cloudflow-microservices.zip', '5.5 MB', 'ZIP Archive', '1.1.0', 180, 'active', 0),
            (12, 4, 'Starter UI Icons & Boilerplate Pack', 'starter-ui-icons-boilerplate-pack', 'Essential starter kit with 500+ vector icons, buttons, cards, and modal components.', 'Clean, lightweight design system for beginners and indie hackers. Ready to drop into any HTML, React, or Vue website.', 399.00, 199.00, 'assets/images/products/hypericons.svg', 'https://demo.starterui.example.com', 'storage/downloads/hypericons-pack.zip', '6.0 MB', 'ZIP Archive', '1.0.0', 310, 'active', 1);

            INSERT OR IGNORE INTO coupons (id, code, type, discount_val, min_order, max_discount, usage_limit, times_used, expires_at, status) VALUES
            (1, 'WELCOME20', 'percentage', 20.00, 499.00, 1000.00, 500, 14, '2028-12-31', 'active'),
            (2, 'SUPER40', 'percentage', 40.00, 999.00, 2000.00, 200, 31, '2028-12-31', 'active'),
            (3, 'FLAT500', 'flat', 500.00, 1499.00, NULL, 100, 6, '2028-12-31', 'active');

            INSERT OR IGNORE INTO faqs (id, question, answer, category, sort_order, status) VALUES
            (1, 'How do I download my purchased products?', 'Immediately after a successful checkout, you will be redirected to the Order Success page with your instant download buttons. You can also log into your OMIIZ2CX Account anytime and access your downloads under the "My Orders" tab.', 'Downloads', 1, 'active'),
            (2, 'Can I use the code/assets in commercial client projects?', 'Yes! All digital products on OMIIZ2CX come with a standard commercial license allowing you to use them in unlimited personal and commercial client projects.', 'Licenses', 2, 'active'),
            (3, 'What payment methods do you support?', 'We accept major Credit/Debit Cards, UPI, Netbanking, PayPal, Stripe, and Razorpay. All payments are processed through secure 256-bit encrypted gateways.', 'Payments', 3, 'active'),
            (4, 'Do you provide free updates for future releases?', 'Yes, any updates, bug fixes, or new component releases for your purchased products are available to download free of charge from your order history.', 'General', 4, 'active'),
            (5, 'What is your refund policy for digital downloads?', 'Because digital items are immediately accessible upon purchase, refunds are handled on a case-by-case basis if there is a verified technical issue with the file that our support team cannot resolve within 48 hours.', 'Payments', 5, 'active');

            INSERT OR IGNORE INTO settings (setting_key, setting_value, setting_group) VALUES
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
        ");
    }
}

// Global DB accessor
function getDB(): PDO {
    return Database::getConnection();
}

// Load site settings dynamically
$pdo = getDB();
$SITE_SETTINGS = [];
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
    while ($row = $stmt->fetch()) {
        $SITE_SETTINGS[$row['setting_key']] = $row['setting_value'];
    }
} catch (Exception $e) {
    // defaults
}

function getSetting(string $key, string $default = ''): string {
    global $SITE_SETTINGS;
    return $SITE_SETTINGS[$key] ?? $default;
}
