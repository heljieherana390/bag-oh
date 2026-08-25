<?php
require_once __DIR__ . '/../includes/auth_session.php';
require_once __DIR__ . '/../includes/google_auth.php';

$portal = isset($_GET['portal']) ? $_GET['portal'] : 'user';
if (!in_array($portal, ['user', 'owner'], true)) {
    $portal = 'user';
}

eco_start_session($portal);

if (!eco_google_is_configured()) {
    header('Location: ' . ($portal === 'owner' ? '/eco/auth/owner-login.php' : '/eco/auth/user-login.php') . '?error=' . urlencode(eco_google_config_error()));
    exit();
}

$config = eco_google_config();
$state = bin2hex(random_bytes(24));
$_SESSION['google_oauth_state'] = $state;

$params = [
    'client_id' => $config['client_id'],
    'redirect_uri' => eco_google_redirect_uri($portal),
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'state' => $state,
    'prompt' => 'select_account'
];

header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params));
exit();
