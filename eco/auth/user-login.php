<?php
require_once __DIR__ . '/../includes/auth_session.php';
eco_start_session('user');
include __DIR__ . '/../config/db.php';

if (isset($_SESSION['role']) && $_SESSION['role'] === 'user') {
    header("Location: /eco/pages/user.php");
    exit();
}

$error = '';

if (isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $safe_email = $conn->real_escape_string($email);
    $result = $conn->query("SELECT * FROM users WHERE email='$safe_email' AND role='user' LIMIT 1");

    if ($result && $result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['id'] = $user['id'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['user_flash_success'] = 'Logged in successfully.';

            header("Location: /eco/pages/user.php");
            exit();
        }
    }

    $error = 'Invalid user email or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EcoTrade - User Portal Log In</title>
    <link rel="stylesheet" href="../assets/css/auth-style.css">
</head>
<body>

<div class="auth-container auth-container-user">
    <div class="glass-card user-auth-card">
        <div class="user-auth-shell">
            <section class="user-auth-intro">
                <p class="auth-badge">User Portal</p>
                <p class="user-auth-kicker">EcoTrade Access</p>
                <h2>User Log In</h2>
                <p class="auth-subtitle">Stay on top of live waste pricing, nearby junkshops, and your recycling dashboard in one secure place.</p>

                <div class="user-auth-points">
                    <div class="user-auth-point">
                        <strong>Live Pricing</strong>
                        <span>Check updated material rates before you trade.</span>
                    </div>
                    <div class="user-auth-point">
                        <strong>Nearby Locations</strong>
                        <span>Find junkshops and drop-off points faster.</span>
                    </div>
                    <div class="user-auth-point">
                        <strong>Eco Dashboard</strong>
                        <span>Keep your activity and materials organized.</span>
                    </div>
                </div>
            </section>

            <section class="user-auth-form-panel">
                <div class="user-auth-form-head">
                    <h3>Welcome back</h3>
                    <p>Sign in with your user account details.</p>
                </div>

                <?php if (isset($_GET['success'])): ?>
                    <p class="success-msg"><?php echo htmlspecialchars($_GET['success']); ?></p>
                <?php endif; ?>

                <?php if (isset($_GET['error'])): ?>
                    <p class="error-msg"><?php echo htmlspecialchars($_GET['error']); ?></p>
                <?php elseif (!empty($error)): ?>
                    <p class="error-msg"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>

                <a class="google-login-button" href="google-login.php?portal=user">
                    <span>G</span>
                    Continue with Gmail
                </a>
                <div class="auth-divider"><span>or</span></div>

                <form action="user-login.php" method="POST">
                    <div class="form-group">
                        <label for="user-login-email">Email Address</label>
                        <input type="email" id="user-login-email" name="email" placeholder="you@example.com" required>
                    </div>

                    <div class="form-group">
                        <label for="user-login-password">Password</label>
                        <input type="password" id="user-login-password" name="password" placeholder="Enter your password" required>
                    </div>

                    <button type="submit" name="login">Log In to User Portal</button>
                </form>

                <div class="auth-footer">
                    <p>Need a user account? <a href="user-signup.php">Create one here</a></p>
                </div>
            </section>
        </div>
    </div>
</div>

</body>
</html>
