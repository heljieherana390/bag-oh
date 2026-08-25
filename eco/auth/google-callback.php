<?php
require_once __DIR__ . '/../includes/auth_session.php';
require_once __DIR__ . '/../includes/google_auth.php';
require_once __DIR__ . '/../includes/account_verification.php';
include __DIR__ . '/../config/db.php';

eco_prepare_account_verification($conn);

$portal = isset($_GET['portal']) ? $_GET['portal'] : 'user';
if (!in_array($portal, ['user', 'owner'], true)) {
    $portal = 'user';
}

eco_start_session($portal);

$login_page = $portal === 'owner' ? '/eco/auth/owner-login.php' : '/eco/auth/user-login.php';

function eco_google_fail(string $login_page, string $message): void
{
    header('Location: ' . $login_page . '?error=' . urlencode($message));
    exit();
}

if (!eco_google_is_configured()) {
    eco_google_fail($login_page, eco_google_config_error());
}

if (!isset($_GET['state'], $_SESSION['google_oauth_state']) || !hash_equals($_SESSION['google_oauth_state'], (string) $_GET['state'])) {
    eco_google_fail($login_page, 'Google login session expired. Please try again.');
}
unset($_SESSION['google_oauth_state']);

if (isset($_GET['error'])) {
    eco_google_fail($login_page, 'Google login was cancelled.');
}

$code = isset($_GET['code']) ? (string) $_GET['code'] : '';
if ($code === '') {
    eco_google_fail($login_page, 'Google did not return a login code.');
}

$config = eco_google_config();
$token = eco_google_http_post('https://oauth2.googleapis.com/token', [
    'code' => $code,
    'client_id' => $config['client_id'],
    'client_secret' => $config['client_secret'],
    'redirect_uri' => eco_google_redirect_uri($portal),
    'grant_type' => 'authorization_code'
]);

if (empty($token['access_token'])) {
    eco_google_fail($login_page, 'Google login failed while requesting access.');
}

$profile = eco_google_http_get('https://www.googleapis.com/oauth2/v3/userinfo', $token['access_token']);
$email = isset($profile['email']) ? strtolower(trim((string) $profile['email'])) : '';
$email_verified = !empty($profile['email_verified']);
$fullname = trim((string) ($profile['name'] ?? 'EcoTrade User'));

if ($email === '' || !$email_verified) {
    eco_google_fail($login_page, 'Please use a verified Gmail account.');
}

$safe_email = $conn->real_escape_string($email);

if ($portal === 'owner') {
    $result = $conn->query("
        SELECT users.*, owner_accounts.approval_status AS owner_approval_status
        FROM users
        LEFT JOIN owner_accounts ON owner_accounts.user_id = users.id
        WHERE users.email='$safe_email' AND users.role='owner'
        LIMIT 1
    ");

    if (!$result || $result->num_rows !== 1) {
        eco_google_fail($login_page, 'No owner account is registered with that Gmail address.');
    }

    $owner = $result->fetch_assoc();
    $approval_status = isset($owner['owner_approval_status']) ? $owner['owner_approval_status'] : 'Pending';
    if ($approval_status !== 'Approved') {
        eco_google_fail(
            $login_page,
            $approval_status === 'Declined'
                ? 'Your owner account was declined by the admin.'
                : 'Your owner account is still pending admin approval.'
        );
    }

    session_regenerate_id(true);
    $_SESSION['id'] = $owner['id'];
    $_SESSION['fullname'] = $owner['fullname'];
    $_SESSION['email'] = $owner['email'];
    $_SESSION['role'] = 'owner';
    $_SESSION['owner_flash_success'] = 'Logged in with Gmail successfully.';
    $conn->query('UPDATE users SET email_verified=1 WHERE id=' . (int) $owner['id']);

    header('Location: /eco/pages/owner.php');
    exit();
}

$result = $conn->query("SELECT * FROM users WHERE email='$safe_email' LIMIT 1");
if ($result && $result->num_rows > 0) {
    $user = $result->fetch_assoc();
    if ($user['role'] !== 'user') {
        eco_google_fail($login_page, 'That Gmail address is registered for another portal.');
    }
} else {
    $safe_fullname = $conn->real_escape_string($fullname !== '' ? $fullname : $email);
    $random_password = password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT);
    $conn->query("
        INSERT INTO users (fullname, email, password, role, email_verified)
        VALUES ('$safe_fullname', '$safe_email', '$random_password', 'user', 1)
    ");

    $user_id = (int) $conn->insert_id;
    $user = [
        'id' => $user_id,
        'fullname' => $fullname !== '' ? $fullname : $email,
        'email' => $email,
        'role' => 'user'
    ];
}

$conn->query('UPDATE users SET email_verified=1 WHERE id=' . (int) $user['id']);

session_regenerate_id(true);
$_SESSION['id'] = $user['id'];
$_SESSION['fullname'] = $user['fullname'];
$_SESSION['email'] = $user['email'];
$_SESSION['role'] = 'user';
$_SESSION['user_flash_success'] = 'Logged in with Gmail successfully.';

header('Location: /eco/pages/user.php');
exit();
