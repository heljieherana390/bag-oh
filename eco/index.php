<?php
session_start();
require_once __DIR__ . '/config/db.php';

// Make sure the ratings table exists (safe to run every load).
$conn->query("CREATE TABLE IF NOT EXISTS community_ratings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rating TINYINT UNSIGNED NOT NULL,
    reviewer_name VARCHAR(100) DEFAULT '',
    comment VARCHAR(500) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Handle a new community rating submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_rating'])) {
    $rating = isset($_POST['rating']) ? (int) $_POST['rating'] : 0;

    if ($rating >= 1 && $rating <= 5 && empty($_SESSION['ecotrade_rated'])) {
        $reviewer_name = trim($_POST['reviewer_name'] ?? '');
        $reviewer_name = $reviewer_name !== '' ? $reviewer_name : 'Anonymous';
        $comment = trim($_POST['comment'] ?? '');

        $safe_name = $conn->real_escape_string(mb_substr($reviewer_name, 0, 100));
        $safe_comment = $conn->real_escape_string(mb_substr($comment, 0, 500));

        $conn->query("INSERT INTO community_ratings (rating, reviewer_name, comment) VALUES ($rating, '$safe_name', '$safe_comment')");

        $_SESSION['ecotrade_rated'] = 1;
        $_SESSION['ecotrade_rating_flash'] = 'Salamat sa imong rating! Thank you for rating EcoTrade.';
    }

    header('Location: index.php#rate-us');
    exit();
}

$rating_flash = $_SESSION['ecotrade_rating_flash'] ?? '';
unset($_SESSION['ecotrade_rating_flash']);
$already_rated = !empty($_SESSION['ecotrade_rated']);

// Live stats for the hero section.
$junkshop_count = 0;
if ($js_result = $conn->query("SELECT COUNT(*) AS total FROM junk_shops WHERE approval_status='Approved'")) {
    $junkshop_count = (int) $js_result->fetch_assoc()['total'];
}

$transaction_count = 0;
if ($tx_result = $conn->query("SELECT COUNT(*) AS total FROM waste_transactions WHERE status='Accepted'")) {
    $transaction_count = (int) $tx_result->fetch_assoc()['total'];
}

$rating_count = 0;
$avg_rating = 0.0;
if ($rating_result = $conn->query("SELECT COUNT(*) AS total, AVG(rating) AS avg_rating FROM community_ratings")) {
    $rating_row = $rating_result->fetch_assoc();
    $rating_count = (int) $rating_row['total'];
    $avg_rating = $rating_row['avg_rating'] !== null ? (float) $rating_row['avg_rating'] : 0.0;
}
$avg_rating_display = $rating_count > 0 ? number_format($avg_rating, 1) : '—';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Find local junkshops, compare recycling prices, and connect through EcoTrade.">
    <title>EcoTrade | Smarter Recycling in Davao</title>
    <link rel="stylesheet" href="assets/css/landing.css">
