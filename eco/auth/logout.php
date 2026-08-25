<?php
require_once __DIR__ . '/../includes/auth_session.php';

$portal = 'user';
$redirect = 'user-login.php';

if (isset($_GET['portal'])) {
    if ($_GET['portal'] === 'admin') {
        $portal = 'admin';
        $redirect = 'admin-login.php';
    } elseif ($_GET['portal'] === 'owner') {
        $portal = 'owner';
        $redirect = 'owner-login.php';
    }
}

eco_logout_session($portal);

header("Location: $redirect");
exit();
?>
