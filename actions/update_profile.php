<?php
session_start();
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['user_id'])) {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        http_response_code(403);
        exit('Invalid request.');
    }
    $user_id = $_SESSION['user_id'];
    $name = htmlspecialchars($_POST['name']);
    $email = htmlspecialchars($_POST['email']);
    $phone = htmlspecialchars($_POST['phone']);

    $image_name = null;
    $upload_ok = true;

    // 1. التعامل مع الصورة
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['profile_image']['tmp_name']);

        if ($_FILES['profile_image']['size'] <= 2 * 1024 * 1024 && isset($allowed[$mime])) {
            $image_name = "user_" . $user_id . "_" . bin2hex(random_bytes(8)) . "." . $allowed[$mime];
            $target = "../assets/uploads/" . $image_name;

            if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $target)) {
                // مسح الصورة القديمة فقط إذا نجح رفع الجديدة
                $old_stmt = $pdo->prepare("SELECT profile_image FROM users WHERE id = ?");
                $old_stmt->execute([$user_id]);
                $old_img = $old_stmt->fetchColumn();
                
                if ($old_img && file_exists("../assets/uploads/" . $old_img)) {
                    unlink("../assets/uploads/" . $old_img);
                }
            } else {
                $upload_ok = false;
            }
        } else {
            $upload_ok = false;
        }
    }

    // 2. تحديث قاعدة البيانات
    try {
        if (!$upload_ok) {
            header("Location: ../pages/profile.php?error=upload_failed");
            exit();
        }

        if ($image_name) {
            $sql = "UPDATE users SET name = ?, email = ?, phone = ?, profile_image = ? WHERE id = ?";
            $params = [$name, $email, $phone, $image_name, $user_id];
        } else {
            $sql = "UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?";
            $params = [$name, $email, $phone, $user_id];
        }

        $stmt = $pdo->prepare($sql);
        if ($stmt->execute($params)) {
            $_SESSION['user_name'] = $name; 
            header("Location: ../pages/profile.php?success=profile_updated");
        } else {
            header("Location: ../pages/profile.php?error=update_failed");
        }
    } catch (PDOException $e) {
        header("Location: ../pages/profile.php?error=db_error");
    }
    exit();
}
