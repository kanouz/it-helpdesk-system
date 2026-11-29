<?php
// actions/login_process.php
session_start();
require_once '../config/db.php';

if (isset($_POST['login_btn'])) {
    // Verify CSRF Token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF Token validation failed.");
    }

    $email = trim($_POST['email']);
    $password = $_POST['password'];

    try {
        // 1. Prepare query bach njib l-user b email
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        // 2. Verify ila l-user kayn w l-password s7i7
        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            // 3. Stocker l-data f Session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['role_id'] = $user['role_id'];

            // 4. Redirect based on role
            if ($user['role_id'] == 3) {
                header("Location: ../pages/my_workspace.php");
            } else {
                header("Location: ../pages/dashboard.php");
            }
            exit();

        } else {
            // Error f l-login
            header("Location: ../auth/login.php?error=1");
            exit();
        }

    } catch (PDOException $e) {
        die("Erreur de connexion : " . $e->getMessage());
    }
} else {
    header("Location: ../auth/login.php");
    exit();
}