</head>
<body>
    <header class="site-header">
        <nav class="site-nav landing-width" aria-label="Primary navigation">
            <a class="brand" href="index.php" aria-label="EcoTrade home"><span class="brand-mark">♻</span><span>Eco<span>Trade</span></span></a>
            <div class="nav-links"><a href="#how-it-works">How It Works</a><a href="#features">Features</a><a href="#portals">Portals</a></div>
            <div class="nav-actions"><a class="nav-login" href="#portals">Log in</a><a class="nav-register" href="pages/signup.php">Register</a></div>
        </nav>
    </header>

    <main>
        <section class="hero landing-width" aria-labelledby="welcome-title">
            <div class="hero-content">
                <p class="trust-badge"><span></span>Davao City's Recycling Marketplace</p>
                <h1>Find Trusted <em>Junkshops</em> in Davao</h1>
                <p class="hero-copy">Compare waste prices, locate nearby collection centers, and make every recyclable material count — simple, reliable, and community-powered.</p>
                <div class="hero-buttons"><a class="primary-button" href="auth/user-login.php">♻ Get Started</a><a class="text-button" href="#portals">Choose a portal <span>→</span></a><a class="text-button" href="#rate-us">Rate us <span>→</span></a></div>
                <div class="stats" aria-label="EcoTrade statistics"><div><strong><?php echo $junkshop_count; ?></strong><small>Junkshops</small></div><div><strong><?php echo $transaction_count; ?></strong><small>Transactions made</small></div><div><strong><?php echo htmlspecialchars($avg_rating_display); ?><span>★</span></strong><small>Community rating<?php if ($rating_count > 0): ?> (<?php echo $rating_count; ?>)<?php endif; ?></small></div></div>
            </div>
            <div class="hero-art" aria-label="Illustration of a junkshop weighing scale tipping toward a stack of coins as recyclables are weighed">
                <svg class="scale-scene" viewBox="0 0 460 460" preserveAspectRatio="xMidYMid meet" role="img" aria-hidden="true">
                    <defs>
                        <radialGradient id="bgBlob" cx="50%" cy="45%" r="65%">
                            <stop offset="0%" stop-color="#12513b" stop-opacity=".9"/>
                            <stop offset="100%" stop-color="#12513b" stop-opacity="0"/>
                        </radialGradient>
                        <linearGradient id="coinFace" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#ffe08a"/>
                            <stop offset="100%" stop-color="#e78d00"/>
                        </linearGradient>
                        <radialGradient id="coinGlow" cx="50%" cy="50%" r="50%">
                            <stop offset="0%" stop-color="#ffb51e" stop-opacity=".55"/>
                            <stop offset="100%" stop-color="#ffb51e" stop-opacity="0"/>
                        </radialGradient>
                    </defs>

                    <path class="bg-blob" d="M230,60 C320,55 400,110 415,200 C430,295 380,375 285,405 C190,435 90,400 55,310 C22,225 55,130 130,90 C165,72 195,63 230,60 Z" fill="url(#bgBlob)"/>

                    <g transform="translate(70,120)"><g class="drift drift-one"><circle r="17" fill="rgba(112,232,174,.16)"/><text y="6" text-anchor="middle" font-size="16">&#9851;</text></g></g>
                    <g transform="translate(388,300)"><g class="drift drift-two"><circle r="14" fill="rgba(112,232,174,.16)"/><text y="5" text-anchor="middle" font-size="13">&#9851;</text></g></g>
                    <g transform="translate(258,50)"><g class="drift drift-three"><circle r="12" fill="rgba(112,232,174,.16)"/><text y="4" text-anchor="middle" font-size="11">&#9851;</text></g></g>

                    <path class="stand-foot" d="M180,438 L280,438 L262,452 L198,452 Z" fill="#123526"/>
                    <rect class="stand-post" x="225" y="150" width="10" height="288" rx="4" fill="#1c4a38"/>
                    <circle class="stand-pivot" cx="230" cy="150" r="9" fill="#2f6b52"/>

                    <g class="scale-beam">
                        <rect x="110" y="146" width="240" height="8" rx="4" fill="#2f6b52"/>

                        <line x1="110" y1="150" x2="110" y2="215" stroke="#2f6b52" stroke-width="3"/>
                        <path d="M70,215 Q110,240 150,215" fill="none" stroke="#2f6b52" stroke-width="4" stroke-linecap="round"/>
                        <rect x="86" y="150" width="18" height="52" rx="6" fill="#70e8ae" opacity=".9"/>
                        <rect x="91" y="140" width="8" height="13" rx="3" fill="#70e8ae" opacity=".9"/>
                        <rect x="107" y="167" width="24" height="38" rx="5" fill="#bfe9d4"/>
                        <rect x="107" y="167" width="24" height="8" rx="4" fill="#8fd0ac"/>
                        <rect x="132" y="176" width="30" height="29" rx="3" fill="#d1a15f"/>
                        <rect x="132" y="185" width="30" height="4" fill="#8a6636"/>
                        <rect x="132" y="195" width="30" height="4" fill="#8a6636"/>

                        <line x1="350" y1="150" x2="350" y2="215" stroke="#2f6b52" stroke-width="3"/>
                        <path d="M310,215 Q350,240 390,215" fill="none" stroke="#2f6b52" stroke-width="4" stroke-linecap="round"/>
                        <circle cx="350" cy="198" r="46" fill="url(#coinGlow)"/>
                        <ellipse cx="350" cy="207" rx="27" ry="10" fill="url(#coinFace)" stroke="#c97600" stroke-width="1.5"/>
                        <ellipse cx="350" cy="196" rx="27" ry="10" fill="url(#coinFace)" stroke="#c97600" stroke-width="1.5"/>
                        <ellipse cx="350" cy="185" rx="27" ry="10" fill="url(#coinFace)" stroke="#c97600" stroke-width="1.5"/>
                        <text x="350" y="190" text-anchor="middle" font-size="14" font-weight="800" fill="#7a4a00">&#8369;</text>
                    </g>
                </svg>
                <div class="scene-caption">EVERY KILO<br><b>PAYS OFF</b></div>
            </div>
        </section>

        <section class="how-it-works landing-width" id="how-it-works" aria-labelledby="how-it-works-title">
            <div class="how-it-works-heading">
                <p class="how-kicker">How it works</p>
                <h2 id="how-it-works-title">4 Simple Steps to Recycle Smarter</h2>
                <p>Find a trusted junkshop, check current waste prices, and turn recyclable materials into value in one place.</p>
            </div>
            <div class="how-steps">
                <article class="how-step-card">
                    <p class="how-step-number"><span></span>Step 01</p>
                    <div class="how-step-icon" aria-hidden="true">&#128269;</div>
                    <h3>Find a Junkshop</h3>
                    <p>Browse approved junkshops in Davao and choose one that is open and convenient for you.</p>
                </article>
                <article class="how-step-card">
                    <p class="how-step-number"><span></span>Step 02</p>
                    <div class="how-step-icon" aria-hidden="true">&#8369;</div>
                    <h3>Compare Waste Prices</h3>
                    <p>Check the latest prices per kilogram for paper, plastic, metal, and other recyclables.</p>
                </article>
                <article class="how-step-card">
                    <p class="how-step-number"><span></span>Step 03</p>
                    <div class="how-step-icon" aria-hidden="true">&#10003;</div>
                    <h3>Send a Request</h3>
                    <p>Select your material and send a transaction request directly to your chosen junkshop.</p>
                </article>
                <article class="how-step-card">
                    <p class="how-step-number"><span></span>Step 04</p>
                    <div class="how-step-icon" aria-hidden="true">&#9851;</div>
                    <h3>Recycle with Purpose</h3>
                    <p>Complete your transaction and help build cleaner communities through responsible recycling.</p>
                </article>
            </div>
        </section>

        <section class="portal-section landing-width" id="portals" aria-labelledby="portal-title">
            <div class="section-heading"><p class="section-kicker">Your EcoTrade account</p><h2 id="portal-title">Choose your portal</h2><p>Log in to an existing account or register for the access that fits you.</p></div>
            <div class="portal-grid">
                <article class="portal-card user-card"><div class="portal-icon">♻</div><p class="portal-label">For recyclers</p><h3>User</h3><p>Find shops, compare waste prices, and manage transactions.</p><div class="portal-actions"><a class="button button-primary" href="auth/user-login.php">Log in</a><a class="button button-secondary" href="auth/user-signup.php">Register</a></div></article>
                <article class="portal-card owner-card"><div class="portal-icon">⌂</div><p class="portal-label">For junkshops</p><h3>Owner</h3><p>Manage your shop, products, listings, and requests.</p><div class="portal-actions"><a class="button button-primary" href="auth/owner-login.php">Log in</a><a class="button button-secondary" href="auth/owner-signup.php">Register</a></div></article>
                <article class="portal-card admin-card"><div class="portal-icon">✦</div><p class="portal-label">For management</p><h3>Admin</h3><p>Oversee accounts, listings, and marketplace activity.</p><div class="portal-actions"><a class="button button-primary" href="auth/admin-login.php">Log in</a><a class="button button-secondary" href="auth/admin-signup.php">Register</a></div></article>
            </div>
        </section>

        <section class="feature-strip" id="features"><div class="landing-width"><span>✓ Transparent prices</span><span>✓ Local collection centers</span><span>✓ Better recycling habits</span></div></section>
    </main>

    <footer class="site-footer" id="rate-us">
        <div class="landing-width footer-grid">
            <div class="footer-about">
                <a class="brand" href="index.php" aria-label="EcoTrade home"><span class="brand-mark">♻</span><span>Eco<span>Trade</span></span></a>
                <p>Davao City's community-powered recycling marketplace.</p>
                <p class="footer-summary">
                    <strong><?php echo htmlspecialchars($avg_rating_display); ?></strong><span aria-hidden="true">★</span>
                    <?php echo $rating_count > 0 ? 'from ' . $rating_count . ' rating' . ($rating_count === 1 ? '' : 's') : 'No ratings yet — be the first!'; ?>
                </p>
            </div>

            <div class="footer-rate-card">
                <h3>Rate EcoTrade</h3>
                <p>Tell the community how your experience has been.</p>

                <?php if ($rating_flash !== ''): ?>
                    <p class="footer-rate-flash"><?php echo htmlspecialchars($rating_flash); ?></p>
                <?php endif; ?>

                <?php if ($already_rated): ?>
                    <p class="footer-rate-thanks">Salamat! You've already shared a rating from this browser.</p>
                <?php else: ?>
                    <form method="POST" action="index.php#rate-us" class="footer-rate-form">
                        <div class="star-rating" aria-label="Rate from 1 to 5 stars">
                            <input type="radio" id="rate-star-5" name="rating" value="5" required><label for="rate-star-5" aria-label="5 stars">★</label>
                            <input type="radio" id="rate-star-4" name="rating" value="4"><label for="rate-star-4" aria-label="4 stars">★</label>
                            <input type="radio" id="rate-star-3" name="rating" value="3"><label for="rate-star-3" aria-label="3 stars">★</label>
                            <input type="radio" id="rate-star-2" name="rating" value="2"><label for="rate-star-2" aria-label="2 stars">★</label>
                            <input type="radio" id="rate-star-1" name="rating" value="1"><label for="rate-star-1" aria-label="1 star">★</label>
                        </div>
                        <input type="text" name="reviewer_name" maxlength="100" placeholder="Your name (optional)">
                        <textarea name="comment" maxlength="500" rows="2" placeholder="Share a short comment (optional)"></textarea>
                        <button type="submit" name="submit_rating" class="button button-primary footer-rate-submit">Submit rating</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <div class="landing-width footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> EcoTrade. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>
