<?php

function eco_mail_config(): array
{
    static $config = null;

    if ($config !== null) {
        return $config;
    }

    $config_path = __DIR__ . '/../config/mail_config.php';
    if (!file_exists($config_path)) {
        $config = ['enabled' => false];
        return $config;
    }

    $loaded = require $config_path;
    $config = is_array($loaded) ? $loaded : ['enabled' => false];

    return $config;
}

function eco_send_email_notification(string $to_email, string $to_name, string $subject, string $message, string $link = ''): bool
{
    $config = eco_mail_config();
    $autoload_path = __DIR__ . '/../vendor/autoload.php';

    if (empty($config['enabled']) || !file_exists($autoload_path) || $to_email === '') {
        return false;
    }

    require_once $autoload_path;

    if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        return false;
    }

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = $config['host'] ?? 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = $config['username'] ?? '';
        $mail->Password = $config['password'] ?? '';
        $mail->SMTPSecure = ($config['encryption'] ?? 'tls') === 'ssl'
            ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = (int) ($config['port'] ?? 587);

        $from_email = $config['from_email'] ?? $mail->Username;
        $from_name = $config['from_name'] ?? 'EcoTrade';

        $mail->setFrom($from_email, $from_name);
        $mail->addAddress($to_email, $to_name);
        $mail->isHTML(true);
        $mail->Subject = $subject;

        $safe_message = nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'));
        $absolute_link = eco_absolute_mail_link($link, $config);
        $safe_link = htmlspecialchars($absolute_link, ENT_QUOTES, 'UTF-8');
        $link_html = $safe_link !== ''
            ? '<p><a href="' . $safe_link . '" style="display:inline-block;padding:10px 14px;background:#22c55e;color:#052417;text-decoration:none;border-radius:8px;font-weight:700;">Open EcoTrade</a></p>'
            : '';

        $mail->Body = '<div style="font-family:Arial,sans-serif;color:#0f172a;line-height:1.5;">'
            . '<h2 style="margin:0 0 12px;color:#166534;">' . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . '</h2>'
            . '<p>' . $safe_message . '</p>'
            . $link_html
            . '<p style="color:#64748b;font-size:12px;">This email was sent by EcoTrade.</p>'
            . '</div>';
        $mail->AltBody = $message . ($absolute_link !== '' ? "\n\nOpen EcoTrade: " . $absolute_link : '');

        $mail->send();
        return true;
    } catch (Throwable $exception) {
        error_log('EcoTrade email notification failed: ' . $exception->getMessage());
        return false;
    }
}

function eco_send_notification_email($conn, string $recipient_role, ?int $recipient_user_id, string $title, string $message, string $link = ''): int
{
    if (!$conn) {
        return 0;
    }

    $safe_role = $conn->real_escape_string($recipient_role);
    $recipient_filter = $recipient_user_id !== null && $recipient_user_id > 0
        ? 'id=' . (int) $recipient_user_id
        : "role='$safe_role'";

    $result = $conn->query("
        SELECT fullname, email
        FROM users
        WHERE $recipient_filter
            AND email <> ''
    ");

    if (!$result) {
        return 0;
    }

    $sent_count = 0;
    while ($recipient = $result->fetch_assoc()) {
        if (eco_send_email_notification(
            (string) $recipient['email'],
            (string) $recipient['fullname'],
            $title,
            $message,
            $link
        )) {
            $sent_count++;
        }
    }

    return $sent_count;
}

function eco_absolute_mail_link(string $link, array $config): string
{
    if ($link === '' || preg_match('/^https?:\/\//i', $link)) {
        return $link;
    }

    $base_url = rtrim((string) ($config['app_url'] ?? ''), '/');
    if ($base_url === '') {
        return $link;
    }

    return $base_url . '/' . ltrim($link, '/');
}
