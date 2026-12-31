<?php
// Simple admin auth helper
session_start();

// Load database connection
require_once __DIR__ . '/../config/database.php';

/**
 * Optionally seed an initial admin account if none exists.
 * Reads ADMIN_DEFAULT_USER and ADMIN_DEFAULT_PASSWORD from environment variables.
 * Never hardcode default credentials in source control.
 */
function ensureDefaultAdmin(PDO $pdo): void {
    $count = (int)$pdo->query("SELECT COUNT(*) FROM admin_users")->fetchColumn();
    if ($count === 0) {
        $username = getenv('ADMIN_DEFAULT_USER') ?: 'admin';
        $password = getenv('ADMIN_DEFAULT_PASSWORD') ?: '';
        if ($password === '') {
            // No default password configured; create the initial admin user manually in the database.
            return;
        }
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO admin_users (username, password_hash) VALUES (:u, :p)");
        $stmt->execute([':u' => $username, ':p' => $passwordHash]);
    }
}

function isAdminAuthenticated(): bool {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

function requireAdmin(): void {
    if (!isAdminAuthenticated()) {
        header('Location: login.php');
        exit;
    }
}

function authenticateAdmin(string $user, string $pass): bool {
    $pdo = getDBConnection();
    ensureDefaultAdmin($pdo);

    $stmt = $pdo->prepare("SELECT password_hash FROM admin_users WHERE username = :u LIMIT 1");
    $stmt->execute([':u' => $user]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row && password_verify($pass, $row['password_hash'])) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user'] = $user;
        return true;
    }
    return false;
}

