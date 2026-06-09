<?php
session_start();
require_once '../config/db.php';

// التأكد من أن المستخدم مسؤول أو تقني
if (!isset($_SESSION['user_id']) || ($_SESSION['role_id'] != 1 && $_SESSION['role_id'] != 2)) {
    header("Location: ../pages/dashboard.php");
    exit();
}

// --- 1. عملية إضافة مزود جديد (Add) ---
if (isset($_POST['add_supplier'])) {
    // CSRF Verification
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF Token validation failed.");
    }

    // تنظيف البيانات (Sanitization)
    $name = htmlspecialchars($_POST['name']);
    $contact_name = htmlspecialchars($_POST['contact_name']);
    $email = htmlspecialchars($_POST['email']);
    $phone = htmlspecialchars($_POST['phone']);
    $address = htmlspecialchars($_POST['address']);

    // المعطيات الجديدة
    $category = $_POST['category'] ?? 'Hardware'; 
    $rating = (int)($_POST['rating'] ?? 5);

    try {
        $sql = "INSERT INTO suppliers (name, contact_name, email, phone, address, category, rating)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        if ($stmt->execute([$name, $contact_name, $email, $phone, $address, $category, $rating])) {
            $new_id = $pdo->lastInsertId();
            logAction($pdo, $_SESSION['user_id'], 'CREATE', 'Supplier', $new_id, "Added new supplier: $name");
        }

        // العودة لصفحة المزودين مع رسالة نجاح
        header("Location: ../pages/suppliers.php?msg=supplier_added");
    } catch (PDOException $e) {
        // في حالة وجود خطأ
        header("Location: ../pages/suppliers.php?error=" . urlencode($e->getMessage()));
    }
    exit();
}

// --- 2. عملية تحديث مزود (Update) ---
if (isset($_POST['update_supplier'])) {
    // CSRF Verification
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF Token validation failed.");
    }

    $id = $_POST['supplier_id'];
    // تنظيف البيانات (Sanitization)
    $name = htmlspecialchars($_POST['name']);
    $contact_name = htmlspecialchars($_POST['contact_name']);
    $email = htmlspecialchars($_POST['email']);
    $phone = htmlspecialchars($_POST['phone']);
    $address = htmlspecialchars($_POST['address']);
    $category = $_POST['category'];
    $rating = (int)$_POST['rating'];

    try {
        $sql = "UPDATE suppliers SET name = ?, contact_name = ?, email = ?, phone = ?, address = ?, category = ?, rating = ? WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        if ($stmt->execute([$name, $contact_name, $email, $phone, $address, $category, $rating, $id])) {
            logAction($pdo, $_SESSION['user_id'], 'UPDATE', 'Supplier', $id, "Updated supplier: $name");
        }

        header("Location: ../pages/suppliers.php?msg=supplier_updated");
    } catch (PDOException $e) {
        header("Location: ../pages/suppliers.php?error=" . urlencode($e->getMessage()));
    }
    exit();
}

// --- 3. عملية حذف مزود (Delete) ---
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    // الحماية: الآدمين فقط من يمكنهم الحذف
    if ($_SESSION['role_id'] != 1) {
        header("Location: ../pages/suppliers.php?error=unauthorized");
        exit();
    }

    $id = (int)$_GET['id'];

    try {
        $stmt = $pdo->prepare("DELETE FROM suppliers WHERE id = ?");
        $stmt->execute([$id]);
        logAction($pdo, $_SESSION['user_id'], 'DELETE', 'Supplier', $id, "Deleted supplier ID: $id");

        header("Location: ../pages/suppliers.php?msg=supplier_deleted");
    } catch (PDOException $e) {
        // إذا كان مرتبطاً بأصول أو تذاكر
        header("Location: ../pages/suppliers.php?error=linked_data");
    }
    exit();
}

// إذا تم الدخول للملف بشكل مباشر دون إرسال بيانات
header("Location: ../pages/suppliers.php");
exit();