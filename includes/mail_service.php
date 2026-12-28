<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';

/**
 * Zero-dependency SMTP mailer with TLS/SSL support.
 * When MAIL_HOST is not configured in .env, messages are safely recorded to
 * logs/mail.log (never crashing checkout or admin actions).
 */
function mail_is_configured(): bool
{
    return app_config('mail_host', '') !== ''
        && (string)env('MAIL_USERNAME', '') !== ''
        && (string)env('MAIL_PASSWORD', '') !== '';
}

function log_mail_fallback(string $to, string $subject, string $htmlBody, string $reason): void
{
    $logDir = SHAHJI_ROOT . '/logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    $ht = $logDir . '/.htaccess';
    if (!is_file($ht)) {
        @file_put_contents($ht, "Require all denied\n");
    }
    $entry = sprintf(
        "[%s] FALLBACK (%s) | TO: %s | SUBJECT: %s\n%s\n%s\n",
        date('Y-m-d H:i:s'),
        $reason,
        $to,
        $subject,
        trim(strip_tags(preg_replace('/<br\s*\/?>/i', "\n", $htmlBody) ?? '')),
        str_repeat('-', 72)
    );
    @file_put_contents($logDir . '/mail.log', $entry, FILE_APPEND | LOCK_EX);
}

function smtp_read($fp): string
{
    $data = '';
    while ($line = fgets($fp, 515)) {
        $data .= $line;
        if (isset($line[3]) && $line[3] === ' ') {
            break;
        }
    }
    return $data;
}

function smtp_cmd($fp, string $cmd, array $expectedCodes): array
{
    fwrite($fp, $cmd . "\r\n");
    $resp = smtp_read($fp);
    $code = (int)substr($resp, 0, 3);
    if (!in_array($code, $expectedCodes, true)) {
        return ['ok' => false, 'code' => $code, 'resp' => trim($resp)];
    }
    return ['ok' => true, 'code' => $code, 'resp' => trim($resp)];
}

function send_email(string $to, string $subject, string $htmlBody, ?string $replyTo = null): array
{
    $to = trim($to);
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Invalid recipient email.'];
    }

    if (!mail_is_configured()) {
        log_mail_fallback($to, $subject, $htmlBody, 'SMTP not configured in .env');
        return ['ok' => true, 'mode' => 'log', 'message' => 'Email logged to logs/mail.log (configure MAIL_* in .env for live delivery).'];
    }

    $host = (string)app_config('mail_host', '');
    $port = (int)env('MAIL_PORT', 587);
    $user = (string)env('MAIL_USERNAME', '');
    $pass = (string)env('MAIL_PASSWORD', '');
    $fromAddr = (string)app_config('mail_from_address', 'info@shahji.com');
    $fromName = (string)app_config('mail_from_name', 'Shahji Jewellers');
    $encryption = strtolower((string)env('MAIL_ENCRYPTION', $port === 465 ? 'ssl' : 'tls'));

    $target = ($encryption === 'ssl' ? 'ssl://' : '') . $host;
    $errno = 0;
    $errstr = '';
    $fp = @stream_socket_client("{$target}:{$port}", $errno, $errstr, 15, STREAM_CLIENT_CONNECT);
    if (!$fp) {
        log_mail_fallback($to, $subject, $htmlBody, "SMTP connect failed: {$errstr}");
        return ['ok' => false, 'error' => "SMTP connect failed: {$errstr}"];
    }
    stream_set_timeout($fp, 15);

    try {
        $greeting = smtp_read($fp);
        if ((int)substr($greeting, 0, 3) !== 220) {
            throw new RuntimeException('SMTP greeting failed: ' . trim($greeting));
        }

        $ehloHost = gethostname() ?: 'localhost';
        $r = smtp_cmd($fp, "EHLO {$ehloHost}", [250]);
        if (!$r['ok']) throw new RuntimeException($r['resp']);

        if ($encryption === 'tls') {
            $r = smtp_cmd($fp, 'STARTTLS', [220]);
            if (!$r['ok']) throw new RuntimeException('STARTTLS failed: ' . $r['resp']);
            $crypto = stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT);
            if (!$crypto) throw new RuntimeException('TLS handshake failed.');
            $r = smtp_cmd($fp, "EHLO {$ehloHost}", [250]);
            if (!$r['ok']) throw new RuntimeException($r['resp']);
        }

        $r = smtp_cmd($fp, 'AUTH LOGIN', [334]);
        if (!$r['ok']) throw new RuntimeException('AUTH LOGIN rejected: ' . $r['resp']);
        $r = smtp_cmd($fp, base64_encode($user), [334]);
        if (!$r['ok']) throw new RuntimeException('SMTP username rejected: ' . $r['resp']);
        $r = smtp_cmd($fp, base64_encode($pass), [235]);
        if (!$r['ok']) throw new RuntimeException('SMTP authentication failed: ' . $r['resp']);

        $r = smtp_cmd($fp, "MAIL FROM:<{$fromAddr}>", [250]);
        if (!$r['ok']) throw new RuntimeException($r['resp']);
        $r = smtp_cmd($fp, "RCPT TO:<{$to}>", [250, 251]);
        if (!$r['ok']) throw new RuntimeException($r['resp']);
        $r = smtp_cmd($fp, 'DATA', [354]);
        if (!$r['ok']) throw new RuntimeException($r['resp']);

        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $encodedFrom = '=?UTF-8?B?' . base64_encode($fromName) . '?= <' . $fromAddr . '>';
        $plain = trim(strip_tags(preg_replace('/<br\s*\/?>/i', "\n", $htmlBody) ?? ''));
        $boundary = 'shj_' . bin2hex(random_bytes(8));

        $headers = [
            'From: ' . $encodedFrom,
            'To: <' . $to . '>',
            'Subject: ' . $encodedSubject,
            'Date: ' . date('r'),
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        ];
        if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $headers[] = 'Reply-To: <' . $replyTo . '>';
        }

        $message = implode("\r\n", $headers) . "\r\n\r\n"
            . "--{$boundary}\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($plain)) . "\r\n"
            . "--{$boundary}\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($htmlBody)) . "\r\n"
            . "--{$boundary}--\r\n.";

        $r = smtp_cmd($fp, $message, [250]);
        if (!$r['ok']) throw new RuntimeException('DATA send failed: ' . $r['resp']);

        smtp_cmd($fp, 'QUIT', [221, 250]);
        fclose($fp);
        return ['ok' => true, 'mode' => 'smtp'];
    } catch (Throwable $ex) {
        if (is_resource($fp)) fclose($fp);
        error_log('SMTP send failed: ' . $ex->getMessage());
        log_mail_fallback($to, $subject, $htmlBody, $ex->getMessage());
        return ['ok' => false, 'error' => $ex->getMessage()];
    }
}

