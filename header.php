<?php
# Ensure session is active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Function to safely output data
if (!function_exists('safe_output')) {
    function safe_output($data) {
        return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
    }
}

// Function to get current page name
if (!function_exists('get_current_page')) {
    function get_current_page() {
        return basename($_SERVER['PHP_SELF'], '.php');
    }
}

// Function to check if current page is active
if (!function_exists('is_active_page')) {
    function is_active_page($page) {
        return get_current_page() === $page ? 'active' : '';
    }
}

// Get page info
$current_page = get_current_page();

// Function to output the HTML header
function output_html_header($page_title = null) {
    global $current_page;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="description" content="FF Enterprise - Quality frozen food supplies, delivering excellence and preserving trust in every order.">
    <meta name="keywords" content="frozen food, food supply, quality food, enterprise, inventory management">
    <meta name="author" content="FF Enterprise">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <link rel="apple-touch-icon" href="apple-touch-icon.png">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <title><?= $page_title ? safe_output($page_title . ' - FF Enterprise') : 'FF Enterprise - Quality Frozen Food Supplies' ?></title>
    
    <style>
        /* CSS Variables for consistent theming */
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #34495e;
            --accent-color: #3498db;
            --success-color: #27ae60;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --light-color: #ecf0f1;
            --dark-color: #2c3e50;
            --muted-color: #7f8c8d;
            --bg-color: #f8f9fa;
            --border-color: #dee2e6;
            --shadow-light: 0 2px 10px rgba(0,0,0,0.1);
            --shadow-medium: 0 4px 20px rgba(0,0,0,0.15);
            --shadow-heavy: 0 8px 30px rgba(0,0,0,0.2);
            --transition: all 0.3s ease;
            --border-radius: 8px;
            --header-height: 80px;
        }

        /* Reset and base styles */
        *, *::before, *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            font-size: 16px;
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: var(--bg-color);
            color: var(--dark-color);
            line-height: 1.6;
            min-height: 100vh;
            padding-top: var(--header-height);
        }

        /* Header container */
        .header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: var(--light-color);
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow-medium);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: var(--header-height);
            z-index: 999;
            backdrop-filter: blur(10px);
        }

        /* Logo/Company section */
        .header-brand {
            display: flex;
            align-items: center;
            gap: 15px;
            text-decoration: none;
            color: inherit;
        }

        .brand-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--accent-color), #2980b9);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5em;
            color: white;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
        }

        .brand-text {
            display: flex;
            flex-direction: column;
        }

        .brand-name {
            font-size: 1.8em;
            font-weight: 700;
            letter-spacing: -0.5px;
            margin-bottom: -2px;
        }

        .brand-tagline {
            font-size: 0.85em;
            font-weight: 400;
            color: rgba(255, 255, 255, 0.8);
            font-style: italic;
        }

        /* Navigation container */
        .nav-container {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        /* Navigation menu */
        .nav-menu {
            display: flex;
            align-items: center;
            gap: 5px;
            list-style: none;
        }

        .nav-item {
            position: relative;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--light-color);
            text-decoration: none;
            padding: 10px 16px;
            border-radius: var(--border-radius);
            font-weight: 500;
            font-size: 0.95em;
            transition: var(--transition);
            position: relative;
            white-space: nowrap;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateY(-1px);
        }

        .nav-link.active {
            background: rgba(255, 255, 255, 0.2);
            font-weight: 600;
        }

        .nav-link.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 50%;
            transform: translateX(-50%);
            width: 20px;
            height: 2px;
            background: var(--accent-color);
            border-radius: 2px;
        }

        /* Mobile menu button */
        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            color: var(--light-color);
            font-size: 1.5em;
            cursor: pointer;
            padding: 8px;
            border-radius: var(--border-radius);
            transition: var(--transition);
        }

        .mobile-menu-btn:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        /* Mobile menu overlay */
        .mobile-menu-overlay {
            display: none;
            position: fixed;
            top: var(--header-height);
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 998;
        }

        .mobile-menu-overlay.active {
            display: block;
        }

        /* Mobile menu */
        .mobile-menu {
            position: fixed;
            top: var(--header-height);
            right: -100%;
            width: 280px;
            height: calc(100vh - var(--header-height));
            background: white;
            box-shadow: var(--shadow-heavy);
            transition: right 0.3s ease;
            z-index: 999;
            overflow-y: auto;
        }

        .mobile-menu.active {
            right: 0;
        }

        .mobile-menu-content {
            padding: 20px;
        }

        .mobile-nav-menu {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .mobile-nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            color: var(--dark-color);
            text-decoration: none;
            padding: 15px 20px;
            border-radius: var(--border-radius);
            font-weight: 500;
            transition: var(--transition);
        }

        .mobile-nav-link:hover {
            background: var(--bg-color);
        }

        .mobile-nav-link.active {
            background: rgba(52, 152, 219, 0.1);
            color: var(--accent-color);
            font-weight: 600;
        }

        /* Responsive design */
        @media (max-width: 768px) {
            .header {
                padding: 0 15px;
            }
            
            .brand-name {
                font-size: 1.5em;
            }
            
            .brand-tagline {
                display: none;
            }
            
            .nav-menu {
                display: none;
            }
            
            .mobile-menu-btn {
                display: block;
            }
        }

        @media (max-width: 480px) {
            .brand-icon {
                width: 40px;
                height: 40px;
                font-size: 1.2em;
            }
            
            .brand-name {
                font-size: 1.3em;
            }
            
            .mobile-menu {
                width: 100%;
            }
        }

        /* Focus styles for keyboard navigation */
        .nav-link:focus,
        .mobile-nav-link:focus,
        .mobile-menu-btn:focus {
            outline: 2px solid var(--accent-color);
            outline-offset: 2px;
        }
    </style>
