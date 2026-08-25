<?php
require_once __DIR__ . '/../includes/auth_session.php';
require_once __DIR__ . '/../includes/account_verification.php';
include __DIR__ . '/../config/db.php';

$portal = isset($_GET['portal']) && $_GET['portal'] === 'owner' ? 'owner' : 'user';
eco_start_session($portal);
$loginPage = $portal === 'owner' ? 'owner-login.php' : 'user-login.php';
$userId = (int) ($_SESSION['verification_user_id'] ?? 0);
$error = '';

if ($userId <= 0) {
    header("Location: $loginPage");
    exit();
}

if (isset($_POST['verify'])) {
    $code = trim((string) ($_POST['code'] ?? ''));
    $result = $conn->query("SELECT code_hash, expires_at FROM account_verifications WHERE user_id=$userId LIMIT 1");
    $record = $result ? $result->fetch_assoc() : null;

    if (!$record || strtotime($record['expires_at']) < time() || !password_verify($code, $record['code_hash'])) {
        $error = 'That verification code is invalid or has expired.';
    } else {
        $conn->query("UPDATE users SET email_verified=1 WHERE id=$userId");
        $conn->query("DELETE FROM account_verifications WHERE user_id=$userId");
        unset($_SESSION['verification_user_id']);
        header("Location: $loginPage?success=" . urlencode('Email verified. You can now log in.'));
        exit();
    }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Verify your EcoTrade account</title><link rel="stylesheet" href="../assets/css/auth-style.css"></head><body><div class="auth-container"><div class="glass-card"><p class="auth-badge">Account verification</p><h2>Check your email</h2><p class="auth-subtitle">Enter the six-digit code sent to your registered Google email address. The code expires in 15 minutes.</p><?php if ($error !== ''): ?><p class="error-msg"><?php echo htmlspecialchars($error); ?></p><?php endif; ?><form method="POST"><div class="form-group"><label for="code">Verification code</label><input id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required></div><button type="submit" name="verify">Verify account</button></form></div></div></body></html>
