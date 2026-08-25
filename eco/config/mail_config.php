<?php
require_once __DIR__ . '/env.php';

return [
    'enabled'     => filter_var(getenv('MAIL_ENABLED') ?: 'false', FILTER_VALIDATE_BOOLEAN),
    'host'        => getenv('MAIL_HOST') ?: 'smtp.gmail.com',
    'username'    => getenv('MAIL_USERNAME') ?: 'your-gmail-account@gmail.com',
    'password'    => getenv('MAIL_PASSWORD') ?: 'your-gmail-app-password',
    'port'        => (int) (getenv('MAIL_PORT') ?: 587),
    'encryption'  => getenv('MAIL_ENCRYPTION') ?: 'tls',
    'from_email'  => getenv('MAIL_FROM_EMAIL') ?: 'your-gmail-account@gmail.com',
    'from_name'   => getenv('MAIL_FROM_NAME') ?: 'EcoTrade',
    'app_url'     => getenv('APP_URL') ?: 'http://localhost/eco'
];