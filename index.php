<?php
require_once 'config.php';

$page_title = "Home";
include 'includes/header.php';

// Fetch approved products for homepage
$sql = "SELECT p.*, u.username as seller_name, c.category_name 
        FROM products p 
        JOIN users u ON p.seller_id = u.user_id 
        LEFT JOIN categories c ON p.category_id = c.category_id 
        WHERE p.status = 'approved' 
        ORDER BY p.created_at DESC 
        LIMIT 8";
$result = $conn->query($sql);
$products = $result->fetch_all(MYSQLI_ASSOC);
?>

<!-- Hero Section with Features -->
<div class="bg-light py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-3 text-center">
                <i class="bi bi-lock-fill text-primary" style="font-size: 2rem;"></i>
                <h5 class="mt-3">Secure Payments</h5>
                <p class="text-muted small">Multiple payment options with buyer protection</p>
            </div>
            <div class="col-md-3 text-center">
                <i class="bi bi-truck text-primary" style="font-size: 2rem;"></i>
                <h5 class="mt-3">Township Delivery</h5>
                <p class="text-muted small">Reliable delivery to your doorstep</p>
            </div>
            <div class="col-md-3 text-center">
                <i class="bi bi-shield-check text-primary" style="font-size: 2rem;"></i>
                <h5 class="mt-3">Verified Sellers</h5>
                <p class="text-muted small">Buy from trusted community traders</p>
            </div>
            <div class="col-md-3 text-center">
                <i class="bi bi-chat-dots text-primary" style="font-size: 2rem;"></i>
                <h5 class="mt-3">Direct Contact</h5>
                <p class="text-muted small">Message sellers directly</p>
            </div>
        </div>
    </div>
</div>

<!-- Latest Products Section -->
<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-fire text-danger"></i> Latest Products</h2>
        <a href="products.php" class="btn btn-outline-primary">View All</a>
    </div>

    <?php if (!empty($products)): ?>
        <div class="row g-4">
            <?php foreach($products as $product): ?>
                <div class="col-md-6 col-lg-3">
                    <div class="card h-100 shadow-sm">
                        <div class="position-relative">
                            <?php if ($product['image_url']): ?>
                                <img src="<?php echo htmlspecialchars($product['image_url']); ?>" 
                                     class="card-img-top" 
                                     alt="<?php echo htmlspecialchars($product['product_name']); ?>" 
                                     style="height: 200px; object-fit: cover;">
                            <?php else: ?>
                                <div class="bg-light d-flex align-items-center justify-content-center" 
                                     style="height: 200px;">
                                    <i class="bi bi-image text-muted" style="font-size: 3rem;"></i>
                                </div>
                            <?php endif; ?>
                            <span class="badge bg-success position-absolute top-0 end-0 m-2">
                                <?php echo htmlspecialchars(ucfirst($product['condition_type'])); ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <h6 class="card-title text-truncate">
                                <?php echo htmlspecialchars($product['product_name']); ?>
                            </h6>
                            <p class="text-primary fw-bold mb-2">
                                R <?php echo number_format($product['price'], 2); ?>
                            </p>
                            <p class="text-muted small mb-2">
                                <i class="bi bi-geo-alt"></i> 
                                <?php echo htmlspecialchars($product['location_township']); ?>
                            </p>
                            <p class="text-muted small mb-3">
                                <i class="bi bi-person"></i> 
                                <?php echo htmlspecialchars($product['seller_name']); ?>
                            </p>
                            <a href="product-details.php?id=<?php echo $product['product_id']; ?>" 
                               class="btn btn-primary btn-sm w-100">
                                <i class="bi bi-eye"></i> View Details
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="text-center py-5">
            <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
            <h5 class="mt-3 text-muted">No products available yet. Be the first to list!</h5>
            <button type="button" class="btn btn-primary mt-3" data-action="start-selling">
                <i class="bi bi-shop"></i> Start Selling
            </button>
        </div>
    <?php endif; ?>
</div>

<!-- Call to Action Section -->
<div class="bg-primary text-white py-5 my-5">
    <div class="container text-center">
        <h2>Ready to Start Selling?</h2>
        <p class="lead mb-4">Join thousands of traders on TradeConnect SA and grow your business</p>
        <button type="button" class="btn btn-light btn-lg" data-action="start-selling">
            <i class="bi bi-shop"></i> Start Selling Now
        </button>
    </div>
</div>

<!-- Role Verification Modal -->
<div class="modal fade" id="roleModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title">
                    <i class="bi bi-exclamation-triangle"></i> Upgrade to Seller
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>You are currently registered as a <strong>Buyer</strong>.</p>
                <p>To start selling products on TradeConnect SA, you need a <strong>Seller Account</strong>.</p>
                
                <div class="alert alert-info mb-3">
                    <i class="bi bi-info-circle"></i> <strong>How to get a Seller Account:</strong>
                    <ul class="mb-0 mt-2">
                        <li>Logout and create a new account</li>
                        <li>Select "Seller" as your account type during registration</li>
                        <li>Start listing products immediately and reach buyers!</li>
                    </ul>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <a href="logout.php" class="btn btn-success">Create Seller Account</a>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const startSellingBtns = document.querySelectorAll('[data-action="start-selling"]');
    const userRole = '<?php echo isset($_SESSION['role']) ? $_SESSION['role'] : 'guest'; ?>';
    
    startSellingBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            
            // If buyer, show modal
            if (userRole === 'buyer') {
                const modal = new bootstrap.Modal(document.getElementById('roleModal'));
                modal.show();
            } 
            // If seller, go to seller dashboard
            else if (userRole === 'seller') {
                window.location.href = 'seller-dashboard.php';
            }
            // If guest, go to login
            else {
                window.location.href = 'login.php';
            }
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>