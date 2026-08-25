<?php
require_once __DIR__ . '/../includes/auth_session.php';
eco_start_session('admin');
include __DIR__ . '/../config/db.php';

$error = '';

if (isset($_POST['signup'])) {
    $fullname = $_POST['fullname'];
    $email = $_POST['email'];
    $password = $_POST['password'];

    $safe_fullname = $conn->real_escape_string($fullname);
    $safe_email = $conn->real_escape_string($email);
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    $check_email = $conn->query("SELECT * FROM users WHERE email='$safe_email'");

    if ($check_email && $check_email->num_rows > 0) {
        $error = "Email is already registered!";
    } else {
        $sql = "INSERT INTO users (fullname, email, password, role) VALUES ('$safe_fullname', '$safe_email', '$hashed_password', 'admin')";
        if ($conn->query($sql)) {
            header("Location: admin-login.php?success=Admin account created! Please log in.");
            exit();
        } else {
            $error = "Something went wrong. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EcoTrade - Admin Portal Sign Up</title>
    <link rel="stylesheet" href="../assets/css/auth-style.css">
</head>
<body>

<div class="auth-container auth-container-user">
    <div class="glass-card user-auth-card admin-auth-card">
        <div class="user-auth-shell">
            <section class="user-auth-intro admin-auth-intro">
                <p class="auth-badge">Admin Portal</p>
                <p class="user-auth-kicker">Get Started</p>
                <h2>Create Your Admin Account</h2>
                <p class="auth-subtitle">Set up secure admin access for managing listings, user records, archive actions, and EcoTrade operations.</p>

                <div class="user-auth-points">
                    <div class="user-auth-point admin-auth-point">
                        <strong>Inventory Management</strong>
                        <span>Handle product updates, archiving, and redeployment with ease.</span>
                    </div>
                    <div class="user-auth-point admin-auth-point">
                        <strong>Admin Oversight</strong>
                        <span>Access user records and dashboard activity from one place.</span>
                    </div>
                    <div class="user-auth-point admin-auth-point">
                        <strong>Secure Access</strong>
                        <span>Create a protected admin account for operational control.</span>
                    </div>
                </div>
            </section>

            <section class="user-auth-form-panel admin-auth-form-panel">
                <div class="user-auth-form-head">
                    <h3>Open your admin account</h3>
                    <p>Use your details below to start with the admin portal.</p>
                </div>

                <?php if (!empty($error)): ?>
                    <p class="error-msg"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>

                <form action="admin-signup.php" method="POST">
                    <div class="form-group">
                        <label for="admin-signup-fullname">Full Name</label>
                        <input type="text" id="admin-signup-fullname" name="fullname" placeholder="Juan Dela Cruz" required>
                    </div>

                    <div class="form-group">
                        <label for="admin-signup-email">Admin Email Address</label>
                        <input type="email" id="admin-signup-email" name="email" placeholder="admin@example.com" required>
                    </div>

                    <div class="form-group">
                        <label for="admin-signup-password">Password</label>
                        <input type="password" id="admin-signup-password" name="password" placeholder="Create a secure password" required>
                    </div>

                    <button type="submit" name="signup">Create Admin Account</button>
                </form>

                <div class="auth-footer">
                    <p>Already have an admin account? <a href="admin-login.php">Log In</a></p>
                </div>
            </section>
        </div>
    </div>
</div>

</body>
</html>
