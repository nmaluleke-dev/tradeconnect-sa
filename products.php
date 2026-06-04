<?php
require_once 'config.php';

// Get search and filter parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category = isset($_GET['category']) ? intval($_GET['category']) : 0;

// Build query
$sql = "SELECT p.*, u.username as seller_name, u.township, c.category_name 
        FROM products p 
        JOIN users u ON p.seller_id = u.user_id 
        LEFT JOIN categories c ON p.category_id = c.category_id 
        WHERE p.status = 'approved'";

if (!empty($search)) {
    $search_param = "%$search%";
    $sql .= " AND (p.product_name LIKE ? OR p.description LIKE ?)";
}

if ($category > 0) {
    $sql .= " AND p.category_id = ?";
}

$sql .= " ORDER BY p.created_at DESC";

// Prepare and execute
$stmt = $conn->prepare($sql);

if (!empty($search) && $category > 0) {
    $stmt->bind_param("ssi", $search_param, $search_param, $category);
} elseif (!empty($search)) {
    $stmt->bind_param("ss", $search_param, $search_param);
} elseif ($category > 0) {
    $stmt->bind_param("i", $category);
}

$stmt->execute();
$products = $stmt->get_result();

// Get all categories for filter
$categories = $conn->query("SELECT * FROM categories ORDER BY category_name");

$page_title = "Browse Products";
include 'includes/header.php';
?>

<div class="bg-light py-4">
    <div class="container">
        <h2><i class="bi bi-grid"></i> Browse Products</h2>
        <p class="text-muted mb-0">Discover great deals from local traders</p>
    </div>
</div>

<div class="container my-4">
    <div class="row">
        <!-- Filters Sidebar -->
        <div class="col-md-3 mb-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0"><i class="bi bi-funnel"></i> Filter Products</h6>
                </div>
                <div class="card-body">
                    <form method="GET" action="products.php">
                        <div class="mb-3">
                            <label class="form-label">Search</label>
                            <input type="text" class="form-control" name="search" 
                                   placeholder="Search products..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Category</label>
                            <select class="form-select" name="category">
                                <option value="0">All Categories</option>
                                <?php while($cat = $categories->fetch_assoc()): ?>
                                    <option value="<?php echo $cat['category_id']; ?>" 
                                            <?php echo $category == $cat['category_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['category_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search"></i> Apply Filters
                        </button>
                        <a href="products.php" class="btn btn-outline-secondary w-100 mt-2">
                            <i class="bi bi-x-circle"></i> Clear Filters
                        </a>
                    </form>
                </div>
            </div>
        </div>

        <!-- Products Grid -->
        <div class="col-md-9">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <p class="text-muted mb-0">
                    <?php echo $products->num_rows; ?> product(s) found
                </p>
            </div>

            <div class="row g-4">
                <?php if ($products->num_rows > 0): ?>
                    <?php while($product = $products->fetch_assoc()): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card h-100 shadow-sm">
                                <div class="position-relative">
                                    <?php if ($product['image_url']): ?>
                                        <img src="<?php echo BASE_URL . $product['image_url']; ?>" 
                                             class="card-img-top" 
                                             alt="<?php echo htmlspecialchars($product['product_name']); ?>" 
                                             style="height: 200px; object-fit: cover;">
                                    <?php else: ?>
                                        <div class="bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                                            <i class="bi bi-image text-muted" style="font-size: 3rem;"></i>
                                        </div>
                                    <?php endif; ?>
                                    <span class="badge bg-success position-absolute top-0 end-0 m-2">
                                        <?php echo htmlspecialchars($product['condition_type']); ?>
                                    </span>
                                </div>
                                <div class="card-body">
                                    <h6 class="card-title"><?php echo htmlspecialchars($product['product_name']); ?></h6>
                                    <p class="text-primary fw-bold mb-2">R <?php echo number_format($product['price'], 2); ?></p>
                                    <p class="text-muted small mb-2">
                                        <i class="bi bi-tag"></i> <?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?>
                                    </p>
                                    <p class="text-muted small mb-2">
                                        <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($product['township'] ?? 'South Africa'); ?>
                                    </p>
                                    <p class="text-muted small mb-3">
                                        <i class="bi bi-person"></i> <?php echo htmlspecialchars($product['seller_name']); ?>
                                    </p>
                                    <a href="product-details.php?id=<?php echo $product['product_id']; ?>" 
                                       class="btn btn-primary btn-sm w-100">
                                        <i class="bi bi-eye"></i> View Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body text-center py-5">
                                <i class="bi bi-inbox text-muted" style="font-size: 4rem;"></i>
                                <h4 class="mt-3">No Products Found</h4>
                                <p class="text-muted">Try adjusting your search or filters</p>
                                <a href="products.php" class="btn btn-primary">View All Products</a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>