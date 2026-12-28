<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

/* ================= CUSTOMER AUTH ================= */

function current_user(): ?array
{
    static $cached = false;
    if ($cached !== false) {
        return $cached;
    }

    $uid = (int)($_SESSION['user_id'] ?? 0);
    if ($uid <= 0) {
        $cached = null;
        return null;
    }

    $conn = get_db();
    $stmt = $conn->prepare('SELECT id, username, full_name, email, phone, is_active, created_at FROM users WHERE id = ? LIMIT 1');
    if (!$stmt) {
        $cached = null;
        return null;
    }
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $res = $stmt->get_result();
    $user = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if (!$user || (int)$user['is_active'] !== 1) {
        logout_user();
        $cached = null;
        return null;
    }

    $cached = $user;
    return $cached;
}

function is_user_logged_in(): bool
{
    return current_user() !== null;
}

function require_user(string $redirectTo = 'Login_singup.php'): array
{
    $user = current_user();
    if (!$user) {
        $returnUrl = $_SERVER['REQUEST_URI'] ?? 'index.php';
        $_SESSION['_after_login_redirect'] = $returnUrl;
        flash('auth', 'Please log in to continue.', 'info');
        redirect($redirectTo);
    }
    return $user;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_username'] = (string)$user['username'];
    $_SESSION['user_email'] = (string)$user['email'];
    $_SESSION['user_name'] = (string)($user['full_name'] ?: $user['username']);
    unset($_SESSION['_csrf_token']);
    csrf_token();
}

function logout_user(): void
{
    unset(
        $_SESSION['user_id'],
        $_SESSION['user_username'],
        $_SESSION['user_email'],
        $_SESSION['user_name'],
        $_SESSION['applied_coupon']
    );
    if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

/* ================= ADMIN AUTH (COMPLETELY SEPARATE) ================= */

function current_admin(): ?array
{
    static $cached = false;
    if ($cached !== false) {
        return $cached;
    }

    if (empty($_SESSION['admin_logged_in']) || empty($_SESSION['admin_id'])) {
        $cached = null;
        return null;
    }

    $aid = (int)$_SESSION['admin_id'];
    $conn = get_db();
    $stmt = $conn->prepare('SELECT id, username, full_name, email, role, is_active, last_login_at FROM admins WHERE id = ? LIMIT 1');
    if (!$stmt) {
        $cached = null;
        return null;
    }
    $stmt->bind_param('i', $aid);
    $stmt->execute();
    $res = $stmt->get_result();
    $admin = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if (!$admin || (int)($admin['is_active'] ?? 1) !== 1) {
        logout_admin();
        $cached = null;
        return null;
    }

    $cached = $admin;
    return $cached;
}

function require_admin(bool $asJson = false): array
{
    $admin = current_admin();
    if (!$admin) {
        if ($asJson) {
            json_response(['ok' => false, 'error' => 'Admin authentication required.'], 401);
        }
        redirect('login.php');
    }
    return $admin;
}

function login_admin(array $admin): void
{
    session_regenerate_id(true);
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_id'] = (int)$admin['id'];
    $_SESSION['admin_username'] = (string)$admin['username'];
    $_SESSION['admin_role'] = (string)($admin['role'] ?? 'super_admin');

    $conn = get_db();
    $aid = (int)$admin['id'];
    $stmt = $conn->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = ?');
    if ($stmt) {
        $stmt->bind_param('i', $aid);
        $stmt->execute();
        $stmt->close();
    }
    unset($_SESSION['_csrf_token']);
    csrf_token();
}

function logout_admin(): void
{
    unset(
        $_SESSION['admin_logged_in'],
        $_SESSION['admin_id'],
        $_SESSION['admin_username'],
        $_SESSION['admin_role']
    );
    if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}
