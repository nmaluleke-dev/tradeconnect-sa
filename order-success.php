<?php
require_once 'config.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['order_id'])) {
    header('Location: index.php');
    exit();
}

$order_id = intval($_GET['order_id']);
$user_id = $_SESSION['user_id'];

// Fetch order details
$sql = "SELECT o.*, u.username as seller_name, u.phone as seller_phone 
        FROM orders o 
        JOIN users u ON o.seller_id = u.user_id 
        WHERE o.order_id = ? AND o.buyer_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: index.php');
    exit();
}

$order = $result->fetch_assoc();

$page_title = "Order Confirmed";
include 'includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <!-- Success Message -->
            <div class="text-center mb-4">
                <i class="bi bi-check-circle-fill text-success" style="font-size: 5rem;"></i>
                <h1 class="mt-3">Order Placed Successfully!</h1>
                <p class="lead text-muted">Your order has been confirmed and is being processed.</p>
            </div>

            <!-- Order Details Card -->
            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-receipt"></i> Order Details</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <p class="mb-1"><strong>Order Number:</strong></p>
                            <p class="text-primary">#<?php echo $order['order_id']; ?></p>
                        </div>
                        <div class="col-md-6">
                            <p class="mb-1"><strong>Order Date:</strong></p>
                            <p><?php echo date('F d, Y \a\t H:i', strtotime($order['created_at'])); ?></p>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <p class="mb-1"><strong>Payment Method:</strong></p>
                            <p><?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?></p>
                        </div>
                        <div class="col-md-6">
                            <p class="mb-1"><strong>Payment Status:</strong></p>
                            <p><span class="badge bg-success">PAID (Demo)</span></p>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <p class="mb-1"><strong>Payment Reference:</strong></p>
                            <p class="font-monospace small"><?php echo htmlspecialchars($order['payment_reference']); ?></p>
                        </div>
                        <div class="col-md-6">
                            <p class="mb-1"><strong>Order Status:</strong></p>
                            <p><span class="badge bg-info"><?php echo ucfirst($order['order_status']); ?></span></p>
                        </div>
                    </div>

                    <hr>

                    <div class="mb-3">
                        <p class="mb-1"><strong>Delivery Address:</strong></p>
                        <p><?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?></p>
                    </div>

                    <div class="mb-3">
                        <p class="mb-1"><strong>Delivery Method:</strong></p>
                        <p><?php echo ucfirst(str_replace('_', ' ', $order['delivery_method'])); ?></p>
                    </div>

                    <hr>

                    <div class="text-end">
                        <h4>Total Amount: <span class="text-success">R <?php echo number_format($order['total_amount'], 2); ?></span></h4>
                    </div>
                </div>
            </div>

            <!-- Seller Contact Card -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-person"></i> Seller Information</h5>
                </div>
                <div class="card-body">
                    <p class="mb-1"><strong>Seller:</strong> <?php echo htmlspecialchars($order['seller_name']); ?></p>
                    <?php if ($order['seller_phone']): ?>
                        <p class="mb-0"><strong>Contact:</strong> <?php echo htmlspecialchars($order['seller_phone']); ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Demo Payment Info -->
            <div class="alert alert-info">
                <h6><i class="bi bi-info-circle"></i> Demo Payment System</h6>
                <p class="mb-0">
                    This was a <strong>simulated payment</strong> for demonstration purposes. 
                    No actual money has been charged. In a production environment, this would 
                    integrate with real payment gateways like PayFast, Stripe, or mobile money providers.
                </p>
            </div>

            <!-- Action Buttons -->
            <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                <a href="buyer-dashboard.php" class="btn btn-primary">
                    <i class="bi bi-bag-check"></i> View My Orders
                </a>
                <a href="products.php" class="btn btn-outline-primary">
                    <i class="bi bi-shop"></i> Continue Shopping
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>