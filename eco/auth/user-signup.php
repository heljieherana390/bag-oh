<?php
require_once __DIR__ . '/../includes/auth_session.php';
eco_start_session('user');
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
        $sql = "INSERT INTO users (fullname, email, password, role, email_verified) VALUES ('$safe_fullname', '$safe_email', '$hashed_password', 'user', 1)";
        if ($conn->query($sql)) {
            header('Location: user-login.php?success=' . urlencode('Account created successfully. Please log in.'));
            exit();
        }

        $error = "Something went wrong. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EcoTrade - User Portal Sign Up</title>
    <link rel="stylesheet" href="../assets/css/auth-style.css">
</head>
<body>

<div class="auth-container auth-container-user">
    <div class="glass-card user-auth-card">
        <div class="user-auth-shell">
            <section class="user-auth-intro">
                <p class="auth-badge">User Portal</p>
                <p class="user-auth-kicker">Get Started</p>
                <h2>Create Your User Account</h2>
                <p class="auth-subtitle">Join EcoTrade to explore recyclable material prices, local junkshops, and a cleaner way to manage your eco activity.</p>

                <div class="user-auth-points">
                    <div class="user-auth-point">
                        <strong>Quick Registration</strong>
                        <span>Create your account in a few simple steps.</span>
                    </div>
                    <div class="user-auth-point">
                        <strong>Practical Insights</strong>
                        <span>View current buying rates and useful market info.</span>
                    </div>
                    <div class="user-auth-point">
                        <strong>Local Discovery</strong>
                        <span>Browse trusted collection points around Davao City.</span>
                    </div>
                </div>
            </section>

            <section class="user-auth-form-panel">
                <div class="user-auth-form-head">
                    <h3>Open your account</h3>
                    <p>Use your details below to start with the user portal.</p>
                </div>

                <?php if (!empty($error)): ?>
                    <p class="error-msg"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>

                <form action="user-signup.php" method="POST">
                    <div class="form-group">
                        <label for="user-signup-fullname">Full Name</label>
                        <input type="text" id="user-signup-fullname" name="fullname" placeholder="Juan Dela Cruz" required>
                    </div>

                    <div class="form-group">
                        <label for="user-signup-email">Email Address</label>
                        <input type="email" id="user-signup-email" name="email" placeholder="you@example.com" required>
                    </div>

                    <div class="form-group">
                        <label for="user-signup-password">Password</label>
                        <input type="password" id="user-signup-password" name="password" placeholder="Create a secure password" required>
                    </div>

                    <button type="submit" name="signup">Create User Account</button>
                </form>

                <div class="auth-footer">
                    <p>Already have a user account? <a href="user-login.php">Log In</a></p>
                </div>
            </section>
        </div>
    </div>
</div>

</body>
</html>
