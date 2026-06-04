<?php
require_once '../config.php';

// Check if user is admin or moderator
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'moderator')) {
    header('Location: ../login.php');
    exit();
}

$success_message = '';
$error_message = '';

// Handle Approve Product
if (isset($_GET['approve'])) {
    $product_id = intval($_GET['approve']);
    $stmt = $conn->prepare("UPDATE products SET status = 'approved' WHERE product_id = ?");
    $stmt->bind_param("i", $product_id);
    if ($stmt->execute()) {
        $success_message = "Product approved successfully!";
    } else {
        $error_message = "Failed to approve product.";
    }
}

// Handle Reject Product
if (isset($_GET['reject'])) {
    $product_id = intval($_GET['reject']);
    $stmt = $conn->prepare("UPDATE products SET status = 'rejected' WHERE product_id = ?");
    $stmt->bind_param("i", $product_id);
    if ($stmt->execute()) {
        $success_message = "Product rejected successfully!";
    } else {
        $error_message = "Failed to reject product.";
    }
}

// Handle Delete Product
if (isset($_GET['delete']) && $_SESSION['role'] === 'admin') {
    $product_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM products WHERE product_id = ?");
    $stmt->bind_param("i", $product_id);
    if ($stmt->execute()) {
        $success_message = "Product deleted successfully!";
    } else {
        $error_message = "Failed to delete product.";
    }
}

// Fetch products based on filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$sql = "SELECT p.*, u.username as seller_name, c.category_name 
        FROM products p 
        JOIN users u ON p.seller_id = u.user_id 
        LEFT JOIN categories c ON p.category_id = c.category_id";

if ($filter === 'pending') {
    $sql .= " WHERE p.status = 'pending'";
} elseif ($filter === 'approved') {
    $sql .= " WHERE p.status = 'approved'";
} elseif ($filter === 'rejected') {
    $sql .= " WHERE p.status = 'rejected'";
}

$sql .= " ORDER BY p.created_at DESC";
$products = $conn->query($sql);

$page_title = "Product Management";
include 'includes/admin_header.php';
?>

<div class="container-fluid">
    <h1 class="mb-4"><i class="bi bi-box-seam"></i> Product Management</h1>

    <?php if ($success_message): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle"></i> <?php echo $success_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error_message): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle"></i> <?php echo $error_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Filter Buttons -->
    <div class="mb-3">
        <div class="btn-group" role="group">
            <a href="products.php?filter=all" class="btn btn-<?php echo $filter === 'all' ? 'primary' : 'outline-primary'; ?>">
                All Products
            </a>
            <a href="products.php?filter=pending" class="btn btn-<?php echo $filter === 'pending' ? 'warning' : 'outline-warning'; ?>">
                Pending Approval
            </a>
            <a href="products.php?filter=approved" class="btn btn-<?php echo $filter === 'approved' ? 'success' : 'outline-success'; ?>">
                Approved
            </a>
            <a href="products.php?filter=rejected" class="btn btn-<?php echo $filter === 'rejected' ? 'danger' : 'outline-danger'; ?>">
                Rejected
            </a>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="bi bi-list"></i> Products (<?php echo $products->num_rows; ?>)</h5>
        </div>
        <div class="card-body">
            <?php if ($products->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Product</th>
                                <th>Seller</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Condition</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($product = $products->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $product['product_id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($product['product_name']); ?></strong>
                                        <br><small class="text-muted"><?php echo htmlspecialchars(substr($product['description'], 0, 50)); ?>...</small>
                                    </td>
                                    <td><?php echo htmlspecialchars($product['seller_name']); ?></td>
                                    <td><?php echo htmlspecialchars($product['category_name'] ?? 'N/A'); ?></td>
                                    <td>R <?php echo number_format($product['price'], 2); ?></td>
                                    <td><?php echo $product['stock_quantity']; ?></td>
                                    <td>
                                        <span class="badge bg-secondary">
                                            <?php echo ucfirst($product['condition_type']); ?>
                                        </span>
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
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <?php if ($product['status'] === 'pending'): ?>
                                                <a href="?approve=<?php echo $product['product_id']; ?>&filter=<?php echo $filter; ?>" 
                                                   class="btn btn-success" title="Approve">
                                                    <i class="bi bi-check-circle"></i>
                                                </a>
                                                <a href="?reject=<?php echo $product['product_id']; ?>&filter=<?php echo $filter; ?>" 
                                                   class="btn btn-danger" title="Reject">
                                                    <i class="bi bi-x-circle"></i>
                                                </a>
                                            <?php elseif ($product['status'] === 'rejected'): ?>
                                                <a href="?approve=<?php echo $product['product_id']; ?>&filter=<?php echo $filter; ?>" 
                                                   class="btn btn-success" title="Approve">
                                                    <i class="bi bi-check-circle"></i> Approve
                                                </a>
                                            <?php elseif ($product['status'] === 'approved'): ?>
                                                <a href="?reject=<?php echo $product['product_id']; ?>&filter=<?php echo $filter; ?>" 
                                                   class="btn btn-warning" title="Reject">
                                                    <i class="bi bi-x-circle"></i> Reject
                                                </a>
                                            <?php endif; ?>
                                            
                                            <?php if ($_SESSION['role'] === 'admin'): ?>
                                                <a href="?delete=<?php echo $product['product_id']; ?>&filter=<?php echo $filter; ?>" 
                                                   class="btn btn-danger" title="Delete"
                                                   onclick="return confirm('Are you sure you want to delete this product?')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-center text-muted py-4">No products found for this filter.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/admin_footer.php'; ?>