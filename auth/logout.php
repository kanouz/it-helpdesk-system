<?php
session_start();

// 1. Vider toutes les variables de session
$_SESSION = [];

// 2. Supprimer le cookie de session côté client
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 3. Détruire la session côté serveur
session_destroy();

// 4. Headers anti-cache AVANT la redirection
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: Sat, 01 Jan 2000 00:00:00 GMT");

header("Location: ../auth/login.php");
exit();