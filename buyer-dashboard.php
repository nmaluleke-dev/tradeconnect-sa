<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch user's orders
$sql = "SELECT o.*, u.username as seller_name, u.phone as seller_phone
        FROM orders o
        JOIN users u ON o.seller_id = u.user_id
        WHERE o.buyer_id = ?
        ORDER BY o.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$orders = $stmt->get_result();

$page_title = "My Orders";
include 'includes/header.php';
?>

<div class="container my-5">
    <div class="row">
        <div class="col-12">
            <h1 class="mb-4"><i class="bi bi-bag-check"></i> My Orders</h1>
        </div>
    </div>

    <div class="row">
        <!-- Sidebar -->
        <div class="col-md-3 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="text-center mb-3">
                        <i class="bi bi-person-circle text-primary" style="font-size: 4rem;"></i>
                        <h5 class="mt-2"><?php echo htmlspecialchars($_SESSION['full_name']); ?></h5>
                        <p class="text-muted mb-0">Buyer Account</p>
                    </div>
                    <hr>
                    <ul class="list-unstyled">
                        <li class="mb-2">
                            <a href="buyer-dashboard.php" class="text-decoration-none text-primary fw-bold">
                                <i class="bi bi-bag-check"></i> My Orders
                            </a>
                        </li>
                        <li class="mb-2">
                            <a href="products.php" class="text-decoration-none text-dark">
                                <i class="bi bi-shop"></i> Browse Products
                            </a>
                        </li>
                        <li class="mb-2">
                            <a href="cart.php" class="text-decoration-none text-dark">
                                <i class="bi bi-cart3"></i> Shopping Cart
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

        <!-- Orders List -->
        <div class="col-md-9">
            <?php if ($orders->num_rows > 0): ?>
                <?php while($order = $orders->fetch_assoc()): ?>
                    <div class="card mb-3">
                        <div class="card-header bg-primary text-white">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <strong>Order #<?php echo $order['order_id']; ?></strong>
                                    <span class="ms-3">
                                        <i class="bi bi-calendar"></i> 
                                        <?php echo date('M d, Y', strtotime($order['created_at'])); ?>
                                    </span>
                                </div>
                                <div class="col-md-4 text-end">
                                    <span class="badge bg-light text-dark">
                                        <?php echo ucfirst($order['order_status']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <p class="mb-1">
                                        <strong>Seller:</strong> <?php echo htmlspecialchars($order['seller_name']); ?>
                                    </p>
                                    <p class="mb-1">
                                        <strong>Payment Method:</strong> 
                                        <?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?>
                                    </p>
                                    <p class="mb-1">
                                        <strong>Delivery:</strong> 
                                        <?php echo ucfirst(str_replace('_', ' ', $order['delivery_method'])); ?>
                                    </p>
                                </div>
                                <div class="col-md-6 text-md-end">
                                    <h4 class="text-primary">R <?php echo number_format($order['total_amount'], 2); ?></h4>
                                    <p class="mb-1">
                                        <strong>Payment:</strong> 
                                        <span class="badge bg-<?php echo $order['payment_status'] === 'paid' ? 'success' : 'warning'; ?>">
                                            <?php echo ucfirst($order['payment_status']); ?>
                                        </span>
                                    </p>
                                </div>
                            </div>
                            <hr>
                            <p class="mb-0">
                                <strong>Delivery Address:</strong><br>
                                <?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?>
                            </p>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-inbox text-muted" style="font-size: 4rem;"></i>
                        <h4 class="mt-3">No Orders Yet</h4>
                        <p class="text-muted">You haven't made any purchases yet.</p>
                        <a href="products.php" class="btn btn-primary">
                            <i class="bi bi-shop"></i> Start Shopping
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>