<?php
require_once __DIR__ . '/mailer.php';

function eco_prepare_account_verification($conn): void
{
    $conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS email_verified TINYINT(1) NOT NULL DEFAULT 0");
    $conn->query("CREATE TABLE IF NOT EXISTS account_verifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL UNIQUE,
        code_hash VARCHAR(255) NOT NULL,
        expires_at DATETIME NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
}

function eco_send_account_verification_code($conn, int $userId, string $email, string $name): bool
{
    eco_prepare_account_verification($conn);
    $code = (string) random_int(100000, 999999);
    $hash = $conn->real_escape_string(password_hash($code, PASSWORD_DEFAULT));
    $expiresAt = date('Y-m-d H:i:s', time() + 15 * 60);
    $safeEmail = $conn->real_escape_string($email);
    $safeName = $conn->real_escape_string($name);

    $conn->query("INSERT INTO account_verifications (user_id, code_hash, expires_at)
        VALUES ($userId, '$hash', '$expiresAt')
        ON DUPLICATE KEY UPDATE code_hash='$hash', expires_at='$expiresAt', created_at=CURRENT_TIMESTAMP");

    return eco_send_email_notification(
        $email,
        $name,
        'Your EcoTrade verification code',
        "Hello $name,\n\nYour EcoTrade verification code is: $code\n\nIt expires in 15 minutes. Do not share this code with anyone."
    );
}
