<?php
session_start();
require_once '../config/db.php';

// Security: Only Admins and Technicians
if (!isset($_SESSION['user_id']) || ($_SESSION['role_id'] != 1 && $_SESSION['role_id'] != 2)) {
    header("Location: ../pages/dashboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['asset_id'])) {
    // CSRF Verification
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF Token validation failed.");
    }
    $asset_id = (int)$_POST['asset_id'];
    $new_status = $_POST['status'];

    try {
        $stmt = $pdo->prepare("UPDATE assets SET status = ? WHERE id = ?");
        if ($stmt->execute([$new_status, $asset_id])) {
            logAction($pdo, $_SESSION['user_id'], 'UPDATE', 'Asset Status', $asset_id, "Changed status of Asset #$asset_id to: $new_status");
        }
        header("Location: ../pages/asset_details.php?id=$asset_id&success=Status updated");
    } catch (PDOException $e) {
        header("Location: ../pages/asset_details.php?id=$asset_id&error=Update failed");
    }
    exit();
}