<?php
require_once __DIR__ . '/../includes/auth_session.php';
eco_start_session('owner');
include __DIR__ . '/../config/db.php';

$conn->query("
    CREATE TABLE IF NOT EXISTS owner_accounts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        shop_id INT DEFAULT NULL,
        fullname VARCHAR(255) NOT NULL,
        email VARCHAR(255) NOT NULL,
        approval_status VARCHAR(40) NOT NULL DEFAULT 'Pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY owner_accounts_user_id_unique (user_id),
        UNIQUE KEY owner_accounts_email_unique (email)
    )
");

$owner_account_approval_check = $conn->query("SHOW COLUMNS FROM owner_accounts LIKE 'approval_status'");
if ($owner_account_approval_check && $owner_account_approval_check->num_rows === 0) {
    $conn->query("ALTER TABLE owner_accounts ADD approval_status VARCHAR(40) NOT NULL DEFAULT 'Pending' AFTER email");
}

$conn->query("
    INSERT IGNORE INTO owner_accounts (user_id, shop_id, fullname, email, approval_status)
    SELECT
        users.id,
        (SELECT junk_shops.id FROM junk_shops WHERE junk_shops.owner_user_id = users.id ORDER BY junk_shops.id ASC LIMIT 1),
        users.fullname,
        users.email,
        'Approved'
    FROM users
    WHERE users.role='owner'
");

if (isset($_SESSION['role']) && $_SESSION['role'] === 'owner') {
    header("Location: /eco/pages/owner.php");
    exit();
}

$error = '';

if (isset($_POST['login'])) {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    $safe_email = $conn->real_escape_string($email);
    $result = $conn->query("
        SELECT users.*, owner_accounts.approval_status AS owner_approval_status
        FROM users
        LEFT JOIN owner_accounts ON owner_accounts.user_id = users.id
        WHERE users.email='$safe_email' AND users.role='owner'
        LIMIT 1
    ");

    if ($result && $result->num_rows === 1) {
        $owner = $result->fetch_assoc();

        if (password_verify($password, $owner['password'])) {
            $approval_status = isset($owner['owner_approval_status']) ? $owner['owner_approval_status'] : 'Pending';

            if ($approval_status !== 'Approved') {
                $error = $approval_status === 'Declined'
                    ? 'Your owner account was declined by the admin.'
                    : 'Your owner account is still pending admin approval.';
            } else {
                session_regenerate_id(true);
                $_SESSION['id'] = $owner['id'];
                $_SESSION['fullname'] = $owner['fullname'];
                $_SESSION['email'] = $owner['email'];
                $_SESSION['role'] = $owner['role'];
                $_SESSION['owner_flash_success'] = 'Logged in successfully.';

                header("Location: /eco/pages/owner.php?page=dashboard");
                exit();
            }
        }
    }

    if ($error === '') {
        $error = 'Invalid junkshop owner email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EcoTrade - Junkshop Owner Log In</title>
    <link rel="stylesheet" href="../assets/css/auth-style.css">
</head>
<body>

<div class="auth-container auth-container-user">
    <div class="glass-card user-auth-card owner-auth-card">
        <div class="user-auth-shell">
            <section class="user-auth-intro owner-auth-intro">
                <p class="auth-badge">Owner Portal</p>
                <p class="user-auth-kicker">Shop Operations</p>
                <h2>Junkshop Owner Log In</h2>
                <p class="auth-subtitle">Manage your junkshop profile, review incoming waste transactions, and keep your buying activity organized from one secure workspace.</p>

                <div class="user-auth-points">
                    <div class="user-auth-point owner-auth-point">
                        <strong>Transaction Queue</strong>
                        <span>Accept or decline incoming waste requests tied to your shop.</span>
                    </div>
                    <div class="user-auth-point owner-auth-point">
                        <strong>Shop Profile</strong>
                        <span>Update contact details, hours, status, and coordinates anytime.</span>
                    </div>
                    <div class="user-auth-point owner-auth-point">
                        <strong>Owner Dashboard</strong>
                        <span>Track totals, pending pickups, and accepted volume at a glance.</span>
                    </div>
                </div>
            </section>

            <section class="user-auth-form-panel owner-auth-form-panel">
                <div class="user-auth-form-head">
                    <h3>Welcome back</h3>
                    <p>Sign in with your junkshop owner account.</p>
                </div>

                <?php if (isset($_GET['success'])): ?>
                    <p class="success-msg"><?php echo htmlspecialchars($_GET['success']); ?></p>
                <?php endif; ?>

                <?php if (isset($_GET['error'])): ?>
                    <p class="error-msg"><?php echo htmlspecialchars($_GET['error']); ?></p>
                <?php elseif (!empty($error)): ?>
                    <p class="error-msg"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>

                <a class="google-login-button owner-google-login" href="google-login.php?portal=owner">
                    <span>G</span>
                    Continue with Gmail
                </a>
                <div class="auth-divider"><span>or</span></div>

                <form action="owner-login.php" method="POST">
                    <div class="form-group">
                        <label for="owner-login-email">Owner Email Address</label>
                        <input type="email" id="owner-login-email" name="email" placeholder="owner@example.com" required>
                    </div>

                    <div class="form-group">
                        <label for="owner-login-password">Password</label>
                        <input type="password" id="owner-login-password" name="password" placeholder="Enter your password" required>
                    </div>

                    <button type="submit" name="login">Log In to Owner Portal</button>
                </form>

                <div class="auth-footer">
                    <p>Need an owner account? <a href="owner-signup.php">Create one here</a></p>
                </div>
            </section>
        </div>
    </div>
</div>

</body>
</html>
