<?php
require_once '../config/session_guard.php';
require_once '../config/db.php';

// 1. حماية الملف: فقط الآدمين
if ($_SESSION['role_id'] != 1) {
    die("Access Denied!");
}

// 2. إضافة مستخدم جديد
if (isset($_POST['add_user'])) {
    // CSRF Verification
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF Token validation failed.");
    }

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role_id = $_POST['role_id'];

    // التأكد من أن الإيميل غير موجود مسبقاً
    $checkEmail = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $checkEmail->execute([$email]);
    
    if ($checkEmail->rowCount() > 0) {
        header("Location: users.php?error=Email already exists!");
        exit();
    }

    $password_hashed = password_hash($password, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role_id) VALUES (?, ?, ?, ?)");
    if ($stmt->execute([$name, $email, $password_hashed, $role_id])) {
        $new_user_id = $pdo->lastInsertId();
        logAction($pdo, $_SESSION['user_id'], 'CREATE', 'User', $new_user_id, "Created new user: $email");
        header("Location: users.php?success=User added successfully");
    } else {
        header("Location: users.php?error=Something went wrong");
    }
    exit();
}

// 3. مسح مستخدم
if (isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    
    if ($id == $_SESSION['user_id']) {
        header("Location: users.php?error=You cannot delete yourself!");
        exit();
    }

    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$id]);
    
    logAction($pdo, $_SESSION['user_id'], 'DELETE', 'User', $id, "Deleted user ID: $id");
    header("Location: users.php?success=User deleted");
    exit();
}

// 4. تحديث مستخدم (تم التعديل ليشمل الإيميل)
if (isset($_POST['update_user'])) {
    // CSRF Verification
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF Token validation failed.");
    }

    $id = $_POST['user_id'];
    $name = trim($_POST['name']);
    $email = trim($_POST['email']); // الإيميل الجديد من الفورم
    $role_id = $_POST['role_id'];
    $new_password = $_POST['new_password'];

    try {
        // التحقق واش الإيميل الجديد مستعمل من طرف شخص آخر
        $checkEmail = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $checkEmail->execute([$email, $id]);
        
        if ($checkEmail->rowCount() > 0) {
            header("Location: users.php?error=This email is already taken!");
            exit();
        }

        if (!empty($new_password)) {
            // تحديث كل شيء بما في ذلك الباسورد
            $password_hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, role_id = ?, password = ? WHERE id = ?");
            $stmt->execute([$name, $email, $role_id, $password_hashed, $id]);
        } else {
            // تحديث البيانات بدون تغيير الباسورد
            $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, role_id = ? WHERE id = ?");
            $stmt->execute([$name, $email, $role_id, $id]);
        }
        logAction($pdo, $_SESSION['user_id'], 'UPDATE', 'User', $id, "Updated user ID: $id (Name: $name, Email: $email, Role: $role_id)");
        
        header("Location: users.php?success=User updated successfully");
    } catch (PDOException $e) {
        header("Location: users.php?error=Update failed: " . $e->getMessage());
    }
    exit();
}
?>