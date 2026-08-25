<?php

function eco_google_config(): array
{
    static $config = null;

    if ($config !== null) {
        return $config;
    }

    $config_path = __DIR__ . '/../config/google_config.php';
    if (!file_exists($config_path)) {
        $config = ['enabled' => false];
        return $config;
    }

    $loaded = require $config_path;
    $config = is_array($loaded) ? $loaded : ['enabled' => false];
    $config['enabled'] = !empty($config['enabled']) || getenv('GOOGLE_OAUTH_ENABLED') === 'true';
    $config['client_id'] = getenv('GOOGLE_CLIENT_ID') ?: ($config['client_id'] ?? '');
    $config['client_secret'] = getenv('GOOGLE_CLIENT_SECRET') ?: ($config['client_secret'] ?? '');
    $config['app_url'] = getenv('GOOGLE_APP_URL') ?: ($config['app_url'] ?? 'http://localhost/eco');

    return $config;
}

function eco_google_redirect_uri(string $portal): string
{
    $config = eco_google_config();
    $base_url = rtrim((string) ($config['app_url'] ?? ''), '/');

    return $base_url . '/auth/google-callback.php?portal=' . urlencode($portal);
}

function eco_google_is_configured(): bool
{
    return eco_google_config_error() === '';
}

function eco_google_config_error(): string
{
    $config = eco_google_config();

    if (empty($config['enabled'])) {
        return 'Google login is disabled. Set enabled to true in google_config.php.';
    }

    if (empty($config['client_id']) || strpos((string) $config['client_id'], 'your-google-client-id') !== false) {
        return 'Missing Google Client ID in google_config.php.';
    }

    if (empty($config['client_secret']) || strpos((string) $config['client_secret'], 'your-google-client-secret') !== false) {
        return 'Missing Google Client Secret in google_config.php.';
    }

    return '';
}

function eco_google_http_post(string $url, array $data): array
{
    if (function_exists('curl_init')) {
        $handle = curl_init($url);
        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($data),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_TIMEOUT => 20
        ]);

        $response = curl_exec($handle);
        $error = curl_error($handle);
        curl_close($handle);

        if ($response === false) {
            return ['error' => $error ?: 'Google request failed.'];
        }

        $decoded = json_decode($response, true);
        return is_array($decoded) ? $decoded : ['error' => 'Invalid Google response.'];
    }

    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => http_build_query($data),
            'timeout' => 20
        ]
    ]);

    $response = file_get_contents($url, false, $context);
    if ($response === false) {
        return ['error' => 'Google request failed.'];
    }

    $decoded = json_decode($response, true);
    return is_array($decoded) ? $decoded : ['error' => 'Invalid Google response.'];
}

function eco_google_http_get(string $url, string $access_token): array
{
    if (function_exists('curl_init')) {
        $handle = curl_init($url);
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $access_token],
            CURLOPT_TIMEOUT => 20
        ]);

        $response = curl_exec($handle);
        $error = curl_error($handle);
        curl_close($handle);

        if ($response === false) {
            return ['error' => $error ?: 'Google request failed.'];
        }

        $decoded = json_decode($response, true);
        return is_array($decoded) ? $decoded : ['error' => 'Invalid Google response.'];
    }

    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => "Authorization: Bearer $access_token\r\n",
            'timeout' => 20
        ]
    ]);

    $response = file_get_contents($url, false, $context);
    if ($response === false) {
        return ['error' => 'Google request failed.'];
    }

    $decoded = json_decode($response, true);
    return is_array($decoded) ? $decoded : ['error' => 'Invalid Google response.'];
}