/**
 * Branded HTML email wrapper matching Shahji Jewellers visual identity.
 */
function render_email_layout(string $title, string $contentHtml): string
{
    $year = date('Y');
    $safeTitle = e($title);
    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>{$safeTitle}</title></head>
<body style="margin:0;padding:24px;background:#faf6ec;font-family:'Segoe UI',Arial,sans-serif;color:#2a2217;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;margin:0 auto;background:#ffffff;border:1px solid #eadfc4;border-radius:16px;overflow:hidden;">
    <tr>
      <td style="background:#0d0a07;padding:24px 28px;text-align:center;border-bottom:2px solid #e8c05a;">
        <div style="font-family:Georgia,serif;font-size:24px;font-weight:700;color:#e8c05a;letter-spacing:0.5px;">&#9670; Shahji Jewellers</div>
      </td>
    </tr>
    <tr>
      <td style="padding:28px 30px;line-height:1.6;font-size:15px;color:#2a2217;">
        <h2 style="margin:0 0 14px;font-family:Georgia,serif;color:#0d0a07;font-size:22px;">{$safeTitle}</h2>
        {$contentHtml}
      </td>
    </tr>
    <tr>
      <td style="background:#16110b;padding:18px 28px;text-align:center;color:#b4a98f;font-size:12px;">
        Ahmedabad, Gujarat, India &middot; +91 9328266548 &middot; info@shahji.com<br>
        &copy; {$year} Shahji Jewellers. All rights reserved.
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
}

