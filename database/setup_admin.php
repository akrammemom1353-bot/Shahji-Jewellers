<?php
declare(strict_types=1);

/**
 * Safe CLI script to create or update an admin account with a bcrypt/argon2 password hash.
 *
 * Usage:
 *   php database/setup_admin.php <username> <password> [full_name] [email] [role]
 * Example:
 *   php database/setup_admin.php admin "StrongPass#2026" "Store Admin" "admin@shahji.com" super_admin
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    die('This script can only be run from the command line.');
}

require_once dirname(__DIR__) . '/includes/db.php';

$username = trim($argv[1] ?? '');
$password = (string)($argv[2] ?? '');
$fullName = trim($argv[3] ?? 'Administrator');
$email    = trim($argv[4] ?? '');
$role     = trim($argv[5] ?? 'super_admin');

$allowedRoles = ['super_admin', 'manager', 'staff'];
if (!in_array($role, $allowedRoles, true)) {
    $role = 'super_admin';
}

if ($username === '' || strlen($password) < 8) {
    fwrite(STDERR, "Usage: php database/setup_admin.php <username> <password (min 8 chars)> [full_name] [email] [role]\n");
    exit(1);
}

$conn = get_db();
$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare('SELECT id FROM admins WHERE username = ? LIMIT 1');
$stmt->bind_param('s', $username);
$stmt->execute();
$res = $stmt->get_result();
$existing = $res ? $res->fetch_assoc() : null;
$stmt->close();

if ($existing) {
    $aid = (int)$existing['id'];
    $up = $conn->prepare('UPDATE admins SET password_hash = ?, full_name = ?, email = ?, role = ?, is_active = 1 WHERE id = ?');
    $up->bind_param('ssssi', $hash, $fullName, $email, $role, $aid);
    $ok = $up->execute();
    $up->close();
    echo $ok ? "[OK] Updated admin '{$username}' (role: {$role}).\n" : "[ERR] Failed: {$conn->error}\n";
} else {
    $ins = $conn->prepare('INSERT INTO admins (username, full_name, email, role, password_hash, is_active) VALUES (?, ?, ?, ?, ?, 1)');
    $ins->bind_param('sssss', $username, $fullName, $email, $role, $hash);
    $ok = $ins->execute();
    $ins->close();
    echo $ok ? "[OK] Created admin '{$username}' (role: {$role}).\n" : "[ERR] Failed: {$conn->error}\n";
}
