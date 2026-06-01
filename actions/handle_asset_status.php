<?php
session_start();
require_once '../config/db.php';

// Security: Only Admins and Technicians
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] == 3) {
    die("Unauthorized");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['asset_id'])) {
    $asset_id = (int)$_POST['asset_id'];
    $new_status = $_POST['status'];

    try {
        $stmt = $pdo->prepare("UPDATE assets SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $asset_id]);
        header("Location: ../pages/asset_details.php?id=$asset_id&success=Status updated");
    } catch (PDOException $e) {
        header("Location: ../pages/asset_details.php?id=$asset_id&error=Update failed");
    }
    exit();
}