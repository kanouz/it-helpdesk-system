<?php
session_start();
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['user_id'])) {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        http_response_code(403);
        exit('Invalid request.');
    }
    $user_id = $_SESSION['user_id'];
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // 1. التحقق من تطابق المود باس الجديد مع التأكيد
    if ($new_password !== $confirm_password) {
        header("Location: ../pages/profile.php?error=passwords_dont_match");
        exit();
    }

    // 2. التحقق من طول المود باس الجديد (أمان إضافي)
    if (strlen($new_password) < 8) {
        header("Location: ../pages/profile.php?error=password_too_short");
        exit();
    }

    try {
        // 3. جلب المود باس الحالي المشفر من قاعدة البيانات
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();

        if ($user && password_verify($current_password, $user['password'])) {
            // 4. تشفير المود باس الجديد وتحديثه
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            $update_stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            if ($update_stmt->execute([$hashed_password, $user_id])) {
                header("Location: ../pages/profile.php?success=password_updated");
            } else {
                header("Location: ../pages/profile.php?error=update_failed");
            }
        } else {
            // المود باس القديم اللي دخل المستخدم غلط
            header("Location: ../pages/profile.php?error=wrong_current_password");
        }
    } catch (PDOException $e) {
        header("Location: ../pages/profile.php?error=db_error");
    }
    exit();
}