</head>
<body>
    <header class="header" role="banner">
        <!-- Brand/Logo -->
        <a href="index.php" class="header-brand" aria-label="FF Enterprise Home">
            <div class="brand-icon" aria-hidden="true">
                <i class="fas fa-snowflake"></i>
            </div>
            <div class="brand-text">
                <div class="brand-name">FF Enterprise</div>
                <div class="brand-tagline">Delivering Quality, Preserving Trust</div>
            </div>
        </a>

        <!-- Desktop Navigation -->
        <div class="nav-container">
            <!-- Navigation Menu -->
            <nav class="nav-menu" role="navigation" aria-label="Main navigation">
                <ul class="nav-menu">
                    <li class="nav-item">
                        <a href="index.php" 
                           class="nav-link <?= is_active_page('index') ?>"
                           aria-current="<?= is_active_page('index') ? 'page' : 'false' ?>">
                            <i class="fas fa-home" aria-hidden="true"></i>
                            <span>Home</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="product-list.php" 
                           class="nav-link <?= is_active_page('product-list') ?>"
                           aria-current="<?= is_active_page('product-list') ? 'page' : 'false' ?>">
                            <i class="fas fa-box" aria-hidden="true"></i>
                            <span>Products</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="raw-material-list.php" 
                           class="nav-link <?= is_active_page('raw-material-list') ?>"
                           aria-current="<?= is_active_page('raw-material-list') ? 'page' : 'false' ?>">
                            <i class="fas fa-cubes" aria-hidden="true"></i>
                            <span>Raw Materials</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="supplier-list.php" 
                           class="nav-link <?= is_active_page('supplier-list') ?>"
                           aria-current="<?= is_active_page('supplier-list') ? 'page' : 'false' ?>">
                            <i class="fas fa-truck" aria-hidden="true"></i>
                            <span>Suppliers</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="product-produce.php" 
                           class="nav-link <?= is_active_page('product-status') ?>"
                           aria-current="<?= is_active_page('product-status') ? 'page' : 'false' ?>">
                            <i class="fas fa-chart-line" aria-hidden="true"></i>
                            <span>Production</span>
                        </a>
                    </li>
                </ul>
            </nav>

            <!-- Mobile menu button -->
            <button class="mobile-menu-btn" 
                    type="button" 
                    aria-label="Toggle mobile menu"
                    aria-expanded="false"
                    aria-controls="mobile-menu">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </header>

    <!-- Mobile Menu Overlay -->
    <div class="mobile-menu-overlay" id="mobile-overlay"></div>

    <!-- Mobile Menu -->
    <nav class="mobile-menu" id="mobile-menu" role="navigation" aria-label="Mobile navigation">
        <div class="mobile-menu-content">
            <!-- Mobile Navigation Links -->
            <ul class="mobile-nav-menu">
                <li>
                    <a href="index.php" class="mobile-nav-link <?= is_active_page('index') ?>">
                        <i class="fas fa-home" aria-hidden="true"></i>
                        <span>Home</span>
                    </a>
                </li>
                <li>
                    <a href="product-list.php" class="mobile-nav-link <?= is_active_page('product-list') ?>">
                        <i class="fas fa-box" aria-hidden="true"></i>
                        <span>Products</span>
                    </a>
                </li>
                <li>
                    <a href="raw-material-list.php" class="mobile-nav-link <?= is_active_page('raw-material-list') ?>">
                        <i class="fas fa-cubes" aria-hidden="true"></i>
                        <span>Raw Materials</span>
                    </a>
                </li>
                <li>
                    <a href="supplier-list.php" class="mobile-nav-link <?= is_active_page('supplier-list') ?>">
                        <i class="fas fa-truck" aria-hidden="true"></i>
                        <span>Suppliers</span>
                    </a>
                </li>
                <li>
                    <a href="product-produce.php" class="mobile-nav-link <?= is_active_page('product-status') ?>">
                        <i class="fas fa-chart-line" aria-hidden="true"></i>
                        <span>Production Status</span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    <!-- Main content wrapper -->
    <main id="main-content" role="main">

    <script>
        // Mobile menu functionality
        document.addEventListener('DOMContentLoaded', function() {
            const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
            const mobileMenu = document.getElementById('mobile-menu');
            const mobileOverlay = document.getElementById('mobile-overlay');

            // Toggle mobile menu
            function toggleMobileMenu() {
                const isOpen = mobileMenu.classList.contains('active');
                
                if (isOpen) {
                    closeMobileMenu();
                } else {
                    openMobileMenu();
                }
            }

            function openMobileMenu() {
                mobileMenu.classList.add('active');
                mobileOverlay.classList.add('active');
                mobileMenuBtn.setAttribute('aria-expanded', 'true');
                mobileMenuBtn.querySelector('i').className = 'fas fa-times';
                document.body.style.overflow = 'hidden';
            }

            function closeMobileMenu() {
                mobileMenu.classList.remove('active');
                mobileOverlay.classList.remove('active');
                mobileMenuBtn.setAttribute('aria-expanded', 'false');
                mobileMenuBtn.querySelector('i').className = 'fas fa-bars';
                document.body.style.overflow = '';
            }

            // Event listeners
            if (mobileMenuBtn) {
                mobileMenuBtn.addEventListener('click', toggleMobileMenu);
            }

            if (mobileOverlay) {
                mobileOverlay.addEventListener('click', closeMobileMenu);
            }

            // Close menu when clicking on a link
            document.querySelectorAll('.mobile-nav-link').forEach(link => {
                link.addEventListener('click', () => {
                    setTimeout(closeMobileMenu, 100);
                });
            });

            // Close menu on escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && mobileMenu.classList.contains('active')) {
                    closeMobileMenu();
                }
            });

            // Handle window resize
            window.addEventListener('resize', function() {
                if (window.innerWidth > 768 && mobileMenu.classList.contains('active')) {
                    closeMobileMenu();
                }
            });
        });
    </script>
<?php
} // End of output_html_header function

// Auto-call the function
output_html_header($page_title ?? null);
?>