<?php
// 1. Session + anti-cache total pour bloquer le bouton retour
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// CSRF Token Generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: Sat, 01 Jan 2000 00:00:00 GMT");

// 2. Redirection inverse : déjà connecté → Dashboard
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role_id'] ?? 3;
    if ($role == 1 || $role == 2) {
        header("Location: ../pages/dashboard.php");
    } else {
        header("Location: ../pages/my_workspace.php");
    }
    exit(); // OBLIGATOIRE
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - IT Helpdesk Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/login.css">
</head>
<body>

<div class="login-card">
    <div class="text-center mb-4">
        <div class="brand-logo">
            <i class="fas fa-headset"></i>
        </div>
        <h4 class="fw-bold text-dark">Welcome Back</h4>
        <p class="text-muted small">Enter your credentials to access IT Helpdesk</p>
    </div>

    <?php if(isset($_GET['error'])): ?>
        <div class="alert alert-danger border-0 small py-2 d-flex align-items-center">
            <i class="fas fa-exclamation-circle me-2"></i>
            Invalid email or password.
        </div>
    <?php endif; ?>

    <?php if(isset($_GET['logout'])): ?>
        <div class="alert alert-info border-0 small py-2 d-flex align-items-center">
            <i class="fas fa-info-circle me-2"></i>
            You have been logged out.
        </div>
    <?php endif; ?>
    <?php if(isset($_GET['success']) && $_GET['success'] == 'account_created'): ?>
    <div class="alert alert-success border-0 small py-2 shadow-sm mb-3">
        <i class="fas fa-check-circle me-2"></i>
        Account created! Please sign in.
    </div>
<?php endif; ?>

    <form action="../actions/login_process.php" method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
        <div class="mb-3">
            <label for="login_email" class="form-label small fw-bold">Email Address</label>
            <div class="input-group">
                <span class="input-group-text bg-light border-0"><i class="fas fa-envelope text-muted small"></i></span>
                <input type="email" id="login_email" name="email" class="form-control border-0 bg-light" 
                placeholder="name@company.com" 
                value="<?php echo isset($_COOKIE['user_email']) ? htmlspecialchars($_COOKIE['user_email']) : ''; ?>" 
                required autocomplete="email">         
            </div>
        </div>

        <div class="mb-3">
            <label for="loginPass" class="form-label small fw-bold">Password</label>
            <div class="input-group">
                <span class="input-group-text bg-light border-0"><i class="fas fa-lock text-muted small"></i></span>
                <input type="password" id="loginPass" name="password" class="form-control border-0 bg-light" placeholder="••••••••" required autocomplete="current-password">
                <button class="btn btn-light border-0 bg-light" type="button" onclick="togglePassword('loginPass', this)">
                    <i class="fas fa-eye text-muted"></i>
                </button>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remember" id="rememberMe" 
                <?php echo isset($_COOKIE['user_email']) ? 'checked' : ''; ?>>
                <label class="form-check-label small text-muted" for="rememberMe">Remember me</label>
            </div>
            <!-- <a href="forgot_password.php" class="forgot-password">Forgot Password?</a> -->
        </div>

        <button type="submit" name="login_btn" class="btn btn-primary w-100 btn-login shadow-sm">
            <i class="fas fa-sign-in-alt me-2"></i> Sign In
        </button>

        <div class="divider"></div>
        <div class="text-center register-link mt-3">
         <p class="small text-muted mt-3">
          Don't have an account? <a href="register.php" class="fw-bold text-decoration-none">Sign Up</a>
          </p>
        </div>
    </form>

    <div class="divider"></div>

    <div class="text-center">
        <p class="small text-muted mb-0">Need help? Contact System Administrator</p>
    </div>
</div>

<script>
    function togglePassword(inputId, btn) {
        const input = document.getElementById(inputId);
        const icon = btn.querySelector('i');
        
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.replace('fa-eye-slash', 'fa-eye');
        }
    }
</script>
</body>
</html>