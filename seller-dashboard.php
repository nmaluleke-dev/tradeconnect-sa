<?php
require_once 'config.php';

// Check if user is logged in and is a seller
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'seller') {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// Handle Add Product with Image Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $product_name = trim($_POST['product_name']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $stock_quantity = intval($_POST['stock_quantity']);
    $category_id = intval($_POST['category_id']);
    $condition_type = $_POST['condition_type'];
    $location_township = trim($_POST['location_township']);
    $location_province = trim($_POST['location_province']);
    
    // Handle image upload
    $image_url = null;
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['product_image']['tmp_name'];
        $file_name = $_FILES['product_image']['name'];
        $file_size = $_FILES['product_image']['size'];
        $file_error = $_FILES['product_image']['error'];
        
        // Validate file type
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file_tmp);
        finfo_close($finfo);
        
        if (!in_array($mime_type, $allowed_types)) {
            $error_message = "Invalid file type. Only JPG, PNG, GIF, and WebP images are allowed.";
        } elseif ($file_size > 5242880) { // 5MB limit
            $error_message = "File size exceeds 5MB limit.";
        } else {
            // Generate unique filename
            $file_ext = pathinfo($file_name, PATHINFO_EXTENSION);
            $unique_name = 'product_' . time() . '_' . uniqid() . '.' . $file_ext;
            $upload_path = 'images/' . $unique_name;
            $full_path = __DIR__ . '/images/' . $unique_name;
            
            // Create images directory if it doesn't exist
            if (!is_dir(__DIR__ . '/images/')) {
                mkdir(__DIR__ . '/images/', 0755, true);
            }
            
            // Move uploaded file
            if (move_uploaded_file($file_tmp, $full_path)) {
                $image_url = $upload_path;
            } else {
                $error_message = "Failed to upload image. Please try again.";
            }
        }
    }
    
    // Insert product into database (only if no image error)
    if (!$error_message) {
        $sql = "INSERT INTO products (seller_id, category_id, product_name, description, price, 
                stock_quantity, condition_type, image_url, location_township, location_province, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
        $stmt = $conn->prepare($sql);
        
        if ($image_url) {
            $stmt->bind_param("iissdissss", $user_id, $category_id, $product_name, $description, 
                              $price, $stock_quantity, $condition_type, $image_url, $location_township, $location_province);
        } else {
            $stmt->bind_param("iissdissss", $user_id, $category_id, $product_name, $description, 
                              $price, $stock_quantity, $condition_type, $image_url, $location_township, $location_province);
        }
        
        if ($stmt->execute()) {
            // Redirect to prevent duplicate submission on page reload
            header('Location: seller-dashboard.php?success=1');
            exit();
        } else {
            $error_message = "Failed to add product. Please try again.";
        }
        $stmt->close();
    }
}

// Check for success message from redirect
if (isset($_GET['success']) && $_GET['success'] == 1) {
    $success_message = "Product added successfully! Awaiting admin approval.";
}

// Fetch seller's products
$sql = "SELECT p.*, c.category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.category_id 
        WHERE p.seller_id = ? 
        ORDER BY p.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$products = $stmt->get_result();

// Fetch seller's sales
$sales_sql = "SELECT o.*, u.username as buyer_name 
              FROM orders o 
              JOIN users u ON o.buyer_id = u.user_id 
              WHERE o.seller_id = ? 
              ORDER BY o.created_at DESC";
$sales_stmt = $conn->prepare($sales_sql);
$sales_stmt->bind_param("i", $user_id);
$sales_stmt->execute();
$sales = $sales_stmt->get_result();

// Get all categories
$categories = $conn->query("SELECT * FROM categories ORDER BY category_name");

$page_title = "Seller Dashboard";
include 'includes/header.php';
?>

