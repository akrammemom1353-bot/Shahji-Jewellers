<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function format_inr($amount): string
{
    $symbol = app_config('currency_symbol', '₹');
    return $symbol . number_format((float)$amount, 2);
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/i', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? $text : 'item';
}

/* ================= CSRF ================= */

function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token = null): bool
{
    if ($token === null) {
        $token = $_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    }
    $sessionToken = $_SESSION['_csrf_token'] ?? '';
    if (!is_string($token) || !is_string($sessionToken) || $token === '' || $sessionToken === '') {
        return false;
    }
    return hash_equals($sessionToken, $token);
}

function require_csrf(bool $asJson = false): void
{
    if (!verify_csrf()) {
        if ($asJson) {
            json_response(['ok' => false, 'error' => 'Invalid or expired security token. Please refresh and try again.'], 419);
        }
        http_response_code(419);
        die('Invalid or expired security token. Please go back, refresh the page, and try again.');
    }
}

/* ================= FLASH MESSAGES ================= */

function flash(string $key, ?string $message = null, string $type = 'info'): ?array
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = ['message' => $message, 'type' => $type];
        return null;
    }
    if (isset($_SESSION['_flash'][$key])) {
        $val = $_SESSION['_flash'][$key];
        unset($_SESSION['_flash'][$key]);
        return $val;
    }
    return null;
}

function render_flash(string $key): string
{
    $f = flash($key);
    if (!$f) {
        return '';
    }
    $type = in_array($f['type'], ['ok', 'success', 'error', 'warning', 'info'], true) ? $f['type'] : 'info';
    $cls = ($type === 'success') ? 'ok' : $type;
    return '<div class="alert alert-' . e($cls) . '" role="alert">' . e($f['message']) . '</div>';
}

/* ================= HTTP / JSON ================= */

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function is_ajax(): bool
{
    $xhr = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
    $accept = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');
    return $xhr === 'xmlhttprequest' || strpos($accept, 'application/json') !== false;
}

function json_response(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function safe_back_url(string $fallback = 'index.php'): string
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    if ($ref === '') {
        return $fallback;
    }
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $parsed = parse_url($ref);
    if ($parsed === false || (isset($parsed['host']) && $parsed['host'] !== $host)) {
        return $fallback;
    }
    $path = $parsed['path'] ?? '';
    $query = isset($parsed['query']) ? '?' . $parsed['query'] : '';
    return ($path !== '' ? $path . $query : $fallback);
}

/* ================= IMAGES & UPLOADS ================= */

function resolve_image_url(?string $imagePath, string $prefix = '../'): string
{
    $imagePath = trim((string)$imagePath);
    if ($imagePath === '') {
        return $prefix . 'uploads/image.png';
    }
    if (preg_match('#^https?://#i', $imagePath)) {
        return $imagePath;
    }
    $normalized = ltrim(str_replace('\\', '/', $imagePath), '/');
    if (strpos($normalized, 'uploads/') === 0) {
        $filename = substr($normalized, strlen('uploads/'));
        if (is_file(SHAHJI_ROOT . '/uploads/' . $filename)) {
            return $prefix . 'uploads/' . rawurlencode($filename);
        }
    }
    if (is_file(SHAHJI_ROOT . '/uploads/' . $normalized)) {
        return $prefix . 'uploads/' . rawurlencode($normalized);
    }
    return $prefix . 'uploads/' . rawurlencode($normalized);
}

/**
 * Validate and save an uploaded image securely.
 * Returns ['ok' => true, 'filename' => '...'] or ['ok' => false, 'error' => '...'].
 */
function validate_and_upload_image(array $file, int $maxBytes = 5242880): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['ok' => false, 'error' => 'Invalid file upload payload.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors = [
            UPLOAD_ERR_INI_SIZE   => 'Uploaded file exceeds server limit.',
            UPLOAD_ERR_FORM_SIZE  => 'Uploaded file exceeds form limit.',
            UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE    => 'Please select an image file.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server temp folder missing.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
        ];
        return ['ok' => false, 'error' => $errors[$file['error']] ?? 'Upload failed.'];
    }
    if ((int)$file['size'] <= 0 || (int)$file['size'] > $maxBytes) {
        return ['ok' => false, 'error' => 'Image size must be under ' . round($maxBytes / 1048576, 1) . ' MB.'];
    }

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!is_string($mime) || !isset($allowedMimes[$mime])) {
        return ['ok' => false, 'error' => 'Only JPG, PNG, WEBP, and GIF images are allowed.'];
    }

    // Verify image header integrity
    $imgInfo = @getimagesize($file['tmp_name']);
    if ($imgInfo === false) {
        return ['ok' => false, 'error' => 'Uploaded file is not a valid image.'];
    }

    $ext = $allowedMimes[$mime];
    $safeName = 'shj_' . date('YmdHis') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $targetDir = SHAHJI_ROOT . '/uploads/';
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        return ['ok' => false, 'error' => 'Could not create uploads directory.'];
    }

    $dest = $targetDir . $safeName;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'error' => 'Failed to save uploaded image.'];
    }
    @chmod($dest, 0644);

    return ['ok' => true, 'filename' => $safeName];
}

function safe_delete_upload(?string $imagePath): void
{
    $imagePath = trim((string)$imagePath);
    if ($imagePath === '') {
        return;
    }
    $filename = basename(str_replace('\\', '/', $imagePath));
    if ($filename === '' || $filename === '.' || $filename === '..') {
        return;
    }
    $full = SHAHJI_ROOT . '/uploads/' . $filename;
    if (is_file($full)) {
        @unlink($full);
    }
}

/* ================= MISC ================= */

function paginate_meta(int $totalItems, int $page, int $perPage): array
{
    $perPage = max(1, $perPage);
    $totalPages = max(1, (int)ceil($totalItems / $perPage));
    $page = max(1, min($page, $totalPages));
    $offset = ($page - 1) * $perPage;
    return [
        'total'       => $totalItems,
        'per_page'    => $perPage,
        'page'        => $page,
        'total_pages' => $totalPages,
        'offset'      => $offset,
    ];
}

function generate_order_code(int $orderId): string
{
    return 'SHJ' . date('Ymd') . '-' . str_pad((string)$orderId, 4, '0', STR_PAD_LEFT);
}

function order_status_labels(): array
{
    return [
        'pending'   => 'Pending',
        'confirmed' => 'Confirmed',
        'shipped'   => 'Shipped',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ];
}

function normalize_order_status(string $status): string
{
    $s = strtolower(trim($status));
    if ($s === 'completed') {
        return 'delivered';
    }
    if ($s === 'paid') {
        return 'confirmed';
    }
    $valid = array_keys(order_status_labels());
    return in_array($s, $valid, true) ? $s : 'pending';
}

function make_idempotency_key(string $scope = 'checkout'): string
{
    if (!isset($_SESSION['_idempotency'][$scope])) {
        $_SESSION['_idempotency'][$scope] = bin2hex(random_bytes(24));
    }
    return $_SESSION['_idempotency'][$scope];
}

function rotate_idempotency_key(string $scope = 'checkout'): void
{
    unset($_SESSION['_idempotency'][$scope]);
}
