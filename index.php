<?php
// Set page title
$page_title = "Home";

// Include header and database connection
include('header.php');
include('connection.php');

// Error reporting for development (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Function to safely output data
function safe_output_local($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

// Get production statistics
$total_products = 0;
$recent_products = [];
$low_stock_count = 0;
$total_suppliers = 0;
$total_materials = 0;

try {
    if (isset($condb) && $condb) {
        // Get total products count
        $count_result = mysqli_query($condb, "SELECT COUNT(*) as total FROM product");
        if ($count_result) {
            $total_products = mysqli_fetch_assoc($count_result)['total'];
        }
        
        // Get recent products
        $recent_query = "SELECT product_name, quantity, price, created_at 
                        FROM product 
                        ORDER BY created_at DESC 
                        LIMIT 5";
        $recent_result = mysqli_query($condb, $recent_query);
        if ($recent_result) {
            while ($row = mysqli_fetch_assoc($recent_result)) {
                $recent_products[] = $row;
            }
        }
        
        // Get low stock count
        $low_stock_result = mysqli_query($condb, "SELECT COUNT(*) as count FROM product WHERE quantity <= 10");
        if ($low_stock_result) {
            $low_stock_count = mysqli_fetch_assoc($low_stock_result)['count'];
        }
        
        // Get supplier count (adjust table name as needed)
        $supplier_result = mysqli_query($condb, "SELECT COUNT(*) as total FROM supplier");
        if ($supplier_result) {
            $total_suppliers = mysqli_fetch_assoc($supplier_result)['total'];
        }
        
        // Get raw materials count (adjust table name as needed)
        $materials_result = mysqli_query($condb, "SELECT COUNT(*) as total FROM raw_material");
        if ($materials_result) {
            $total_materials = mysqli_fetch_assoc($materials_result)['total'];
        }
    }
} catch (Exception $e) {
    // Handle error silently for statistics
    error_log("Database error: " . $e->getMessage());
}

// Current date and time
$current_date = date('l, F j, Y');
$current_time = date('g:i A');
?>

<div class="homepage-container">
    <!-- Hero Section -->
    <div class="hero-section">
        <div class="hero-content">
            <div class="company-logo">
                <i class="fas fa-snowflake"></i>
                <h1>FF Enterprise</h1>
            </div>
            
            <div class="welcome-message">
                <h2>Frozen Food Management System</h2>
                <p class="tagline">Your comprehensive solution for <strong>inventory management</strong>, delivering excellence and preserving trust in every operation.</p>
                <p class="date-time">
                    <i class="fas fa-calendar"></i> <?= $current_date ?>
                    <span class="separator">•</span>
                    <i class="fas fa-clock"></i> <?= $current_time ?>
                </p>
            </div>
        </div>
        
        <div class="hero-image">
            <i class="fas fa-industry"></i>
        </div>
    </div>

    <!-- System Overview -->
    <div class="overview-section">
        <h3><i class="fas fa-chart-bar"></i> System Overview</h3>
        
        <!-- System Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon products">
                    <i class="fas fa-box"></i>
                </div>
                <div class="stat-info">
                    <h3><?= number_format($total_products) ?></h3>
                    <p>Total Products</p>
                </div>
            </div>
            
            <div class="stat-card <?= ($low_stock_count > 0) ? 'warning' : '' ?>">
                <div class="stat-icon stock">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="stat-info">
                    <h3><?= number_format($low_stock_count) ?></h3>
                    <p>Low Stock Items</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon suppliers">
                    <i class="fas fa-truck"></i>
                </div>
                <div class="stat-info">
                    <h3><?= number_format($total_suppliers) ?></h3>
                    <p>Suppliers</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon materials">
                    <i class="fas fa-cubes"></i>
                </div>
                <div class="stat-info">
                    <h3><?= number_format($total_materials) ?></h3>
                    <p>Raw Materials</p>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="actions-section">
            <h3><i class="fas fa-rocket"></i> Quick Actions</h3>
            <div class="actions-grid">
                <a href="product-list.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-list"></i>
                    </div>
                    <h4>View Products</h4>
                    <p>Browse and manage product inventory</p>
                </a>
                
                <a href="product-add.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-plus-circle"></i>
                    </div>
                    <h4>Add Product</h4>
                    <p>Add new products to inventory</p>
                </a>
                
                <a href="raw-material-list.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-cubes"></i>
                    </div>
                    <h4>Raw Materials</h4>
                    <p>Manage raw material inventory</p>
                </a>
                
                <a href="supplier-list.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-truck"></i>
                    </div>
                    <h4>Suppliers</h4>
                    <p>Manage supplier information</p>
                </a>
                
                <a href="product-status.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h4>Production Status</h4>
                    <p>View production reports and analytics</p>
                </a>
                
                <a href="product-manage-formula.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-flask"></i>
                    </div>
                    <h4>Product Formulas</h4>
                    <p>Define and manage product manufacturing formulas</p>
                </a>
            </div>
        </div>
    </div>

    <!-- Recent Activity (if you have recent products) -->
    <?php if (!empty($recent_products)): ?>
    <div class="recent-activity">
        <h3><i class="fas fa-history"></i> Recent Products</h3>
        <div class="recent-products-grid">
            <?php foreach ($recent_products as $product): ?>
                <div class="recent-product">
                    <h4><?= safe_output_local($product['product_name']) ?></h4>
                    <p>Quantity: <?= number_format($product['quantity']) ?></p>
                    <p>Price: RM <?= number_format($product['price'], 2) ?></p>
                    <?php if (isset($product['created_at'])): ?>
                        <small>Added: <?= date('M j, Y', strtotime($product['created_at'])) ?></small>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Footer Info -->
    <div class="footer-info">
        <p>&copy; <?= date('Y') ?> FF Enterprise. All rights reserved.</p>
        <p class="tagline">Frozen Food Management System - Streamlining Operations</p>
    </div>
</div>

<style>
.homepage-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
    min-height: calc(100vh - 200px);
}