<div class="container my-5">
    <h1 class="mb-4"><i class="bi bi-shop"></i> Seller Dashboard</h1>

    <?php if (isset($success_message) && $success_message): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle"></i> <?php echo $success_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($error_message) && $error_message): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle"></i> <?php echo $error_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Sidebar -->
        <div class="col-md-3 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="text-center mb-3">
                        <i class="bi bi-person-circle text-primary" style="font-size: 4rem;"></i>
                        <h5 class="mt-2"><?php echo htmlspecialchars($_SESSION['full_name']); ?></h5>
                        <p class="text-muted mb-0">Seller Account</p>
                    </div>
                    <hr>
                    <ul class="list-unstyled">
                        <li class="mb-2">
                            <a href="#products" class="text-decoration-none text-primary fw-bold">
                                <i class="bi bi-box-seam"></i> My Products
                            </a>
                        </li>
                        <li class="mb-2">
                            <a href="#sales" class="text-decoration-none text-dark">
                                <i class="bi bi-graph-up"></i> My Sales
                            </a>
                        </li>
                        <li class="mb-2">
                            <a href="products.php" class="text-decoration-none text-dark">
                                <i class="bi bi-shop"></i> Browse Products
                            </a>
                        </li>
                        <li class="mb-2">
                            <a href="logout.php" class="text-decoration-none text-danger">
                                <i class="bi bi-box-arrow-right"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="col-md-9">
            <!-- Add Product Section -->
            <div class="card mb-4" id="products">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Add New Product</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Product Name *</label>
                                <input type="text" class="form-control" name="product_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Category *</label>
                                <select class="form-select" name="category_id" required>
                                    <option value="">Select category...</option>
                                    <?php 
                                    $categories->data_seek(0);
                                    while($cat = $categories->fetch_assoc()): 
                                    ?>
                                        <option value="<?php echo $cat['category_id']; ?>">
                                            <?php echo htmlspecialchars($cat['category_name']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description *</label>
                            <textarea class="form-control" name="description" rows="3" required></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Price (R) *</label>
                                <input type="number" class="form-control" name="price" step="0.01" min="0" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Stock Quantity *</label>
                                <input type="number" class="form-control" name="stock_quantity" min="1" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Condition *</label>
                                <select class="form-select" name="condition_type" required>
                                    <option value="">Select...</option>
                                    <option value="new">New</option>
                                    <option value="used">Used</option>
                                    <option value="refurbished">Refurbished</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Township/Area *</label>
                                <input type="text" class="form-control" name="location_township" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Province *</label>
                                <select class="form-select" name="location_province" required>
                                    <option value="">Select province...</option>
                                    <option value="Gauteng">Gauteng</option>
                                    <option value="Western Cape">Western Cape</option>
                                    <option value="KwaZulu-Natal">KwaZulu-Natal</option>
                                    <option value="Eastern Cape">Eastern Cape</option>
                                    <option value="Free State">Free State</option>
                                    <option value="Limpopo">Limpopo</option>
                                    <option value="Mpumalanga">Mpumalanga</option>
                                    <option value="North West">North West</option>
                                    <option value="Northern Cape">Northern Cape</option>
                                </select>
                            </div>
                        </div>

                        <!-- Product Image Upload -->
                        <div class="mb-3">
                            <label class="form-label">Product Image (Optional)</label>
                            <input type="file" class="form-control" name="product_image" accept="image/jpeg,image/png,image/gif,image/webp">
                            <small class="text-muted">Allowed formats: JPG, PNG, GIF, WebP (Max 5MB)</small>
                            <div id="imagePreview" style="margin-top: 10px;"></div>
                        </div>

                        <button type="submit" name="add_product" class="btn btn-primary">
                            <i class="bi bi-plus-circle"></i> Add Product
                        </button>
                    </form>
                </div>
            </div>

            <!-- My Products List -->
            <div class="card mb-4">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0"><i class="bi bi-box-seam"></i> My Products</h5>
                </div>
                <div class="card-body">
                    <?php if ($products->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Category</th>
                                        <th>Price</th>
                                        <th>Stock</th>
                                        <th>Image</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($product = $products->fetch_assoc()): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($product['product_name']); ?></strong>
                                                <br><small class="text-muted"><?php echo htmlspecialchars(substr($product['description'], 0, 50)); ?>...</small>
                                            </td>
                                            <td><?php echo htmlspecialchars($product['category_name'] ?? 'N/A'); ?></td>
                                            <td>R <?php echo number_format($product['price'], 2); ?></td>
                                            <td><?php echo $product['stock_quantity']; ?></td>
                                            <td>
                                                <?php if ($product['image_url']): ?>
                                                    <span class="badge bg-success">
                                                        <i class="bi bi-image"></i> Yes
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning">
                                                        <i class="bi bi-image"></i> No
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php
                                                $status_class = [
                                                    'pending' => 'warning',
                                                    'approved' => 'success',
                                                    'rejected' => 'danger',
                                                    'sold' => 'secondary'
                                                ];
                                                $class = $status_class[$product['status']] ?? 'secondary';
                                                ?>
                                                <span class="badge bg-<?php echo $class; ?>">
                                                    <?php echo ucfirst($product['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M d, Y', strtotime($product['created_at'])); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted text-center py-3">You haven't listed any products yet.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- My Sales -->
            <div class="card" id="sales">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-graph-up"></i> My Sales</h5>
                </div>
                <div class="card-body">
                    <?php if ($sales->num_rows > 0): ?>
                        <?php while($sale = $sales->fetch_assoc()): ?>
                            <div class="card mb-3">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-8">
                                            <h6>Order #<?php echo $sale['order_id']; ?></h6>
                                            <p class="mb-1">
                                                <strong>Buyer:</strong> <?php echo htmlspecialchars($sale['buyer_name']); ?>
                                            </p>
                                            <p class="mb-1">
                                                <strong>Date:</strong> <?php echo date('M d, Y', strtotime($sale['created_at'])); ?>
                                            </p>
                                            <p class="mb-0">
                                                <span class="badge bg-<?php echo $sale['payment_status'] === 'paid' ? 'success' : 'warning'; ?>">
                                                    <?php echo ucfirst($sale['payment_status']); ?>
                                                </span>
                                                <span class="badge bg-info">
                                                    <?php echo ucfirst($sale['order_status']); ?>
                                                </span>
                                            </p>
                                        </div>
                                        <div class="col-md-4 text-end">
                                            <h4 class="text-success">R <?php echo number_format($sale['total_amount'], 2); ?></h4>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-muted text-center py-3">No sales yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Role Verification Modal -->
<div class="modal fade" id="roleModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title">
                    <i class="bi bi-exclamation-triangle"></i> Account Upgrade Required
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>You are currently registered as a <strong>Buyer</strong>.</p>
                <p>To start selling products on TradeConnect SA, you need to upgrade your account to a <strong>Seller</strong> account.</p>
                
                <div class="alert alert-info mb-3">
                    <i class="bi bi-info-circle"></i> <strong>Next Steps:</strong>
                    <ul class="mb-0 mt-2">
                        <li>Contact our support team to upgrade your account</li>
                        <li>Or create a new seller account</li>
                        <li>Seller accounts get access to inventory management and sales tracking</li>
                    </ul>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <a href="logout.php" class="btn btn-primary">Create Seller Account</a>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript for image preview -->
<script>
document.querySelector('input[name="product_image"]').addEventListener('change', function(e) {
    const file = e.target.files[0];
    const preview = document.getElementById('imagePreview');
    
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.innerHTML = '<img src="' + e.target.result + '" style="max-width: 200px; margin-top: 10px; border-radius: 5px;">';
        };
        reader.readAsDataURL(file);
    } else {
        preview.innerHTML = '';
    }
});
</script>

<?php include 'includes/footer.php'; ?>