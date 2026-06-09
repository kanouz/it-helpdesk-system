<?php
session_start();
require_once '../config/db.php';

if (isset($_POST['register_btn'])) {
    // Verify CSRF Token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF Token validation failed.");
    }

    // 1. جمع البيانات
    $name = htmlspecialchars($_POST['name']);
    $username = htmlspecialchars($_POST['username']);
    $email = htmlspecialchars($_POST['email']);
    $dept = !empty($_POST['department_id']) ? $_POST['department_id'] : null;
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];

    // 2. التحقق من المود باس
    if ($password !== $confirm) {
        header("Location: ../auth/register.php?error=password_mismatch");
        exit();
    }

    try {
        // 3. التحقق من التكرار
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
        $check->execute([$email, $username]);
        
        if ($check->rowCount() > 0) {
            header("Location: ../auth/register.php?error=user_exists");
            exit();
        }

        // 4. تشفير المود باس
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // 5. الإدخال (حسب ترتيب الـ Structure اللي عطيتيني)
        // الأعمدة: username, name, email, password, department_id, role_id, is_active, profile_image
        $sql = "INSERT INTO users (username, name, email, password, department_id, role_id, is_active, profile_image) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $pdo->prepare($sql);

        // هنا 8 ديال القيم بالضبط باش يطابقوا الـ 8 ديال الـ علامات استفهام الفوق
        $params = [
            $username, 
            $name, 
            $email, 
            $hashed_password, 
            $dept, 
            3, // role_id (Employee)
            1, // is_active
            'default_avatar.png'
        ];

        if ($stmt->execute($params)) {
            header("Location: ../auth/login.php?success=account_created");
            exit();
        } else {
            header("Location: ../auth/register.php?error=insert_failed");
            exit();
        }

    } catch (PDOException $e) {
        // فاش تكوني كاتستيي، خلي هاد السطر خدام باش تشوفي الخطأ بعينيك
        // موراها تقدري ترجعي الـ header redirect
        die("Database Error: " . $e->getMessage());
    }
} else {
    header("Location: ../auth/register.php");
    exit();
}
?>