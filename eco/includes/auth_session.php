<?php
function eco_session_name($portal) {
    if ($portal === 'admin') {
        return 'ECO_ADMIN_SESSION';
    }

    if ($portal === 'owner') {
        return 'ECO_OWNER_SESSION';
    }

    return 'ECO_USER_SESSION';
}

function eco_session_path() {
    $scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

    // Authentication scripts live in /auth and portal pages live in /pages.
    // Both must share one session cookie for a login to remain active after redirect.
    if (preg_match('#^(.+)/(?:auth|pages)/[^/]+$#', $scriptPath, $matches)) {
        return rtrim($matches[1], '/') . '/';
    }

    return '/';
}

function eco_start_session($portal) {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_name(eco_session_name($portal));
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => eco_session_path(),
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

function eco_close_session() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
}

function eco_redirect_if_logged_in() {
    if (!empty($_COOKIE[eco_session_name('admin')])) {
        eco_start_session('admin');
        if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
            header("Location: /eco/pages/admin.php");
            exit();
        }
        eco_close_session();
    }

    if (!empty($_COOKIE[eco_session_name('owner')])) {
        eco_start_session('owner');
        if (isset($_SESSION['role']) && $_SESSION['role'] === 'owner') {
            header("Location: /eco/pages/owner.php");
            exit();
        }
        eco_close_session();
    }

    if (!empty($_COOKIE[eco_session_name('user')])) {
        eco_start_session('user');
        if (isset($_SESSION['role']) && $_SESSION['role'] === 'user') {
            header("Location: /eco/pages/user.php");
            exit();
        }
        eco_close_session();
    }
}

function eco_logout_session($portal) {
    eco_start_session($portal);
    session_unset();
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
