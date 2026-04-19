<?php
session_start();
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $name = htmlspecialchars($_POST['name']);
    $email = htmlspecialchars($_POST['email']);
    $phone = htmlspecialchars($_POST['phone']);

    // 1. التعامل مع الصورة (Profile Image)
    $image_name = null;
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['profile_image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            // تسمية الصورة بسمية فريدة باش ما يتغالطوش الصور
            $image_name = "user_" . $user_id . "_" . time() . "." . $ext;
            $target = "../assets/uploads/" . $image_name;

            // مسح الصورة القديمة من الـ folder إلا كانت كاينا
            $old_stmt = $pdo->prepare("SELECT profile_image FROM users WHERE id = ?");
            $old_stmt->execute([$user_id]);
            $old_img = $old_stmt->fetchColumn();
            if ($old_img && file_exists("../assets/uploads/" . $old_img)) {
                unlink("../assets/uploads/" . $old_img);
            }

            // رفع الصورة الجديدة
            move_uploaded_file($_FILES['profile_image']['tmp_name'], $target);
        }
    }

    // 2. تحديث قاعدة البيانات
    try {
        if ($image_name) {
            // إلا رفع المستخدم صورة جديدة
            $sql = "UPDATE users SET name = ?, email = ?, phone = ?, profile_image = ? WHERE id = ?";
            $params = [$name, $email, $phone, $image_name, $user_id];
        } else {
            // إلا خلى الصورة القديمة
            $sql = "UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?";
            $params = [$name, $email, $phone, $user_id];
        }

        $stmt = $pdo->prepare($sql);
        if ($stmt->execute($params)) {
            $_SESSION['user_name'] = $name; // تحديث السمية فـ السيسيون
            header("Location: ../pages/profile.php?success=profile_updated");
        } else {
            header("Location: ../pages/profile.php?error=update_failed");
        }
    } catch (PDOException $e) {
        header("Location: ../pages/profile.php?error=db_error");
    }
    exit();
}