/* Hero Section */
.hero-section {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 40px;
    align-items: center;
    margin-bottom: 40px;
    padding: 40px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 20px;
    color: white;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

.company-logo {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 20px;
}

.company-logo i {
    font-size: 3em;
    color: #fff;
    filter: drop-shadow(0 0 10px rgba(255,255,255,0.3));
}

.company-logo h1 {
    font-size: 2.8em;
    margin: 0;
    font-weight: 700;
    text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
}

.welcome-message h2 {
    font-size: 2.2em;
    margin: 0 0 15px 0;
    font-weight: 600;
}

.date-time {
    display: flex;
    align-items: center;
    gap: 15px;
    font-size: 1.1em;
    opacity: 0.9;
    margin-top: 15px;
}

.separator {
    opacity: 0.6;
}

.tagline {
    font-size: 1.2em;
    line-height: 1.6;
    opacity: 0.95;
    margin-bottom: 10px;
}

.hero-image {
    text-align: center;
    opacity: 0.3;
}

.hero-image i {
    font-size: 8em;
}

/* Overview Section */
.overview-section {
    margin-bottom: 40px;
}

.overview-section > h3 {
    color: #2c3e50;
    font-size: 1.8em;
    margin-bottom: 30px;
    display: flex;
    align-items: center;
    gap: 12px;
    text-align: center;
    justify-content: center;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 25px;
    margin-bottom: 40px;
}

.stat-card {
    background: white;
    padding: 25px;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.08);
    display: flex;
    align-items: center;
    gap: 20px;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.stat-card.warning {
    border-left: 5px solid #f39c12;
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.8em;
    color: white;
}

.stat-icon.products {
    background: linear-gradient(135deg, #3498db, #2980b9);
}

.stat-icon.stock {
    background: linear-gradient(135deg, #f39c12, #e67e22);
}

.stat-icon.suppliers {
    background: linear-gradient(135deg, #9b59b6, #8e44ad);
}

.stat-icon.materials {
    background: linear-gradient(135deg, #27ae60, #229954);
}

.stat-info h3 {
    font-size: 2.2em;
    font-weight: 700;
    margin: 0;
    color: #2c3e50;
}

.stat-info p {
    margin: 5px 0 0 0;
    color: #7f8c8d;
    font-weight: 500;
}

/* Actions Section */
.actions-section h3 {
    color: #2c3e50;
    font-size: 1.5em;
    margin: 40px 0 25px 0;
    display: flex;
    align-items: center;
    gap: 10px;
    justify-content: center;
}

.actions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 20px;
    margin-bottom: 40px;
}

.action-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.08);
    text-decoration: none;
    color: inherit;
    transition: all 0.3s ease;
    border: 2px solid transparent;
}

.action-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(0,0,0,0.12);
    border-color: #3498db;
    text-decoration: none;
    color: inherit;
}

.action-icon {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, #3498db, #2980b9);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5em;
    color: white;
    margin-bottom: 15px;
}

.action-card h4 {
    margin: 0 0 8px 0;
    color: #2c3e50;
    font-size: 1.2em;
    font-weight: 600;
}

.action-card p {
    margin: 0;
    color: #7f8c8d;
    font-size: 0.95em;
    line-height: 1.4;
}

/* Recent Activity */
.recent-activity {
    margin-bottom: 40px;
}

.recent-activity h3 {
    color: #2c3e50;
    font-size: 1.5em;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 10px;
    justify-content: center;
}

.recent-products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.recent-product {
    background: white;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.08);
    border-left: 4px solid #3498db;
}

