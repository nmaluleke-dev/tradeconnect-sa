<?php
require_once '../config.php';

// Check if user is admin or moderator
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'moderator')) {
    header('Location: ../login.php');
    exit();
}

$success_message = '';
$error_message = '';

// Handle Update Order Status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = intval($_POST['order_id']);
    $new_status = $_POST['order_status'];
    
    $stmt = $conn->prepare("UPDATE orders SET order_status = ? WHERE order_id = ?");
    $stmt->bind_param("si", $new_status, $order_id);
    if ($stmt->execute()) {
        $success_message = "Order status updated successfully!";
    } else {
        $error_message = "Failed to update order status.";
    }
}

// Fetch all orders
$sql = "SELECT o.*, 
        u.username as buyer_name, u.email as buyer_email, u.phone as buyer_phone,
        s.username as seller_name, s.email as seller_email
        FROM orders o
        JOIN users u ON o.buyer_id = u.user_id
        JOIN users s ON o.seller_id = s.user_id
        ORDER BY o.created_at DESC";
$orders = $conn->query($sql);

// Calculate statistics
$total_orders = $orders->num_rows;
$total_revenue = 0;
$pending_orders = 0;

$orders->data_seek(0); // Reset pointer
while ($order = $orders->fetch_assoc()) {
    if ($order['payment_status'] === 'paid') {
        $total_revenue += $order['total_amount'];
    }
    if ($order['order_status'] === 'pending') {
        $pending_orders++;
    }
}
$orders->data_seek(0); // Reset pointer again for display

$page_title = "Order Management";
include 'includes/admin_header.php';
?>

<div class="container-fluid">
    <h1 class="mb-4"><i class="bi bi-receipt"></i> Order Management</h1>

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

    <!-- Statistics -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-primary">
                <div class="card-body text-center">
                    <i class="bi bi-receipt text-primary" style="font-size: 2rem;"></i>
                    <h3 class="mt-2"><?php echo $total_orders; ?></h3>
                    <p class="text-muted mb-0">Total Orders</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-warning">
                <div class="card-body text-center">
                    <i class="bi bi-clock-history text-warning" style="font-size: 2rem;"></i>
                    <h3 class="mt-2"><?php echo $pending_orders; ?></h3>
                    <p class="text-muted mb-0">Pending Orders</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-success">
                <div class="card-body text-center">
                    <i class="bi bi-cash-stack text-success" style="font-size: 2rem;"></i>
                    <h3 class="mt-2">R <?php echo number_format($total_revenue, 2); ?></h3>
                    <p class="text-muted mb-0">Total Revenue</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Orders Table -->
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="bi bi-list"></i> All Orders</h5>
        </div>
        <div class="card-body">
            <?php if ($total_orders > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Buyer</th>
                                <th>Seller</th>
                                <th>Amount</th>
                                <th>Payment Method</th>
                                <th>Payment Status</th>
                                <th>Order Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($order = $orders->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <strong>#<?php echo $order['order_id']; ?></strong>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($order['payment_reference']); ?></small>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($order['buyer_name']); ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($order['buyer_email']); ?></small>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($order['seller_name']); ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($order['seller_email']); ?></small>
                                    </td>
                                    <td>
                                        <strong>R <?php echo number_format($order['total_amount'], 2); ?></strong>
                                    </td>
                                    <td>
                                        <?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?>
                                    </td>
                                    <td>
                                        <?php
                                        $payment_class = [
                                            'paid' => 'success',
                                            'pending' => 'warning',
                                            'failed' => 'danger',
                                            'refunded' => 'info'
                                        ];
                                        $class = $payment_class[$order['payment_status']] ?? 'secondary';
                                        ?>
                                        <span class="badge bg-<?php echo $class; ?>">
                                            <?php echo ucfirst($order['payment_status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                            <select name="order_status" class="form-select form-select-sm mb-1">
                                                <option value="pending" <?php echo $order['order_status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="confirmed" <?php echo $order['order_status'] === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                                <option value="shipped" <?php echo $order['order_status'] === 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                                <option value="delivered" <?php echo $order['order_status'] === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                                <option value="cancelled" <?php echo $order['order_status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                            </select>
                                            <button type="submit" name="update_status" class="btn btn-sm btn-primary">
                                                <i class="bi bi-check"></i> Update
                                            </button>
                                        </form>
                                    </td>
                                    <td>
                                        <?php echo date('M d, Y', strtotime($order['created_at'])); ?>
                                        <br><small class="text-muted"><?php echo date('H:i', strtotime($order['created_at'])); ?></small>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#orderModal<?php echo $order['order_id']; ?>">
                                            <i class="bi bi-eye"></i> View
                                        </button>
                                    </td>
                                </tr>

                                <!-- Order Details Modal -->
                                <div class="modal fade" id="orderModal<?php echo $order['order_id']; ?>" tabindex="-1">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header bg-primary text-white">
                                                <h5 class="modal-title">Order #<?php echo $order['order_id']; ?> Details</h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="row mb-3">
                                                    <div class="col-md-6">
                                                        <h6>Buyer Information</h6>
                                                        <p class="mb-1"><strong>Name:</strong> <?php echo htmlspecialchars($order['buyer_name']); ?></p>
                                                        <p class="mb-1"><strong>Email:</strong> <?php echo htmlspecialchars($order['buyer_email']); ?></p>
                                                        <p class="mb-1"><strong>Phone:</strong> <?php echo htmlspecialchars($order['buyer_phone'] ?? 'N/A'); ?></p>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <h6>Seller Information</h6>
                                                        <p class="mb-1"><strong>Name:</strong> <?php echo htmlspecialchars($order['seller_name']); ?></p>
                                                        <p class="mb-1"><strong>Email:</strong> <?php echo htmlspecialchars($order['seller_email']); ?></p>
                                                    </div>
                                                </div>
                                                <hr>
                                                <div class="mb-3">
                                                    <h6>Delivery Information</h6>
                                                    <p class="mb-1"><strong>Method:</strong> <?php echo ucfirst(str_replace('_', ' ', $order['delivery_method'])); ?></p>
                                                    <p class="mb-0"><strong>Address:</strong><br><?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?></p>
                                                </div>
                                                <hr>
                                                <div class="mb-3">
                                                    <h6>Payment Information</h6>
                                                    <p class="mb-1"><strong>Reference:</strong> <?php echo htmlspecialchars($order['payment_reference']); ?></p>
                                                    <p class="mb-1"><strong>Method:</strong> <?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?></p>
                                                    <p class="mb-0"><strong>Amount:</strong> R <?php echo number_format($order['total_amount'], 2); ?></p>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-center text-muted py-4">No orders yet.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/admin_footer.php'; ?>