<?php
session_start();
require_once '../config/db.php';

// Access Control: Only Admins for these actions
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
    die("Access Denied!");
}

// --- DEPARTMENT ACTIONS ---

// Add Department
if (isset($_POST['add_department'])) {
    // CSRF Verification
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF Token validation failed.");
    }

    $name = trim($_POST['name']);
    if (!empty($name)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO departments (name) VALUES (?)");
            $stmt->execute([$name]);
            
            $new_id = $pdo->lastInsertId();
            logAction($pdo, $_SESSION['user_id'], 'CREATE', 'Department', $new_id, "Added department: $name");
            
            header("Location: ../pages/organization.php?success=Department added successfully.");
        } catch (PDOException $e) {
            header("Location: ../pages/organization.php?error=Failed to add department.");
        }
    } else {
        header("Location: ../pages/organization.php?error=Department name cannot be empty.");
    }
    exit();
}

// Update Department (Logic for future edit modals)
if (isset($_POST['update_department'])) {
    // CSRF Verification
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF Token validation failed.");
    }

    $id = (int)$_POST['dept_id'];
    $name = trim($_POST['name']);
    if (!empty($name) && $id > 0) {
        try {
            $stmt = $pdo->prepare("UPDATE departments SET name = ? WHERE id = ?");
            $stmt->execute([$name, $id]);
            logAction($pdo, $_SESSION['user_id'], 'UPDATE', 'Department', $id, "Updated department name to: $name");
            
            header("Location: ../pages/organization.php?success=Department updated successfully.");
        } catch (PDOException $e) {
            header("Location: ../pages/organization.php?error=Failed to update department.");
        }
    } else {
        header("Location: ../pages/organization.php?error=Invalid department data.");
    }
    exit();
}

// --- LOCATION ACTIONS ---

// Add Location
if (isset($_POST['add_location'])) {
    // CSRF Verification
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF Token validation failed.");
    }

    $name = trim($_POST['name']);
    $dep_id = !empty($_POST['department_id']) ? (int)$_POST['department_id'] : null;
    if (!empty($name)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO locations (name, department_id) VALUES (?, ?)");
            $stmt->execute([$name, $dep_id]);
            $new_id = $pdo->lastInsertId();
            logAction($pdo, $_SESSION['user_id'], 'CREATE', 'Location', $new_id, "Added location: $name" . ($dep_id ? " (Dept ID: $dep_id)" : ""));
            
            header("Location: ../pages/organization.php?success=Location added successfully.");
        } catch (PDOException $e) {
            header("Location: ../pages/organization.php?error=Failed to add location.");
        }
    } else {
        header("Location: ../pages/organization.php?error=Location name cannot be empty.");
    }
    exit();
}

// Update Location (Logic for future edit modals)
if (isset($_POST['update_location'])) {
    // CSRF Verification
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF Token validation failed.");
    }

    $id = (int)$_POST['location_id'];
    $name = trim($_POST['name']);
    $dep_id = !empty($_POST['department_id']) ? (int)$_POST['department_id'] : null;
    if (!empty($name) && $id > 0) {
        try {
            $stmt = $pdo->prepare("UPDATE locations SET name = ?, department_id = ? WHERE id = ?");
            $stmt->execute([$name, $dep_id, $id]);
            logAction($pdo, $_SESSION['user_id'], 'UPDATE', 'Location', $id, "Updated location name to: $name" . ($dep_id ? " (Dept ID: $dep_id)" : ""));
            
            header("Location: ../pages/organization.php?success=Location updated successfully.");
        } catch (PDOException $e) {
            header("Location: ../pages/organization.php?error=Failed to update location.");
        }
    } else {
        header("Location: ../pages/organization.php?error=Invalid location data.");
    }
    exit();
}

// --- DELETE ACTIONS (GET requests) ---
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    try {
        if ($_GET['action'] == 'delete_department') {
            $stmt = $pdo->prepare("DELETE FROM departments WHERE id = ?");
            $stmt->execute([$id]);
            logAction($pdo, $_SESSION['user_id'], 'DELETE', 'Department', $id, "Deleted department ID: $id");
            header("Location: ../pages/organization.php?success=Department deleted successfully.");
        } 
        elseif ($_GET['action'] == 'delete_location') {
            $stmt = $pdo->prepare("DELETE FROM locations WHERE id = ?");
            $stmt->execute([$id]);
            logAction($pdo, $_SESSION['user_id'], 'DELETE', 'Location', $id, "Deleted location ID: $id");
            header("Location: ../pages/organization.php?success=Location deleted successfully.");
        }
    } catch (PDOException $e) {
        // Handle foreign key constraint violations
        if ($e->getCode() == '23000') { // SQLSTATE for Integrity Constraint Violation
            header("Location: ../pages/organization.php?error=Cannot delete item: It is linked to other data.");
        } else {
            header("Location: ../pages/organization.php?error=Failed to delete item.");
        }
    }
    exit();
}

// If no specific action, redirect to organization page
header("Location: ../pages/organization.php");
exit();