.recent-product h4 {
    color: #2c3e50;
    margin-bottom: 10px;
    font-size: 1.1em;
}

.recent-product p {
    margin: 5px 0;
    color: #7f8c8d;
}

.recent-product small {
    color: #95a5a6;
    font-style: italic;
}

/* Footer Info */
.footer-info {
    text-align: center;
    padding: 30px;
    background: #f8f9fa;
    border-radius: 10px;
    margin-top: 40px;
}

.footer-info p {
    margin: 5px 0;
    color: #6c757d;
}

.footer-info .tagline {
    font-style: italic;
    font-weight: 500;
    color: #495057;
}

/* Responsive Design */
@media (max-width: 1024px) {
    .hero-section {
        grid-template-columns: 1fr;
        text-align: center;
    }
    
    .hero-image {
        order: -1;
        margin-bottom: 20px;
    }
    
    .hero-image i {
        font-size: 4em;
    }
}

@media (max-width: 768px) {
    .homepage-container {
        padding: 15px;
    }
    
    .hero-section {
        padding: 30px 20px;
    }
    
    .company-logo h1 {
        font-size: 2.2em;
    }
    
    .welcome-message h2 {
        font-size: 1.8em;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .actions-grid {
        grid-template-columns: 1fr;
    }
    
    .recent-products-grid {
        grid-template-columns: 1fr;
    }
    
    .date-time {
        flex-direction: column;
        gap: 5px;
    }
}

@media (max-width: 480px) {
    .company-logo {
        flex-direction: column;
        gap: 10px;
    }
    
    .company-logo i {
        font-size: 2.5em;
    }
    
    .company-logo h1 {
        font-size: 1.8em;
    }
    
    .stat-card,
    .action-card,
    .recent-product {
        padding: 20px;
    }
}

/* Animation for page load */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.homepage-container > * {
    animation: fadeInUp 0.6s ease-out;
}

.homepage-container > *:nth-child(2) {
    animation-delay: 0.1s;
}

.homepage-container > *:nth-child(3) {
    animation-delay: 0.2s;
}
</style>

<script>
// Add some interactivity
document.addEventListener('DOMContentLoaded', function() {
    // Update time every minute
    function updateTime() {
        const now = new Date();
        const clockElement = document.querySelector('.date-time .fa-clock');
        if (clockElement && clockElement.nextSibling) {
            clockElement.nextSibling.textContent = ' ' + now.toLocaleTimeString('en-US', {
                hour: 'numeric',
                minute: '2-digit',
                hour12: true
            });
        }
    }
    
    // Update time every minute
    setInterval(updateTime, 60000);
    
    // Add loading states to action cards
    const actionCards = document.querySelectorAll('.action-card');
    actionCards.forEach(card => {
        card.addEventListener('click', function() {
            this.classList.add('loading');
            this.innerHTML = this.innerHTML.replace(/<i class="[^"]+"><\/i>/, '<i class="fas fa-spinner fa-spin"></i>');
        });
    });
});
</script>

</main> <!-- Close main tag from header -->
</body>
</html>