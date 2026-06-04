<?php
require_once 'config.php';

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($product_id === 0) {
    header('Location: products.php');
    exit();
}

// Handle Add to Cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit();
    }
    
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
    
    // Initialize cart if not exists
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    // Add or update cart item
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id] += $quantity;
    } else {
        $_SESSION['cart'][$product_id] = $quantity;
    }
    
    $success_message = "Product added to cart!";
}

// Fetch product details
$sql = "SELECT p.*, u.username as seller_name, u.phone as seller_phone, u.township as seller_township, 
               u.province as seller_province, c.category_name 
        FROM products p 
        JOIN users u ON p.seller_id = u.user_id 
        LEFT JOIN categories c ON p.category_id = c.category_id 
        WHERE p.product_id = ? AND p.status = 'approved'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: products.php');
    exit();
}

$product = $result->fetch_assoc();

// Fetch reviews
$review_sql = "SELECT r.*, u.username, u.full_name 
               FROM reviews r 
               JOIN users u ON r.buyer_id = u.user_id 
               WHERE r.product_id = ? 
               ORDER BY r.created_at DESC";
$review_stmt = $conn->prepare($review_sql);
$review_stmt->bind_param("i", $product_id);
$review_stmt->execute();
$reviews = $review_stmt->get_result();

$page_title = htmlspecialchars($product['product_name']);
include 'includes/header.php';
?>

<div class="container my-5">
    <?php if (isset($success_message)): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle"></i> <?php echo $success_message; ?>
            <a href="cart.php" class="btn btn-sm btn-light ms-3">View Cart</a>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="products.php">Products</a></li>
            <li class="breadcrumb-item active"><?php echo htmlspecialchars($product['product_name']); ?></li>
        </ol>
    </nav>

    <div class="row">
        <!-- Product Image -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <?php if ($product['image_url']): ?>
                    <img src="<?php echo BASE_URL . $product['image_url']; ?>" 
                         class="card-img-top" 
                         alt="<?php echo htmlspecialchars($product['product_name']); ?>">
                <?php else: ?>
                    <div class="bg-light d-flex align-items-center justify-content-center" style="height: 400px;">
                        <i class="bi bi-image text-muted" style="font-size: 6rem;"></i>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Product Details -->
        <div class="col-md-6">
            <h1 class="mb-3"><?php echo htmlspecialchars($product['product_name']); ?></h1>
            
            <div class="mb-3">
                <span class="badge bg-success"><?php echo ucfirst($product['condition_type']); ?></span>
                <span class="badge bg-info"><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></span>
            </div>

            <h2 class="text-primary mb-4">R <?php echo number_format($product['price'], 2); ?></h2>

            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title">Description</h5>
                    <p class="card-text"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-geo-alt"></i> Location</h5>
                    <p class="mb-0">
                        <?php echo htmlspecialchars($product['location_township']); ?>, 
                        <?php echo htmlspecialchars($product['location_province']); ?>
                    </p>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-person"></i> Seller Information</h5>
                    <p class="mb-1"><strong>Seller:</strong> <?php echo htmlspecialchars($product['seller_name']); ?></p>
                    <p class="mb-1"><strong>Location:</strong> <?php echo htmlspecialchars($product['seller_township'] ?? 'N/A'); ?></p>
                    <?php if ($product['seller_phone']): ?>
                        <p class="mb-0"><strong>Contact:</strong> <?php echo htmlspecialchars($product['seller_phone']); ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Add to Cart Form -->
            <form method="POST" action="">
                <div class="mb-3">
                    <label class="form-label">Quantity</label>
                    <input type="number" class="form-control" name="quantity" value="1" min="1" 
                           max="<?php echo $product['stock_quantity']; ?>" style="width: 100px;">
                    <small class="text-muted"><?php echo $product['stock_quantity']; ?> available</small>
                </div>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <button type="submit" name="add_to_cart" class="btn btn-primary btn-lg w-100">
                        <i class="bi bi-cart-plus"></i> Add to Cart
                    </button>
                <?php else: ?>
                    <a href="login.php" class="btn btn-primary btn-lg w-100">
                        <i class="bi bi-box-arrow-in-right"></i> Login to Purchase
                    </a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Reviews Section -->
    <div class="row mt-5">
        <div class="col-12">
            <h3 class="mb-4"><i class="bi bi-star-fill text-warning"></i> Customer Reviews</h3>
            
            <?php if ($reviews->num_rows > 0): ?>
                <?php while($review = $reviews->fetch_assoc()): ?>
                    <div class="card mb-3">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <h6><?php echo htmlspecialchars($review['full_name']); ?></h6>
                                <small class="text-muted">
                                    <?php echo date('M d, Y', strtotime($review['created_at'])); ?>
                                </small>
                            </div>
                            <div class="mb-2">
                                <?php for($i = 1; $i <= 5; $i++): ?>
                                    <i class="bi bi-star<?php echo $i <= $review['rating'] ? '-fill' : ''; ?> text-warning"></i>
                                <?php endfor; ?>
                            </div>
                            <p class="mb-0"><?php echo htmlspecialchars($review['review_text']); ?></p>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="text-muted">No reviews yet. Be the first to review this product!</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>