function send_order_confirmation_email(array $order, array $items, bool $isTestPayment = false): array
{
    $code = e($order['order_code'] ?? '');
    $name = e($order['customer_name'] ?? 'Customer');
    $rows = '';
    foreach ($items as $it) {
        $label = e($it['product_name'] ?? '');
        if (!empty($it['variant_label'])) $label .= ' (' . e($it['variant_label']) . ')';
        $qty = (int)($it['quantity'] ?? 1);
        $line = format_inr($it['line_total'] ?? ((float)($it['product_price'] ?? 0) * $qty));
        $rows .= "<tr><td style=\"padding:8px 0;border-bottom:1px solid #f1e8cf;\">{$label} &times; {$qty}</td><td style=\"padding:8px 0;border-bottom:1px solid #f1e8cf;text-align:right;font-weight:600;\">{$line}</td></tr>";
    }
    $testBanner = $isTestPayment
        ? '<p style="padding:10px 14px;background:#fbf1d3;border:1px solid #ecd99a;border-radius:8px;color:#7a5a10;font-size:13px;"><strong>Demo / Test Mode:</strong> This payment was simulated. No real money was charged.</p>'
        : '';

    $total = format_inr($order['total_amount'] ?? $order['price'] ?? 0);
    $sub = format_inr($order['subtotal_amount'] ?? $order['price'] ?? 0);
    $tax = format_inr($order['tax_amount'] ?? 0);
    $ship = (float)($order['shipping_amount'] ?? 0) == 0 ? 'FREE' : format_inr($order['shipping_amount']);
    $discRow = (float)($order['discount_amount'] ?? 0) > 0
        ? '<tr><td style="padding:6px 0;color:#2f6b2f;">Discount (' . e($order['coupon_code'] ?? '') . ')</td><td style="text-align:right;color:#2f6b2f;">-' . format_inr($order['discount_amount']) . '</td></tr>'
        : '';

    $body = <<<HTML
<p>Dear {$name},</p>
<p>Thank you for ordering from Shahji Jewellers. Your order <strong>{$code}</strong> has been received.</p>
{$testBanner}
<table width="100%" cellspacing="0" cellpadding="0" style="margin:16px 0;border-top:1px solid #eadfc4;">
  {$rows}
  <tr><td style="padding:6px 0;color:#6d604a;">Subtotal</td><td style="text-align:right;">{$sub}</td></tr>
  {$discRow}
  <tr><td style="padding:6px 0;color:#6d604a;">GST / Tax</td><td style="text-align:right;">{$tax}</td></tr>
  <tr><td style="padding:6px 0;color:#6d604a;">Delivery</td><td style="text-align:right;">{$ship}</td></tr>
  <tr><td style="padding:10px 0;border-top:1px solid #eadfc4;font-weight:700;">Total</td><td style="padding:10px 0;border-top:1px solid #eadfc4;text-align:right;font-weight:700;color:#b98a1e;font-size:17px;">{$total}</td></tr>
</table>
<p style="font-size:13.5px;color:#5a4d36;"><strong>Shipping Address:</strong><br>
HTML . nl2br(e($order['customer_address'] ?? '')) . '</p>';

    $html = render_email_layout("Order Confirmed — {$code}", $body);
    return send_email((string)$order['customer_email'], "Order Confirmed: {$code} | Shahji Jewellers", $html);
}

function send_order_status_email(array $order, string $newStatus, string $note = ''): array
{
    $code = e($order['order_code'] ?? '');
    $name = e($order['customer_name'] ?? 'Customer');
    $label = ucfirst($newStatus);
    $noteHtml = $note !== '' ? '<p><strong>Update note:</strong> ' . e($note) . '</p>' : '';

    $body = "<p>Dear {$name},</p>"
        . "<p>Your Shahji Jewellers order <strong>{$code}</strong> has been updated to: "
        . "<span style=\"display:inline-block;padding:4px 12px;border-radius:999px;background:#fbf1d3;color:#7a5a10;font-weight:700;\">{$label}</span></p>"
        . $noteHtml
        . '<p style="font-size:13.5px;color:#6d604a;">If you have any questions, reply to this email or call us at +91 9328266548.</p>';

    $html = render_email_layout("Order {$code} — {$label}", $body);
    return send_email((string)$order['customer_email'], "Order {$code} Status: {$label} | Shahji Jewellers", $html);
}

function send_enquiry_emails(string $name, string $email, string $phone, string $subject, string $message): void
{
    $custHtml = render_email_layout(
        'We received your enquiry',
        '<p>Dear ' . e($name) . ',</p>'
        . '<p>Thank you for contacting Shahji Jewellers. Our team has received your message and will respond shortly.</p>'
        . '<p style="padding:12px 14px;background:#fdfaf2;border:1px solid #eadfc4;border-radius:10px;font-size:13.5px;">'
        . ($subject !== '' ? '<strong>' . e($subject) . '</strong><br>' : '')
        . nl2br(e($message)) . '</p>'
    );
    send_email($email, 'Thank you for contacting Shahji Jewellers', $custHtml);

    $adminTo = (string)app_config('mail_from_address', 'info@shahji.com');
    $adminHtml = render_email_layout(
        'New Customer Enquiry',
        '<p><strong>From:</strong> ' . e($name) . ' (' . e($email) . ' / ' . e($phone) . ')</p>'
        . ($subject !== '' ? '<p><strong>Subject:</strong> ' . e($subject) . '</p>' : '')
        . '<p>' . nl2br(e($message)) . '</p>'
    );
    send_email($adminTo, 'New Enquiry: ' . ($subject !== '' ? $subject : $name), $adminHtml, $email);
}
