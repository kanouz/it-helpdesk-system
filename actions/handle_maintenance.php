<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] == 3) {
    die("Access Denied");
}

if (isset($_POST['add_log'])) {
    $asset_id = $_POST['asset_id'];
    $m_date = $_POST['maintenance_date'];
    $desc = htmlspecialchars($_POST['description']);
    $cost = $_POST['cost'];
    $perf = htmlspecialchars($_POST['performed_by']);

    try {
        $stmt = $pdo->prepare("INSERT INTO maintenance_logs (asset_id, maintenance_date, description, cost, performed_by) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$asset_id, $m_date, $desc, $cost, $perf]);
        header("Location: ../pages/asset_details.php?id=$asset_id&success=Log added");
    } catch (PDOException $e) {
        header("Location: ../pages/asset_details.php?id=$asset_id&error=" . urlencode($e->getMessage()));
    }
    exit();
}