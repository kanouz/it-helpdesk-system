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
    <title>Create Account - IT Helpdesk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/login.css">
    <style>
        .login-card { max-width: 550px; }
        .form-label { font-size: 0.8rem; }
        .input-group-text { border-right: none; }
        .form-control { border-left: none; }
    </style>
</head>
<body>

<div class="login-card my-5">
    <div class="text-center mb-4">
        <div class="brand-logo">
            <i class="fas fa-user-plus"></i>
        </div>
        <h3 class="fw-bold text-dark">Join Our Team</h3>
        <p class="text-muted small">Create your IT Support account in seconds</p>
    </div>

    <?php if(isset($_GET['error'])): ?>
        <div class="alert alert-danger border-0 small py-2 mb-3 shadow-sm">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <?php 
                if($_GET['error'] == 'password_mismatch') echo "Passwords do not match!";
                elseif($_GET['error'] == 'user_exists') echo "Email or Username already taken!";
                else echo "Something went wrong. Check your Database!";
            ?>
        </div>
    <?php endif; ?>

    <form action="../actions/register_process.php" method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
        <div class="row g-3">
            <div class="col-md-6">
                <label for="reg_name" class="form-label fw-bold">Full Name</label>
                <div class="input-group">
                    <span class="input-group-text border-0 bg-light"><i class="fas fa-user text-muted"></i></span>
                    <input type="text" id="reg_name" name="name" class="form-control border-0 bg-light" placeholder="Enter full name" required autocomplete="name">
                </div>
            </div>

            <div class="col-md-6">
                <label for="reg_username" class="form-label fw-bold">Username</label>
                <div class="input-group">
                    <span class="input-group-text border-0 bg-light"><i class="fas fa-at text-muted"></i></span>
                    <input type="text" id="reg_username" name="username" class="form-control border-0 bg-light" placeholder="Choose username" required autocomplete="username">
                </div>
            </div>

            <div class="col-md-12">
                <label for="reg_email" class="form-label fw-bold">Professional Email</label>
                <div class="input-group">
                    <span class="input-group-text border-0 bg-light"><i class="fas fa-envelope text-muted"></i></span>
                    <input type="email" id="reg_email" name="email" class="form-control border-0 bg-light" placeholder="email@company.com" required autocomplete="email">
                </div>
            </div>

            <div class="col-md-12">
                <label for="reg_dept" class="form-label fw-bold">Department</label>
                <div class="input-group">
                    <span class="input-group-text border-0 bg-light"><i class="fas fa-building text-muted"></i></span>
                    <select id="reg_dept" name="department_id" class="form-select border-0 bg-light" required>
                        <option value="">Select Department...</option>
                        <option value="1">Information Technology</option>
                        <option value="2">Human Resources</option>
                        <option value="3">Finance</option>
                    </select>
                </div>
            </div>

            <div class="col-md-6">
                <label for="pass1" class="form-label fw-bold">Password</label>
                <div class="input-group">
                    <span class="input-group-text border-0 bg-light"><i class="fas fa-lock text-muted"></i></span>
                    <input type="password" name="password" id="pass1" class="form-control border-0 bg-light" placeholder="Min. 8 characters" minlength="8" required autocomplete="new-password">
                    <button class="btn btn-light border-0" type="button" onclick="togglePassword('pass1', this)">
                        <i class="fas fa-eye text-muted"></i>
                    </button>
                </div>
            </div>

            <div class="col-md-6">
                <label for="pass2" class="form-label fw-bold">Confirm Password</label>
                <div class="input-group">
                    <span class="input-group-text border-0 bg-light"><i class="fas fa-check-double text-muted"></i></span>
                    <input type="password" name="confirm_password" id="pass2" class="form-control border-0 bg-light" placeholder="Repeat password" required autocomplete="new-password">
                    <button class="btn btn-light border-0" type="button" onclick="togglePassword('pass2', this)">
                        <i class="fas fa-eye text-muted"></i>
                    </button>
                </div>
            </div>
        </div>

        <div class="form-check mt-4">
            <input class="form-check-input" type="checkbox" id="terms" required>
            <label class="form-check-label small text-muted" for="terms">
                I agree to the <a href="#" class="text-decoration-none">Terms of Service</a>
            </label>
        </div>

        <button type="submit" name="register_btn" class="btn btn-primary w-100 btn-login shadow-sm mt-4">
            Create Account
        </button>
    </form>

    <div class="divider"></div>
    <div class="text-center register-link">
        Already have an account? <a href="login.php">Sign In</a>
    </div>
</div>

<script>
    // وظيفة إظهار/إخفاء المود باس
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