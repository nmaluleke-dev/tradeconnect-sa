<?php
require_once 'config.php';

// If already logged in, redirect
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'moderator') {
        header('Location: admin/');
    } elseif ($_SESSION['role'] === 'seller') {
        header('Location: seller-dashboard.php');
    } else {
        header('Location: buyer-dashboard.php');
    }
    exit();
}

$error = '';

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        // Query database for user
        $stmt = $conn->prepare("SELECT user_id, username, email, password, full_name, role, status FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Verify password
            if (password_verify($password, $user['password'])) {
                // Check account status
                if ($user['status'] !== 'active') {
                    $error = 'Your account is not active. Please contact support.';
                } else {
                    // Login successful - set session
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['role'] = $user['role'];
                    
                    // Redirect based on role
                    if ($user['role'] === 'admin' || $user['role'] === 'moderator') {
                        header('Location: admin/');
                    } elseif ($user['role'] === 'seller') {
                        header('Location: seller-dashboard.php');
                    } else {
                        header('Location: buyer-dashboard.php');
                    }
                    exit();
                }
            } else {
                $error = 'Invalid username or password';
            }
        } else {
            $error = 'Invalid username or password';
        }
        $stmt->close();
    }
}

$page_title = "Login";
include 'includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow">
                <div class="card-body p-5">
                    <div class="text-center mb-4">
                        <i class="bi bi-person-circle text-primary" style="font-size: 4rem;"></i>
                        <h2 class="mt-3">Welcome Back!</h2>
                        <p class="text-muted">Login to TradeConnect SA</p>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="" class="needs-validation" novalidate>
                        <div class="mb-3">
                            <label class="form-label">Username or Email</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-person"></i></span>
                                <input type="text" class="form-control" name="username" required 
                                       placeholder="Enter username or email"
                                       value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" class="form-control" name="password" required 
                                       placeholder="Enter password">
                            </div>
                        </div>

                        <div class="d-grid mb-3">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="bi bi-box-arrow-in-right"></i> Login
                            </button>
                        </div>

                        <div class="text-center">
                            <p class="text-muted mb-0">
                                Don't have an account? 
                                <a href="register.php" class="text-decoration-none">Sign up here</a>
                            </p>
                        </div>
                    </form>

                    <hr class="my-4">

                    <style>
                        .demo-accounts-box {
                            position: relative;
                            z-index: 100;
                            background: #d1ecf1;
                            border: 1px solid #bee5eb;
                            border-radius: 5px;
                            padding: 15px;
                        }
                    </style>

                    <div class="demo-accounts-box">
                        <strong style="color: #004085;">Demo Accounts:</strong><br>
                        <small style="color: #004085;">
                            Admin: <code>myadmin</code> / <code>123456</code><br>
                            Buyer: <code>test@test.com</code> / <code>123456</code><br>
                            Seller: <code>testeradmin2</code> / <code>246810</code>
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

