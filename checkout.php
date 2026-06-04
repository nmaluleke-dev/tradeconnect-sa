<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Check if cart is empty
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch cart items and calculate total
$cart_items = [];
$total = 0;
$seller_id = null;

$product_ids = array_keys($_SESSION['cart']);
$placeholders = implode(',', array_fill(0, count($product_ids), '?'));

$sql = "SELECT p.*, u.username as seller_name 
        FROM products p 
        JOIN users u ON p.seller_id = u.user_id 
        WHERE p.product_id IN ($placeholders)";

$stmt = $conn->prepare($sql);
$types = str_repeat('i', count($product_ids));
$stmt->bind_param($types, ...$product_ids);
$stmt->execute();
$result = $stmt->get_result();

while ($product = $result->fetch_assoc()) {
    $product['quantity'] = $_SESSION['cart'][$product['product_id']];
    $product['subtotal'] = $product['price'] * $product['quantity'];
    $total += $product['subtotal'];
    $cart_items[] = $product;
    $seller_id = $product['seller_id']; // For demo, assuming single seller
}

// Handle order submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $delivery_address = trim($_POST['delivery_address']);
    $payment_method = $_POST['payment_method'];
    $delivery_method = $_POST['delivery_method'];
    
    // DEMO PAYMENT SIMULATION
    $payment_status = 'paid'; // In demo, all payments succeed
    $payment_reference = 'DEMO-' . strtoupper(uniqid());
    
    // Insert order
    $order_sql = "INSERT INTO orders (buyer_id, seller_id, total_amount, payment_method, payment_status, 
                  delivery_address, delivery_method, order_status, payment_reference) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, 'confirmed', ?)";
    $order_stmt = $conn->prepare($order_sql);
    $order_stmt->bind_param("iidsssss", $user_id, $seller_id, $total, $payment_method, 
                           $payment_status, $delivery_address, $delivery_method, $payment_reference);
    
    if ($order_stmt->execute()) {
        $order_id = $conn->insert_id;
        
        // Insert order items
        foreach ($cart_items as $item) {
            $item_sql = "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)";
            $item_stmt = $conn->prepare($item_sql);
            $item_stmt->bind_param("iiid", $order_id, $item['product_id'], $item['quantity'], $item['price']);
            $item_stmt->execute();
        }
        
        // Insert payment transaction record
        $trans_sql = "INSERT INTO payment_transactions (order_id, payment_method, transaction_reference, 
                      amount, status, gateway_response) VALUES (?, ?, ?, ?, 'completed', 'DEMO: Payment simulated successfully')";
        $trans_stmt = $conn->prepare($trans_sql);
        $trans_stmt->bind_param("issd", $order_id, $payment_method, $payment_reference, $total);
        $trans_stmt->execute();
        
        // Clear cart
        unset($_SESSION['cart']);
        
        // Redirect to success page
        header("Location: order-success.php?order_id=$order_id");
        exit();
    }
}

$page_title = "Checkout";
include 'includes/header.php';
?>

<div class="container my-5">
    <h1 class="mb-4"><i class="bi bi-credit-card"></i> Checkout</h1>

    <div class="row">
        <!-- Checkout Form -->
        <div class="col-lg-7">
            <form method="POST" action="" class="needs-validation" novalidate>
                <!-- Delivery Information -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-truck"></i> Delivery Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Delivery Address *</label>
                            <textarea class="form-control" name="delivery_address" rows="3" required 
                                      placeholder="Enter your full delivery address"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Delivery Method *</label>
                            <select class="form-select" name="delivery_method" required>
                                <option value="">Select delivery method...</option>
                                <option value="home_delivery">Home Delivery (FREE)</option>
                                <option value="pickup_point">Collection Point (FREE)</option>
                                <option value="self_collection">Self Collection from Seller (FREE)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Payment Method -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-wallet2"></i> Payment Method</h5>
                    </div>
                    <div class="card-body">
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="radio" name="payment_method" 
                                   id="mobile_money" value="mobile_money" checked>
                            <label class="form-check-label" for="mobile_money">
                                <i class="bi bi-phone text-success"></i> <strong>Mobile Money</strong>
                                <small class="d-block text-muted">MTN MoMo, Vodacom M-Pesa</small>
                            </label>
                        </div>

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="radio" name="payment_method" 
                                   id="card" value="card">
                            <label class="form-check-label" for="card">
                                <i class="bi bi-credit-card text-primary"></i> <strong>Credit/Debit Card</strong>
                                <small class="d-block text-muted">Visa, Mastercard</small>
                            </label>
                        </div>

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="radio" name="payment_method" 
                                   id="bank_transfer" value="bank_transfer">
                            <label class="form-check-label" for="bank_transfer">
                                <i class="bi bi-bank text-info"></i> <strong>Bank Transfer</strong>
                                <small class="d-block text-muted">EFT, Instant EFT</small>
                            </label>
                        </div>

                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="payment_method" 
                                   id="cash_on_delivery" value="cash_on_delivery">
                            <label class="form-check-label" for="cash_on_delivery">
                                <i class="bi bi-cash text-warning"></i> <strong>Cash on Delivery</strong>
                                <small class="d-block text-muted">Pay when you receive</small>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Terms and Place Order -->
                <div class="card">
                    <div class="card-body">
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="terms" required>
                            <label class="form-check-label" for="terms">
                                I agree to the <a href="#">Terms and Conditions</a>
                            </label>
                        </div>

                        <button type="submit" name="place_order" class="btn btn-success btn-lg w-100">
                            <i class="bi bi-check-circle"></i> Place Order
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Order Summary -->
        <div class="col-lg-5">
            <div class="card sticky-top" style="top: 20px;">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0">Order Summary</h5>
                </div>
                <div class="card-body">
                    <?php foreach ($cart_items as $item): ?>
                        <div class="d-flex justify-content-between mb-2">
                            <div>
                                <p class="mb-0"><?php echo htmlspecialchars($item['product_name']); ?></p>
                                <small class="text-muted">Qty: <?php echo $item['quantity']; ?> × R <?php echo number_format($item['price'], 2); ?></small>
                            </div>
                            <strong>R <?php echo number_format($item['subtotal'], 2); ?></strong>
                        </div>
                    <?php endforeach; ?>

                    <hr>

                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal:</span>
                        <span>R <?php echo number_format($total, 2); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Delivery:</span>
                        <span class="text-success">FREE</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Payment Processing:</span>
                        <span class="text-success">FREE (Demo)</span>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between mb-3">
                        <strong class="h5">Total:</strong>
                        <strong class="h5 text-success">R <?php echo number_format($total, 2); ?></strong>
                    </div>

                    <div class="alert alert-warning">
                        <small>
                            <i class="bi bi-shield-check"></i> <strong>Demo Mode Active</strong><br>
                            This is a simulated payment. No charges will be made.
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>