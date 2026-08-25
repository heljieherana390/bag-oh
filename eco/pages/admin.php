<?php
require_once __DIR__ . '/../includes/auth_session.php';
eco_start_session('admin');
include __DIR__ . '/../config/db.php';

$conn->query("CREATE TABLE IF NOT EXISTS admin_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_name VARCHAR(255) NOT NULL,
    category VARCHAR(255) NOT NULL,
    price_per_kg DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    archived_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$conn->query("CREATE TABLE IF NOT EXISTS owner_accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    shop_id INT DEFAULT NULL,
    fullname VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    signup_password VARCHAR(255) DEFAULT '',
    approval_status VARCHAR(40) NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY owner_accounts_user_id_unique (user_id),
    UNIQUE KEY owner_accounts_email_unique (email)
)");

$conn->query("CREATE TABLE IF NOT EXISTS junk_shops (
    id INT AUTO_INCREMENT PRIMARY KEY,
    owner_user_id INT DEFAULT NULL,
    name VARCHAR(255) NOT NULL,
    address VARCHAR(255) NOT NULL,
    phone VARCHAR(80) NOT NULL,
    hours VARCHAR(120) NOT NULL,
    status VARCHAR(80) NOT NULL DEFAULT 'Open',
    approval_status VARCHAR(40) NOT NULL DEFAULT 'Approved',
    business_permit_no VARCHAR(120) DEFAULT '',
    valid_id_type VARCHAR(120) DEFAULT '',
    valid_id_no VARCHAR(120) DEFAULT '',
    registration_no VARCHAR(120) DEFAULT '',
    lat DECIMAL(10,7) NOT NULL DEFAULT 0,
    lng DECIMAL(10,7) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

if (empty($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: /eco/auth/admin-login.php');
    exit();
}

$conn->query("CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recipient_role VARCHAR(40) NOT NULL,
    recipient_user_id INT DEFAULT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    link VARCHAR(255) DEFAULT '',
    report_id INT DEFAULT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$admin_notification_report_id_check = $conn->query("SHOW COLUMNS FROM notifications LIKE 'report_id'");
if ($admin_notification_report_id_check && $admin_notification_report_id_check->num_rows === 0) {
    $conn->query("ALTER TABLE notifications ADD report_id INT DEFAULT NULL AFTER link");
}

$notification_report_id_check = $conn->query("SHOW COLUMNS FROM notifications LIKE 'report_id'");
if ($notification_report_id_check && $notification_report_id_check->num_rows === 0) {
    $conn->query("ALTER TABLE notifications ADD report_id INT DEFAULT NULL AFTER link");
}

$conn->query("CREATE TABLE IF NOT EXISTS user_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    user_name VARCHAR(255) NOT NULL,
    user_email VARCHAR(255) NOT NULL,
    category VARCHAR(80) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    status VARCHAR(40) NOT NULL DEFAULT 'New',
    junk_shop_id INT DEFAULT NULL,
    junk_shop_name VARCHAR(255) DEFAULT '',
    junk_shop_owner_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$report_columns = [
    'junk_shop_id' => "ALTER TABLE user_reports ADD junk_shop_id INT DEFAULT NULL AFTER status",
    'junk_shop_name' => "ALTER TABLE user_reports ADD junk_shop_name VARCHAR(255) DEFAULT '' AFTER junk_shop_id",
    'junk_shop_owner_id' => "ALTER TABLE user_reports ADD junk_shop_owner_id INT DEFAULT NULL AFTER junk_shop_name"
];
foreach ($report_columns as $column => $alter_sql) {
    $column_result = $conn->query("SHOW COLUMNS FROM user_reports LIKE '$column'");
    if ($column_result && $column_result->num_rows === 0) {
        $conn->query($alter_sql);
    }
}

if (isset($_POST['mark_admin_notifications_read'])) {
    $conn->query("UPDATE notifications SET is_read=1 WHERE recipient_role='admin' AND is_read=0");
    exit();
}

if (isset($_POST['send_owner_report_notice'])) {
    $report_id = isset($_POST['report_id']) ? (int) $_POST['report_id'] : 0;
    $owner_notice = trim((string) ($_POST['owner_notice'] ?? ''));
    $report_result = $report_id > 0 ? $conn->query("SELECT junk_shop_name, junk_shop_owner_id FROM user_reports WHERE id=$report_id LIMIT 1") : false;
    $report = $report_result && $report_result->num_rows > 0 ? $report_result->fetch_assoc() : null;

    if ($report && (int) $report['junk_shop_owner_id'] > 0 && $owner_notice !== '') {
        $owner_user_id = (int) $report['junk_shop_owner_id'];
        $safe_notice = $conn->real_escape_string($owner_notice);
        $safe_shop_name = $conn->real_escape_string($report['junk_shop_name']);
        $notice_title = $conn->real_escape_string('Admin notice: junkshop report');
        $notice_message = $conn->real_escape_string('A user reported ' . $report['junk_shop_name'] . '. Admin message: ' . $owner_notice);
        $notice_link = $conn->real_escape_string('owner.php?page=dashboard');

        $conn->query("INSERT INTO notifications (recipient_role, recipient_user_id, title, message, link, report_id) VALUES ('owner', $owner_user_id, '$notice_title', '$notice_message', '$notice_link', $report_id)");
        $conn->query("UPDATE user_reports SET status='Owner notified' WHERE id=$report_id LIMIT 1");
        $_SESSION['admin_flash_success'] = 'Message sent to the owner of ' . $report['junk_shop_name'] . '.';
    } else {
        $_SESSION['admin_flash_success'] = 'Enter a message and select a report linked to a junkshop owner.';
    }

    header('Location: admin.php?page=reports');
    exit();
}

if (isset($_GET['approve_owner'])) {
    $owner_account_id = (int) $_GET['approve_owner'];
    $owner_account_result = $conn->query("SELECT user_id, fullname FROM owner_accounts WHERE id=$owner_account_id LIMIT 1");
    $owner_account = $owner_account_result ? $owner_account_result->fetch_assoc() : null;

    if ($owner_account) {
        $user_id = (int) $owner_account['user_id'];
        $approval_message = $conn->real_escape_string('Your owner account was approved by the admin.');
        $approval_link = $conn->real_escape_string('/eco/auth/owner-login.php?success=' . urlencode('Your owner account was approved by the admin.'));

        $conn->query("UPDATE owner_accounts SET approval_status='Approved' WHERE id=$owner_account_id LIMIT 1");
        $conn->query("UPDATE junk_shops SET approval_status='Approved' WHERE owner_user_id=$user_id");
        $conn->query("INSERT INTO notifications (recipient_role, recipient_user_id, title, message, link)
            VALUES ('owner', $user_id, 'Owner account approved', '$approval_message', '$approval_link')");

        $approved_shop_name = $conn->real_escape_string($owner_account['fullname']);
        $approved_notice = $conn->real_escape_string('A new junkshop is now approved and visible to users on the dashboard.');
        $approved_notice_link = $conn->real_escape_string('user.php?page=waste-pricing');
        $conn->query("INSERT INTO notifications (recipient_role, recipient_user_id, title, message, link)
            VALUES ('user', NULL, 'New owner approved', '$approved_notice', '$approved_notice_link')");

        $_SESSION['admin_flash_success'] = 'Owner account approved.';
    }

    header('Location: admin.php?page=owner-users');
    exit();
}

if (isset($_GET['decline_owner'])) {
    $owner_account_id = (int) $_GET['decline_owner'];
    $owner_account_result = $conn->query("SELECT user_id, fullname FROM owner_accounts WHERE id=$owner_account_id LIMIT 1");
    $owner_account = $owner_account_result ? $owner_account_result->fetch_assoc() : null;

    if ($owner_account) {
        $user_id = (int) $owner_account['user_id'];
        $decline_message = $conn->real_escape_string('Your owner account was declined by the admin. Please contact support.');
        $decline_link = $conn->real_escape_string('/eco/auth/owner-login.php?error=' . urlencode('Your owner account was declined by the admin. Please contact support.'));

        $conn->query("UPDATE owner_accounts SET approval_status='Declined' WHERE id=$owner_account_id LIMIT 1");
        $conn->query("UPDATE junk_shops SET approval_status='Declined' WHERE owner_user_id=$user_id");
        $conn->query("INSERT INTO notifications (recipient_role, recipient_user_id, title, message, link)
            VALUES ('owner', $user_id, 'Owner account declined', '$decline_message', '$decline_link')");

        $_SESSION['admin_flash_success'] = 'Owner account declined.';
    }

    header('Location: admin.php?page=owner-users');
    exit();
}

if (isset($_POST['post_suggested_price'])) {
    $suggested_item = trim((string) ($_POST['suggested_item_name'] ?? ''));
    $suggested_category = trim((string) ($_POST['suggested_category'] ?? ''));
    $suggested_price = isset($_POST['suggested_price_per_kg']) ? (float) $_POST['suggested_price_per_kg'] : -1;

    if ($suggested_item !== '' && $suggested_category !== '' && $suggested_price >= 0) {
        $safe_item = $conn->real_escape_string($suggested_item);
        $safe_category = $conn->real_escape_string($suggested_category);
        $price_saved = $conn->query("INSERT INTO admin_items (item_name, category, price_per_kg) VALUES ('$safe_item', '$safe_category', $suggested_price)");

        if ($price_saved) {
            $notice_message = $conn->real_escape_string('Admin suggested a new market price: ' . $suggested_item . ' at ₱' . number_format($suggested_price, 2) . '/kg.');
            $notice_link = $conn->real_escape_string('owner.php?page=suggested-market-prices');
            $conn->query("INSERT INTO notifications (recipient_role, recipient_user_id, title, message, link) SELECT 'owner', oa.user_id, 'New suggested market price', '$notice_message', '$notice_link' FROM owner_accounts oa INNER JOIN junk_shops js ON js.id=oa.shop_id WHERE oa.approval_status='Approved' AND js.approval_status='Approved'");
            $_SESSION['admin_flash_success'] = 'Suggested price posted to approved junkshop owners.';
        }
    } else {
        $_SESSION['admin_flash_success'] = 'Complete the item, category, and valid price before posting.';
    }

    header('Location: admin.php?page=market-rates');
    exit();
}

$allowed_pages = ['overview', 'users', 'owner-users', 'reports', 'archive', 'transactions', 'market-rates', 'collection-centers'];
$page = isset($_GET['page']) && in_array($_GET['page'], $allowed_pages, true) ? $_GET['page'] : 'overview';
$page_title = ucwords(str_replace('-', ' ', $page));
$display_name = $_SESSION['fullname'] ?? 'Administrator';
$avatar_letter = strtoupper(substr($display_name, 0, 1));
$admin_flash_success = $_SESSION['admin_flash_success'] ?? '';
unset($_SESSION['admin_flash_success']);
$user_count = $archive_count = $pending_requests = $listing_count = $transaction_total = $approved_total = 0;
$approval_rate = 0;
$admin_notifications = $users = $items = $admin_items = $archived_items = $recent_transactions = $collection_centers = $user_reports = [];
$regular_users = $owner_users = [];
$owner_user_count = 0;
$owner_pricing_alerts = [];
$underpriced_owner_count = 0;
$admin_unread_notification_count = 0;
$edit_state = $item_name = $category = $price = '';

$reports_result = $conn->query("SELECT * FROM user_reports ORDER BY created_at DESC, id DESC LIMIT 100");
if ($reports_result && $reports_result->num_rows > 0) {
    $user_reports = $reports_result->fetch_all(MYSQLI_ASSOC);
}

$user_count_result = $conn->query("SELECT COUNT(*) AS total FROM users");
if ($user_count_result && $user_count_result->num_rows > 0) {
    $user_count = (int) $user_count_result->fetch_assoc()['total'];
}

$admin_notifications_result = $conn->query("SELECT id, title, message, link, report_id, created_at FROM notifications WHERE recipient_role='admin' ORDER BY created_at DESC LIMIT 10");
if ($admin_notifications_result && $admin_notifications_result->num_rows > 0) {
    $admin_notifications = $admin_notifications_result->fetch_all(MYSQLI_ASSOC);
}

$admin_unread_notification_count_result = $conn->query("SELECT COUNT(*) AS total FROM notifications WHERE recipient_role='admin' AND is_read=0");
if ($admin_unread_notification_count_result && $admin_unread_notification_count_result->num_rows > 0) {
    $admin_unread_notification_count = (int) $admin_unread_notification_count_result->fetch_assoc()['total'];
}

$users_result = $conn->query("
    SELECT u.*,
           oa.id AS owner_account_id,
           oa.approval_status AS owner_approval_status,
           oa.signup_password,
           js.name AS owner_shop_name,
           js.business_permit_no,
           js.valid_id_type,
           js.valid_id_no,
           js.registration_no
    FROM users u
    LEFT JOIN owner_accounts oa ON oa.user_id = u.id
    LEFT JOIN junk_shops js ON js.owner_user_id = u.id
    ORDER BY u.id DESC
");
if ($users_result && $users_result->num_rows > 0) {
    $users = $users_result->fetch_all(MYSQLI_ASSOC);
    foreach ($users as $registered_user) {
        if (($registered_user['role'] ?? '') === 'owner') {
            $owner_users[] = $registered_user;
        } else {
            $regular_users[] = $registered_user;
        }
    }
    $owner_user_count = count($owner_users);
}

$collection_centers_result = $conn->query("
    SELECT js.id, js.name, js.address, js.phone, js.hours, js.status,
           js.approval_status, js.lat, js.lng,
           COALESCE(u.fullname, oa.fullname, 'Owner not linked') AS owner_name,
           COALESCE(u.email, oa.email, '') AS owner_email
    FROM junk_shops js
    LEFT JOIN owner_accounts oa ON oa.shop_id = js.id
    LEFT JOIN users u ON u.id = COALESCE(js.owner_user_id, oa.user_id)
    WHERE js.approval_status='Approved'
    ORDER BY js.name ASC
");
if ($collection_centers_result && $collection_centers_result->num_rows > 0) {
    while ($center = $collection_centers_result->fetch_assoc()) {
        $center['area'] = $center['address'];
        $center['schedule'] = $center['hours'];
        $collection_centers[] = $center;
    }
}

$items_result = $conn->query("SELECT * FROM admin_items ORDER BY id DESC LIMIT 20");
if ($items_result && $items_result->num_rows > 0) {
    $items = $items_result->fetch_all(MYSQLI_ASSOC);
}

$admin_items_result = $conn->query("SELECT * FROM admin_items ORDER BY id DESC LIMIT 20");
if ($admin_items_result && $admin_items_result->num_rows > 0) {
    $admin_items = $admin_items_result->fetch_all(MYSQLI_ASSOC);
}

$owner_pricing_result = $conn->query("
    SELECT sp.item_name, sp.category, sp.price_per_kg AS owner_price,
           js.name AS shop_name,
           COALESCE(u.fullname, oa.fullname, 'Owner not linked') AS owner_name,
           ai.price_per_kg AS market_price
    FROM shop_products sp
    INNER JOIN junk_shops js ON js.id = sp.shop_id
    LEFT JOIN owner_accounts oa ON oa.shop_id = js.id
    LEFT JOIN users u ON u.id = COALESCE(js.owner_user_id, oa.user_id)
    LEFT JOIN admin_items ai ON LOWER(TRIM(ai.item_name)) = LOWER(TRIM(sp.item_name))
    WHERE js.approval_status = 'Approved'
    ORDER BY js.name ASC, sp.item_name ASC
");
if ($owner_pricing_result) {
    while ($pricing = $owner_pricing_result->fetch_assoc()) {
        $pricing['owner_price'] = (float) $pricing['owner_price'];
        $pricing['market_price'] = $pricing['market_price'] !== null ? (float) $pricing['market_price'] : null;
        $pricing['difference'] = $pricing['market_price'] !== null ? $pricing['owner_price'] - $pricing['market_price'] : null;
        $pricing['is_underpriced'] = $pricing['market_price'] !== null && $pricing['owner_price'] < $pricing['market_price'];
        if ($pricing['is_underpriced']) {
            $underpriced_owner_count++;
        }
        $owner_pricing_alerts[] = $pricing;
    }
}

$pending_requests_result = $conn->query("SELECT COUNT(*) AS total FROM waste_transactions WHERE status='Pending'");
if ($pending_requests_result && $pending_requests_result->num_rows > 0) {
    $pending_requests = (int) $pending_requests_result->fetch_assoc()['total'];
}

$listing_count_result = $conn->query("SELECT COUNT(*) AS total FROM admin_items");
if ($listing_count_result && $listing_count_result->num_rows > 0) {
    $listing_count = (int) $listing_count_result->fetch_assoc()['total'];
}

$transaction_total_result = $conn->query("SELECT COUNT(*) AS total FROM waste_transactions");
if ($transaction_total_result && $transaction_total_result->num_rows > 0) {
    $transaction_total = (int) $transaction_total_result->fetch_assoc()['total'];
}

$approved_total_result = $conn->query("SELECT COUNT(*) AS total FROM waste_transactions WHERE status='Accepted'");
if ($approved_total_result && $approved_total_result->num_rows > 0) {
    $approved_total = (int) $approved_total_result->fetch_assoc()['total'];
}

if ($transaction_total > 0) {
    $approval_rate = (int) round(($approved_total / $transaction_total) * 100);
}

$recent_transactions_result = $conn->query("SELECT * FROM waste_transactions ORDER BY created_at DESC LIMIT 10");
if ($recent_transactions_result && $recent_transactions_result->num_rows > 0) {
    $recent_transactions = $recent_transactions_result->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EcoTrade - Admin Dashboard</title>
    <link rel="stylesheet" href="/eco/assets/css/admin-style.css">
    <?php if ($page === 'collection-centers'): ?>
    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
        crossorigin=""
    >
    <?php endif; ?>
</head>
<body>

<div class="main-layout">
    <input type="checkbox" id="admin-menu-toggle" class="admin-menu-toggle">
    <label for="admin-menu-toggle" class="admin-menu-overlay" aria-hidden="true"></label>
    <aside class="sidebar">
        <div class="sidebar-topbar">
                <label for="admin-menu-toggle" class="admin-drawer-close" aria-label="Close menu">&times;</label>
        </div>
        <div class="logo">
            <img src="../uploads/default.jpg" alt="Logo">
            <div>
                <h3>EcoTrade</h3>
                <p>Davao City • Admin Portal</p>
            </div>
        </div>

        <nav class="side-nav">
            <ul>
                <li class="<?php echo $page === 'overview' ? 'active' : ''; ?>"><a href="admin.php?page=overview">Overview</a></li>
                <li class="<?php echo $page === 'users' ? 'active' : ''; ?>"><a href="admin.php?page=users">Users <span class="badge badge-green"><?php echo count($regular_users); ?></span></a></li>
                <li class="<?php echo $page === 'owner-users' ? 'active' : ''; ?>"><a href="admin.php?page=owner-users">Junkshop Owners <span class="badge badge-green"><?php echo $owner_user_count; ?></span></a></li>
                <li class="<?php echo $page === 'archive' ? 'active' : ''; ?>"><a href="admin.php?page=archive">Archive <span class="badge badge-grey"><?php echo $archive_count; ?></span></a></li>
                <li class="<?php echo $page === 'transactions' ? 'active' : ''; ?>"><a href="admin.php?page=transactions">Transactions <span class="badge badge-green"><?php echo $pending_requests; ?></span></a></li>
                <li class="<?php echo $page === 'reports' ? 'active' : ''; ?>"><a href="admin.php?page=reports">User Reports <span class="badge badge-grey"><?php echo count($user_reports); ?></span></a></li>

                <li class="nav-section">PRICING</li>
                <li class="<?php echo $page === 'market-rates' ? 'active' : ''; ?>"><a href="admin.php?page=market-rates">Market Rates &amp; Pricing</a></li>

                <li class="nav-section">GEOLOCATION</li>
                <li class="<?php echo $page === 'collection-centers' ? 'active' : ''; ?>"><a href="admin.php?page=collection-centers">Collection Centers</a></li>
                <li class="nav-section">ACCOUNT</li>
                <li><a href="../auth/logout.php?portal=admin" class="admin-drawer-logout" onclick="return confirm('Are you sure you want to log out?')">Log Out</a></li>
            </ul>
        </nav>

    </aside>

    <main class="content-wrapper">
        <header class="top-header">
            <div class="header-left">
                <label for="admin-menu-toggle" class="admin-menu-button" aria-label="Open menu">
                    <span></span>
                    <span></span>
                    <span></span>
                </label>
                <h2 class="page-title"><?php echo htmlspecialchars($page_title); ?></h2>
            </div>

            <div class="header-right">
                <div class="search-bar">
                    <input type="text" placeholder="Search listings, users...">
                </div>

                <div class="icon-group">
                    <details class="admin-notification-menu" id="admin-notification-menu">
                        <summary class="icon-notification" aria-label="Open notifications">
                            <?php if ($admin_unread_notification_count > 0): ?>
                                <span><?php echo $admin_unread_notification_count; ?></span>
                            <?php endif; ?>
                        </summary>
                        <div class="admin-notification-list">
                            <?php if (empty($admin_notifications)): ?>
                                <p>No notifications yet.</p>
                            <?php else: ?>
                                <?php foreach ($admin_notifications as $notification): ?>
                                    <?php $is_owner_reply_notice = (int) ($notification['report_id'] ?? 0) > 0; ?>
                                    <?php if ($is_owner_reply_notice): ?>
                                        <button
                                            type="button"
                                            class="admin-notification-report-trigger"
                                            data-title="<?php echo htmlspecialchars($notification['title']); ?>"
                                            data-message="<?php echo htmlspecialchars($notification['message']); ?>"
                                            data-date="<?php echo htmlspecialchars(date('M d, h:i A', strtotime($notification['created_at']))); ?>"
                                        >
                                            <strong><?php echo htmlspecialchars($notification['title']); ?></strong>
                                            <small><?php echo htmlspecialchars($notification['message']); ?></small>
                                            <em><?php echo htmlspecialchars(date('M d, h:i A', strtotime($notification['created_at']))); ?></em>
                                        </button>
                                    <?php else: ?>
                                        <a href="<?php echo htmlspecialchars(!empty($notification['link']) ? $notification['link'] : 'admin.php?page=overview'); ?>">
                                            <strong><?php echo htmlspecialchars($notification['title']); ?></strong>
                                            <small><?php echo htmlspecialchars($notification['message']); ?></small>
                                            <em><?php echo htmlspecialchars(date('M d, h:i A', strtotime($notification['created_at']))); ?></em>
                                        </a>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </details>
                    <span class="icon-message"></span>
                </div>

                <div class="admin-modal-overlay" id="admin-report-notice-modal">
                    <div class="admin-modal" role="dialog" aria-modal="true" aria-labelledby="admin-report-notice-title">
                        <button type="button" class="admin-modal-close" id="admin-report-notice-close" aria-label="Close">&times;</button>
                        <p class="admin-modal-eyebrow" id="admin-report-notice-title">Notification</p>
                        <p class="admin-modal-message" id="admin-report-notice-message"></p>
                        <em class="admin-modal-date" id="admin-report-notice-date"></em>
                        <div class="admin-modal-actions">
                            <a href="admin.php?page=reports" class="admin-modal-link">View reports</a>
                            <button type="button" class="admin-modal-ok" id="admin-report-notice-ok">Close</button>
                        </div>
                    </div>
                </div>

                <script>
                    (function () {
                        const notificationMenu = document.getElementById('admin-notification-menu');
                        if (!notificationMenu) return;

                        notificationMenu.addEventListener('toggle', () => {
                            if (!notificationMenu.open) return;
                            const badge = notificationMenu.querySelector('summary span');
                            if (badge) badge.remove();

                            fetch('admin.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                body: 'mark_admin_notifications_read=1'
                            });
                        });
                    })();

                    (function () {
                        const modal = document.getElementById('admin-report-notice-modal');
                        if (!modal) return;

                        const titleEl = document.getElementById('admin-report-notice-title');
                        const messageEl = document.getElementById('admin-report-notice-message');
                        const dateEl = document.getElementById('admin-report-notice-date');
                        const closeBtn = document.getElementById('admin-report-notice-close');
                        const okBtn = document.getElementById('admin-report-notice-ok');
                        const notificationMenu = document.getElementById('admin-notification-menu');

                        function openModal(trigger) {
                            titleEl.textContent = trigger.dataset.title || 'Notification';
                            messageEl.textContent = trigger.dataset.message || '';
                            dateEl.textContent = trigger.dataset.date || '';
                            modal.classList.add('is-open');
                            if (notificationMenu && notificationMenu.open) {
                                notificationMenu.removeAttribute('open');
                            }
                        }

                        function closeModal() {
                            modal.classList.remove('is-open');
                        }

                        document.querySelectorAll('.admin-notification-report-trigger').forEach((trigger) => {
                            trigger.addEventListener('click', () => openModal(trigger));
                        });

                        closeBtn.addEventListener('click', closeModal);
                        okBtn.addEventListener('click', closeModal);
                        modal.addEventListener('click', (event) => {
                            if (event.target === modal) closeModal();
                        });
                    })();
                </script>

                <span class="user-avatar" aria-label="Administrator profile"><?php echo $avatar_letter; ?></span>
            </div>
        </header>

        <?php if (!empty($admin_flash_success)): ?>
            <div class="admin-flash-success"><?php echo htmlspecialchars($admin_flash_success); ?></div>
        <?php endif; ?>

        <?php if ($page === 'overview'): ?>
            <section class="stat-cards-grid">
                <div class="stat-card">
                    <p class="card-title">Registered Users</p>
                    <p class="card-value"><?php echo $user_count; ?></p>
                    <p class="card-change change-up">+ 1 this week</p>
                </div>

                <div class="stat-card">
                    <p class="card-title">Active Listings</p>
                    <p class="card-value"><?php echo $listing_count; ?></p>
                    <p class="card-change change-up">+ 5 yesterday</p>
                </div>

                <div class="stat-card">
                    <p class="card-title">Pending Requests</p>
                    <p class="card-value"><?php echo $pending_requests; ?></p>
                    <p class="card-change change-alert"><?php echo $pending_requests; ?> actions needed</p>
                </div>

                <div class="stat-card">
                    <p class="card-title">Approval Rate</p>
                    <p class="card-value"><?php echo $approval_rate; ?>%</p>
                    <div class="progress-bar"><div style="width: <?php echo $approval_rate; ?>%;"></div></div>
                    <p class="progress-text"><?php echo $approved_total; ?> of <?php echo $transaction_total; ?> approved</p>
                </div>
            </section>

            <section class="visuals-grid" style="margin-bottom: 40px;">
                <div class="visual-panel chart-panel">
                    <h4>Monthly Exchange Overview</h4>
                    <p class="chart-subtitle">Jan 2022 - Dec 2022 • Davao City</p>
                    <div class="admin-chart-wrap">
                        <div class="admin-chart-legend">
                            <span><i class="legend-dot legend-plastic"></i>Plastic</span>
                            <span><i class="legend-dot legend-metal"></i>Metal</span>
                            <span><i class="legend-dot legend-cardboard"></i>Cardboard</span>
                        </div>
                        <svg viewBox="0 0 820 320" role="img" aria-label="Monthly exchange overview chart">
                            <defs>
                                <linearGradient id="adminPlasticFill" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="rgba(52, 211, 153, 0.30)"></stop>
                                    <stop offset="100%" stop-color="rgba(52, 211, 153, 0.02)"></stop>
                                </linearGradient>
                                <linearGradient id="adminMetalFill" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="rgba(59, 130, 246, 0.24)"></stop>
                                    <stop offset="100%" stop-color="rgba(59, 130, 246, 0.02)"></stop>
                                </linearGradient>
                            </defs>

                            <g class="admin-chart-grid">
                                <line x1="40" y1="30" x2="790" y2="30"></line>
                                <line x1="40" y1="80" x2="790" y2="80"></line>
                                <line x1="40" y1="130" x2="790" y2="130"></line>
                                <line x1="40" y1="180" x2="790" y2="180"></line>
                                <line x1="40" y1="230" x2="790" y2="230"></line>
                                <line x1="40" y1="280" x2="790" y2="280"></line>
                            </g>

                            <path fill="url(#adminPlasticFill)" d="M40,245 L108,195 L176,208 L244,150 L312,138 L380,160 L448,120 L516,112 L584,116 L652,94 L720,101 L790,78 L790,290 L40,290 Z"></path>
                            <path fill="url(#adminMetalFill)" d="M40,262 L108,240 L176,218 L244,248 L312,195 L380,214 L448,182 L516,168 L584,180 L652,156 L720,176 L790,148 L790,290 L40,290 Z"></path>
                            <path class="admin-chart-line plastic-line" d="M40,245 L108,195 L176,208 L244,150 L312,138 L380,160 L448,120 L516,112 L584,116 L652,94 L720,101 L790,78"></path>
                            <path class="admin-chart-line metal-line" d="M40,262 L108,240 L176,218 L244,248 L312,195 L380,214 L448,182 L516,168 L584,180 L652,156 L720,176 L790,148"></path>
                            <path class="admin-chart-line cardboard-line" d="M40,280 L108,268 L176,274 L244,250 L312,258 L380,232 L448,240 L516,226 L584,236 L652,214 L720,228 L790,196"></path>
                        </svg>
                        <div class="admin-chart-months">
                            <span>Jan</span><span>Feb</span><span>Mar</span><span>Apr</span><span>May</span><span>Jun</span>
                            <span>Jul</span><span>Aug</span><span>Sep</span><span>Oct</span><span>Nov</span><span>Dec</span>
                        </div>
                    </div>
                </div>

                <div class="visual-panel pricing-panel">
                    <h4>Waste Updated Pricing</h4>
                    <div class="pie-chart-placeholder"><?php echo $underpriced_owner_count; ?><br><span style="font-size:12px;">Underpriced</span></div>

                    <table class="price-table">
                        <tbody>
                            <?php foreach ($owner_pricing_alerts as $item): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['shop_name'] . ' • ' . $item['item_name']); ?></td>
                                    <td class="price">₱<?php echo number_format($item['owner_price'], 2); ?>/kg</td>
                                    <td class="change <?php echo $item['is_underpriced'] ? 'change-alert' : 'change-up'; ?>">
                                        <?php echo $item['market_price'] === null ? 'No rate' : ($item['is_underpriced'] ? 'Below ₱' . number_format($item['market_price'], 2) : 'Within rate'); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <?php if (!empty($owner_pricing_alerts)): ?>
                        <div class="pricing-compliance-table">
                            <div class="pricing-compliance-head">
                                <strong>Owner pricing compliance</strong>
                                <span><?php echo count($owner_pricing_alerts); ?> owner listings checked</span>
                            </div>
                            <?php foreach ($owner_pricing_alerts as $pricing): ?>
                                <div class="pricing-compliance-row">
                                    <div>
                                        <strong><?php echo htmlspecialchars($pricing['shop_name']); ?></strong>
                                        <span><?php echo htmlspecialchars($pricing['owner_name'] . ' • ' . $pricing['item_name']); ?></span>
                                    </div>
                                    <div class="pricing-comparison">
                                        <span>Owner ₱<?php echo number_format($pricing['owner_price'], 2); ?></span>
                                        <span>Market <?php echo $pricing['market_price'] === null ? 'not set' : '₱' . number_format($pricing['market_price'], 2); ?></span>
                                    </div>
                                    <span class="pricing-compliance-status <?php echo $pricing['is_underpriced'] ? 'is-underpriced' : ($pricing['market_price'] === null ? 'is-unmatched' : 'is-compliant'); ?>">
                                        <?php echo $pricing['is_underpriced'] ? 'Review: under market' : ($pricing['market_price'] === null ? 'No market match' : 'Compliant'); ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <div class="visual-panel admin-section-panel">
                <div class="admin-section-head">
                    <div>
                        <p class="listing-kicker">Transactions</p>
                        <h4>Recent Waste Listing Transactions</h4>
                        <p class="chart-subtitle">User-created transactions from the geolocation junkshop flow.</p>
                    </div>
                    <div class="inventory-chip"><?php echo count($recent_transactions); ?> recent</div>
                </div>
                <?php if (!empty($recent_transactions)): ?>
                    <div class="inventory-table-wrap">
                        <table class="inventory-table">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Junk Shop</th>
                                    <th>Waste Listing</th>
                                    <th>Qty</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_transactions as $transaction): ?>
                                    <tr>
                                        <td class="inventory-name"><?php echo htmlspecialchars($transaction['user_name']); ?></td>
                                        <td class="inventory-category"><?php echo htmlspecialchars($transaction['junk_shop_name']); ?></td>
                                        <td><?php echo htmlspecialchars($transaction['item_name'] . ' - ' . $transaction['category']); ?></td>
                                        <td><?php echo htmlspecialchars(number_format((float) $transaction['quantity_kg'], 2)); ?> kg</td>
                                        <td class="inventory-price">₱<?php echo number_format((float) $transaction['total_amount'], 2); ?></td>
                                        <td><span class="table-pill <?php echo strtolower($transaction['status']) === 'accepted' ? 'table-pill-open' : 'table-pill-limited'; ?>"><?php echo htmlspecialchars($transaction['status']); ?></span></td>
                                        <td><?php echo htmlspecialchars(date('M d, Y h:i A', strtotime($transaction['created_at']))); ?></td>
                                        <td class="inventory-actions">
                                            <?php if (strtolower($transaction['status']) === 'pending'): ?>
                                                <a href="admin.php?page=overview&amp;approve_transaction=<?php echo (int) $transaction['id']; ?>" class="inventory-link redeploy-link" onclick="return confirm('Accept this transaction?')">Accept</a>
                                                <a href="admin.php?page=overview&amp;reject_transaction=<?php echo (int) $transaction['id']; ?>" class="inventory-link delete-link" onclick="return confirm('Reject this transaction?')">Reject</a>
                                            <?php else: ?>
                                                <span class="table-pill"><?php echo htmlspecialchars($transaction['status']); ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="archive-empty-state">
                        <strong>No transactions yet</strong>
                        <p>User junkshop selections and waste listing transactions will appear here once created.</p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($page === 'users' || $page === 'owner-users'): ?>
                <?php $registry_users = $page === 'owner-users' ? $owner_users : $regular_users; ?>
                <?php $pending_owner_count = 0; foreach ($registry_users as $user): if ($user['role'] === 'owner' && (strtolower((string) ($user['owner_approval_status'] ?? 'Pending')) === 'pending')) { $pending_owner_count++; } endforeach; ?>
                    <?php if ($pending_owner_count > 0): ?>
                        <div class="admin-flash-success" style="margin-bottom:16px; background:rgba(125,196,122,0.12); border:1px solid rgba(125,196,122,0.45); color:#e8f7ea;">
                            New owner registration(s) are waiting for approval. Review the pending accounts and approve or decline them from the user registry.
                        </div>
                    <?php endif; ?>
            <div class="visual-panel admin-section-panel" style="margin-bottom: 20px;">
                <div class="admin-section-head">
                    <div>
                        <p class="listing-kicker">User Registry</p>
                        <h4><?php echo $page === 'owner-users' ? 'Junkshop Owners' : 'Registered Users'; ?></h4>
                        <p class="chart-subtitle">Total <?php echo $page === 'owner-users' ? 'owners' : 'users'; ?>: <?php echo count($registry_users); ?></p>
                    </div>
                    <div class="inventory-chip"><?php echo count($registry_users); ?> <?php echo $page === 'owner-users' ? 'owners' : 'users'; ?></div>
                </div>
                <div class="inventory-table-wrap">
                <table class="inventory-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Owner Credentials</th>
                            <th>Approval</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($registry_users as $user): ?>
                            <tr>
                                <td><?php echo (int) $user['id']; ?></td>
                                <td class="inventory-name"><?php echo htmlspecialchars($user['fullname']); ?></td>
                                <td class="inventory-category"><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><span class="table-pill"><?php echo htmlspecialchars(ucfirst($user['role'])); ?></span></td>
                                <td>
                                    <?php if ($user['role'] === 'owner'): ?>
                                        <div class="credential-stack">
                                            <strong><?php echo htmlspecialchars($user['owner_shop_name'] ?: 'Junkshop profile'); ?></strong>
                                            <span>Email: <?php echo htmlspecialchars($user['email']); ?></span>
                                            <?php if (($user['owner_approval_status'] ?: 'Pending') === 'Pending'): ?>
                                                <span class="credential-password">Password: <?php echo htmlspecialchars(!empty($user['signup_password']) ? $user['signup_password'] : 'Not captured'); ?></span>
                                            <?php endif; ?>
                                            <span>Business Permit: <?php echo htmlspecialchars($user['business_permit_no'] ?: 'Not provided'); ?></span>
                                            <span>Valid ID: <?php echo htmlspecialchars(trim(($user['valid_id_type'] ?: 'Type not provided') . ' - ' . ($user['valid_id_no'] ?: 'No. not provided'))); ?></span>
                                            <span>DTI / SEC: <?php echo htmlspecialchars($user['registration_no'] ?: 'Not provided'); ?></span>
                                        </div>
                                    <?php else: ?>
                                        <span class="credential-empty">Not required</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($user['role'] === 'owner'): ?>
                                        <span class="table-pill <?php echo strtolower((string) $user['owner_approval_status']) === 'approved' ? 'table-pill-open' : 'table-pill-limited'; ?>">
                                            <?php echo htmlspecialchars($user['owner_approval_status'] ?: 'Pending'); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="table-pill">Active</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($user['role'] === 'owner' && (int) ($user['owner_account_id'] ?? 0) > 0 && ($user['owner_approval_status'] ?: 'Pending') === 'Pending'): ?>
                                        <a href="admin.php?page=owner-users&amp;approve_owner=<?php echo (int) $user['owner_account_id']; ?>" class="inventory-link approve-link" onclick="return confirm('Approve this owner account?')">Approve</a>
                                        <a href="admin.php?page=owner-users&amp;decline_owner=<?php echo (int) $user['owner_account_id']; ?>" class="inventory-link delete-link" onclick="return confirm('Decline this owner account?')">Decline</a>
                                    <?php else: ?>
                                        <span class="table-pill">No action</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($page === 'transactions'): ?>
            <div class="visual-panel admin-section-panel">
                <div class="admin-section-head">
                    <div>
                        <p class="listing-kicker">Approval Desk</p>
                        <h4>Waste Listing Transactions</h4>
                        <p class="chart-subtitle">Review, accept, or reject user-submitted junkshop transactions.</p>
                    </div>
                    <div class="inventory-chip"><?php echo count($recent_transactions); ?> recent</div>
                </div>
                <?php if (!empty($recent_transactions)): ?>
                    <div class="inventory-table-wrap">
                        <table class="inventory-table">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Junk Shop</th>
                                    <th>Waste Listing</th>
                                    <th>Qty</th>
                                    <th>Rate</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_transactions as $transaction): ?>
                                    <tr>
                                        <td class="inventory-name"><?php echo htmlspecialchars($transaction['user_name']); ?></td>
                                        <td class="inventory-category"><?php echo htmlspecialchars($transaction['junk_shop_name']); ?></td>
                                        <td><?php echo htmlspecialchars($transaction['item_name'] . ' - ' . $transaction['category']); ?></td>
                                        <td><?php echo htmlspecialchars(number_format((float) $transaction['quantity_kg'], 2)); ?> kg</td>
                                        <td class="inventory-price">₱<?php echo number_format((float) $transaction['price_per_kg'], 2); ?>/kg</td>
                                        <td class="inventory-price">₱<?php echo number_format((float) $transaction['total_amount'], 2); ?></td>
                                        <td><span class="table-pill <?php echo strtolower($transaction['status']) === 'accepted' ? 'table-pill-open' : 'table-pill-limited'; ?>"><?php echo htmlspecialchars($transaction['status']); ?></span></td>
                                        <td><?php echo htmlspecialchars(date('M d, Y h:i A', strtotime($transaction['created_at']))); ?></td>
                                        <td class="inventory-actions">
                                            <?php if (strtolower($transaction['status']) === 'pending'): ?>
                                                <a href="admin.php?page=transactions&amp;approve_transaction=<?php echo (int) $transaction['id']; ?>" class="inventory-link redeploy-link" onclick="return confirm('Accept this transaction?')">Accept</a>
                                                <a href="admin.php?page=transactions&amp;reject_transaction=<?php echo (int) $transaction['id']; ?>" class="inventory-link delete-link" onclick="return confirm('Reject this transaction?')">Reject</a>
                                            <?php else: ?>
                                                <span class="table-pill"><?php echo htmlspecialchars($transaction['status']); ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="archive-empty-state">
                        <strong>No transactions yet</strong>
                        <p>User junkshop selections and waste listing transactions will appear here once created.</p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($page === 'listing-exchange'): ?>
            <div class="visual-panel inventory-panel">
                <div class="inventory-head">
                    <div>
                        <h4>Current Market Rates</h4>
                        <p class="chart-subtitle">Full inventory snapshot for active tradable materials.</p>
                    </div>
                    <div class="inventory-chip"><?php echo count($admin_items); ?> items</div>
                </div>
                <div class="inventory-table-wrap">
                    <table class="inventory-table">
                    <thead>
                        <tr>
                            <th>Item Name</th>
                            <th>Category</th>
                            <th>Price/kg</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($admin_items as $row): ?>
                            <tr>
                                <td class="inventory-name"><?php echo htmlspecialchars($row['item_name']); ?></td>
                                <td class="inventory-category"><?php echo htmlspecialchars($row['category']); ?></td>
                                <td class="inventory-price">₱<?php echo number_format($row['price_per_kg'], 2); ?></td>
                                <td class="inventory-actions">
                                    <a href="admin.php?page=listing-exchange&amp;edit=<?php echo (int) $row['id']; ?>" class="inventory-link edit-link">Edit</a>
                                    <a href="admin.php?page=listing-exchange&amp;archive=<?php echo (int) $row['id']; ?>" class="inventory-link archive-link" onclick="return confirm('Archive this item and move it to the Archive page?')">Archive</a>
                                    <a href="admin.php?page=listing-exchange&amp;delete=<?php echo (int) $row['id']; ?>" class="inventory-link delete-link" onclick="return confirm('Are you sure you want to delete this item?')">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($page === 'reports'): ?>
            <div class="visual-panel admin-section-panel">
                <div class="admin-section-head">
                    <div>
                        <p class="listing-kicker">Support Center</p>
                        <h4>User Reports</h4>
                        <p class="chart-subtitle">Feedback and issues submitted by EcoTrade users.</p>
                    </div>
                    <div class="inventory-chip"><?php echo count($user_reports); ?> reports</div>
                </div>
                <?php if (empty($user_reports)): ?>
                    <div class="archive-empty-state">
                        <strong>No user reports yet</strong>
                        <p>Reports submitted from the user dashboard will appear here.</p>
                    </div>
                <?php else: ?>
                    <div class="inventory-table-wrap">
                        <table class="inventory-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>User</th>
                                    <th>Category</th>
                                    <th>Reported Junkshop</th>
                                    <th>Subject</th>
                                    <th>Message</th>
                                    <th>Status</th>
                                    <th>Owner Message</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($user_reports as $report): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars(date('M d, Y h:i A', strtotime($report['created_at']))); ?></td>
                                        <td class="inventory-name">
                                            <?php echo htmlspecialchars($report['user_name']); ?><br>
                                            <small><?php echo htmlspecialchars($report['user_email']); ?></small>
                                        </td>
                                        <td><span class="table-pill"><?php echo htmlspecialchars($report['category']); ?></span></td>
                                        <td class="inventory-name">
                                            <?php if (!empty($report['junk_shop_name'])): ?>
                                                <?php echo htmlspecialchars($report['junk_shop_name']); ?>
                                            <?php else: ?>
                                                <small>Not specified</small>
                                            <?php endif; ?>
                                        </td>
                                        <td class="inventory-category"><?php echo htmlspecialchars($report['subject']); ?></td>
                                        <td class="report-message-cell"><?php echo nl2br(htmlspecialchars($report['message'])); ?></td>
                                        <td><span class="table-pill table-pill-limited"><?php echo htmlspecialchars($report['status']); ?></span></td>
                                        <td>
                                            <?php if ((int) ($report['junk_shop_owner_id'] ?? 0) > 0): ?>
                                                <form method="POST" action="admin.php?page=reports" class="report-owner-notice-form">
                                                    <input type="hidden" name="report_id" value="<?php echo (int) $report['id']; ?>">
                                                    <input type="text" name="owner_notice" maxlength="1000" placeholder="Message the junkshop owner" required>
                                                    <button type="submit" name="send_owner_report_notice">Send</button>
                                                </form>
                                            <?php else: ?>
                                                <small>No linked owner</small>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($page === 'archive'): ?>
            <div class="visual-panel admin-section-panel">
                <div class="admin-section-head">
                    <div>
                        <p class="listing-kicker">Archive Center</p>
                        <h4>Archive</h4>
                        <p class="chart-subtitle">Retired listings from active trading appear here.</p>
                    </div>
                    <div class="inventory-chip"><?php echo $archive_count; ?> archived</div>
                </div>
                <?php if (!empty($admin_flash_success)): ?>
                    <div class="admin-flash-success"><?php echo htmlspecialchars($admin_flash_success); ?></div>
                <?php endif; ?>
                <?php if (!empty($archived_items)): ?>
                    <div class="inventory-table-wrap">
                        <table class="inventory-table">
                            <thead>
                                <tr>
                                    <th>Item Name</th>
                                    <th>Category</th>
                                    <th>Price/kg</th>
                                    <th>Archived On</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($archived_items as $item): ?>
                                    <tr>
                                        <td class="inventory-name"><?php echo htmlspecialchars($item['item_name']); ?></td>
                                        <td class="inventory-category"><?php echo htmlspecialchars($item['category']); ?></td>
                                        <td class="inventory-price">₱<?php echo number_format($item['price_per_kg'], 2); ?></td>
                                        <td><span class="table-pill"><?php echo htmlspecialchars(date('M d, Y h:i A', strtotime($item['archived_at']))); ?></span></td>
                                        <td class="inventory-actions">
                                            <a href="admin.php?page=archive&amp;redeploy=<?php echo (int) $item['id']; ?>" class="inventory-link redeploy-link" onclick="return confirm('Redeploy this product back to active listings?')">Redeploy</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="archive-empty-state">
                        <strong>Nothing archived yet</strong>
                        <p>Archived listings and requests will appear here once records are retired from active use.</p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($page === 'market-rates'): ?>
            <div class="visual-panel admin-section-panel" style="margin-bottom: 20px;">
                <div class="admin-section-head">
                    <div>
                        <p class="listing-kicker">Pricing Desk</p>
                        <h4>Market Rates &amp; Pricing</h4>
                        <p class="chart-subtitle">Live rates for all tradable waste items.</p>
                    </div>
                    <div class="inventory-chip"><?php echo count($items); ?> active rates</div>
                </div>
                <form method="POST" action="admin.php?page=market-rates" class="suggested-price-form">
                    <label><span>Item</span><input type="text" name="suggested_item_name" placeholder="Plastic" required></label>
                    <label><span>Category</span><input type="text" name="suggested_category" placeholder="Plastic" required></label>
                    <label><span>Suggested price per KG</span>
                        <div class="num-stepper-wrap">
                            <input type="number" id="admin-suggested-price" name="suggested_price_per_kg" min="0" step="0.01" placeholder="12.00" required>
                            <div class="num-stepper-buttons" data-stepper-for="admin-suggested-price">
                                <button type="button" class="num-stepper-up" aria-label="Increase price">+</button>
                                <button type="button" class="num-stepper-down" aria-label="Decrease price">−</button>
                            </div>
                        </div>
                    </label>
                    <button type="submit" name="post_suggested_price">Post Suggested Price</button>
                </form>
                <div class="inventory-table-wrap">
                <table class="inventory-table">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Category</th>
                            <th>Price / kg</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td class="inventory-name"><?php echo htmlspecialchars($item['item_name']); ?></td>
                                <td class="inventory-category"><?php echo htmlspecialchars($item['category']); ?></td>
                                <td class="inventory-price">₱<?php echo number_format($item['price_per_kg'], 2); ?>/kg</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($page === 'collection-centers'): ?>
            <div class="visual-panel admin-section-panel">
                <div class="admin-section-head">
                    <div>
                        <p class="listing-kicker">Geolocation Hub</p>
                        <h4>Collection Centers</h4>
                        <p class="chart-subtitle">Monitor collection center coverage, opening status, and added junk shop locations.</p>
                    </div>
                    <div class="inventory-chip"><?php echo count($collection_centers); ?> centers</div>
                </div>
                <div class="inventory-table-wrap">
                <table class="inventory-table">
                    <thead>
                        <tr>
                            <th>Junkshop</th>
                            <th>Owner</th>
                            <th>Contact</th>
                            <th>Address</th>
                            <th>Status</th>
                            <th>Hours</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($collection_centers as $center): ?>
                            <tr>
                                <td class="inventory-name"><?php echo htmlspecialchars($center['name']); ?></td>
                                <td class="inventory-name">
                                    <?php echo htmlspecialchars($center['owner_name']); ?><br>
                                    <small><?php echo htmlspecialchars($center['owner_email']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($center['phone']); ?></td>
                                <td class="inventory-category"><?php echo htmlspecialchars($center['address']); ?></td>
                                <td><span class="table-pill <?php echo strtolower($center['status']) === 'open' ? 'table-pill-open' : 'table-pill-limited'; ?>"><?php echo htmlspecialchars($center['status']); ?></span></td>
                                <td><?php echo htmlspecialchars($center['hours']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>

                <div class="admin-map-wrap">
                    <div id="admin-centers-map" class="admin-map-box" aria-label="Collection centers map"></div>
                </div>
            </div>
        <?php endif; ?>

    </main>
</div>

<?php if ($page === 'collection-centers'): ?>
<script
    src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
    crossorigin=""
></script>
<?php endif; ?>

<?php if ($page === 'collection-centers'): ?>
<script>
    (function () {
        const centers = <?php echo json_encode($collection_centers, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
        if (!Array.isArray(centers) || centers.length === 0) return;

        const first = centers[0];
        const map = L.map('admin-centers-map', {
            zoomControl: true,
            scrollWheelZoom: false
        }).setView([first.lat, first.lng], 13);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        const bounds = [];
        centers.forEach((center) => {
            const position = [center.lat, center.lng];
            bounds.push(position);
            const marker = L.marker(position).addTo(map);
            marker.bindPopup(
                `<strong>${center.name}</strong><br>Owner: ${center.owner_name}<br>${center.address}<br>${center.phone}<br>${center.status} • ${center.hours}`
            );
        });

        if (bounds.length > 1) {
            map.fitBounds(bounds, { padding: [30, 30] });
        }
    })();
</script>
<?php endif; ?>

<script>
    (function () {
        document.querySelectorAll('.num-stepper-buttons').forEach((controls) => {
            const targetId = controls.getAttribute('data-stepper-for');
            const input = targetId ? document.getElementById(targetId) : controls.parentElement.querySelector('input[type="number"]');
            const upBtn = controls.querySelector('.num-stepper-up');
            const downBtn = controls.querySelector('.num-stepper-down');
            if (!input || !upBtn || !downBtn) return;

            const step = Number.parseFloat(input.step) || 1;
            const min = input.min !== '' ? Number.parseFloat(input.min) : null;
            const decimals = (input.step.split('.')[1] || '').length;

            const applyStep = (direction) => {
                const current = Number.parseFloat(input.value) || 0;
                let next = current + (direction * step);
                if (min !== null && next < min) next = min;
                input.value = next.toFixed(decimals);
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.dispatchEvent(new Event('change', { bubbles: true }));
            };

            upBtn.addEventListener('click', () => applyStep(1));
            downBtn.addEventListener('click', () => applyStep(-1));
        });
    })();
</script>

</body>
</html>
