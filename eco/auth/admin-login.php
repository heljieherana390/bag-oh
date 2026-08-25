<?php
require_once __DIR__ . '/../includes/auth_session.php';
eco_start_session('admin');
include __DIR__ . '/../config/db.php';

if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    header("Location: /eco/pages/admin.php");
    exit();
}

$error = '';

if (isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $safe_email = $conn->real_escape_string($email);
    $result = $conn->query("SELECT * FROM users WHERE email='$safe_email' AND role='admin' LIMIT 1");

    if ($result && $result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['id'] = $user['id'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['admin_flash_success'] = 'Logged in successfully.';

            header("Location: /eco/pages/admin.php");
            exit();
        }
    }

    $error = 'Invalid admin email or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EcoTrade - Admin Portal Log In</title>
    <link rel="stylesheet" href="../assets/css/auth-style.css">
</head>
<body>

<div class="auth-container auth-container-user">
    <div class="glass-card user-auth-card admin-auth-card">
        <div class="user-auth-shell">
            <section class="user-auth-intro admin-auth-intro">
                <p class="auth-badge">Admin Portal</p>
                <p class="user-auth-kicker">Control Center</p>
                <h2>Admin Log In</h2>
                <p class="auth-subtitle">Manage listings, users, archive flow, and platform activity from one secure EcoTrade workspace.</p>

                <div class="user-auth-points">
                    <div class="user-auth-point admin-auth-point">
                        <strong>Listing Control</strong>
                        <span>Add, update, archive, and redeploy materials quickly.</span>
                    </div>
                    <div class="user-auth-point admin-auth-point">
                        <strong>User Oversight</strong>
                        <span>Review registered accounts and monitor portal activity.</span>
                    </div>
                    <div class="user-auth-point admin-auth-point">
                        <strong>Archive Management</strong>
                        <span>Restore archived products back into active circulation.</span>
                    </div>
                </div>
            </section>

            <section class="user-auth-form-panel admin-auth-form-panel">
                <div class="user-auth-form-head">
                    <h3>Welcome back</h3>
                    <p>Sign in with your admin account details.</p>
                </div>

                <?php if (isset($_GET['success'])): ?>
                    <p class="success-msg"><?php echo htmlspecialchars($_GET['success']); ?></p>
                <?php endif; ?>

                <?php if (!empty($error)): ?>
                    <p class="error-msg"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>

                <form action="admin-login.php" method="POST">
                    <div class="form-group">
                        <label for="admin-login-email">Admin Email Address</label>
                        <input type="email" id="admin-login-email" name="email" placeholder="admin@example.com" required>
                    </div>

                    <div class="form-group">
                        <label for="admin-login-password">Password</label>
                        <input type="password" id="admin-login-password" name="password" placeholder="Enter your password" required>
                    </div>

                    <button type="submit" name="login">Log In to Admin Portal</button>
                </form>

                <div class="auth-footer">
                    <p>Need an admin account? <a href="admin-signup.php">Create one here</a></p>
                </div>
            </section>
        </div>
    </div>
</div>

</body>
</html>
