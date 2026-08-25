<?php
require_once __DIR__ . '/../includes/auth_session.php';
eco_start_session('user');
include __DIR__ . '/../config/db.php';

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

$user_notification_report_id_check = $conn->query("SHOW COLUMNS FROM notifications LIKE 'report_id'");
if ($user_notification_report_id_check && $user_notification_report_id_check->num_rows === 0) {
    $conn->query("ALTER TABLE notifications ADD report_id INT DEFAULT NULL AFTER link");
}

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

$conn->query("CREATE TABLE IF NOT EXISTS shop_products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    shop_id INT NOT NULL,
    owner_user_id INT NOT NULL,
    item_name VARCHAR(255) NOT NULL,
    category VARCHAR(255) NOT NULL,
    price_per_kg DECIMAL(10,2) NOT NULL,
    availability_status VARCHAR(40) NOT NULL DEFAULT 'Available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$conn->query("CREATE TABLE IF NOT EXISTS waste_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    user_name VARCHAR(255) NOT NULL,
    junk_shop_id INT DEFAULT NULL,
    junk_shop_name VARCHAR(255) NOT NULL,
    item_id INT NOT NULL,
    item_name VARCHAR(255) NOT NULL,
    category VARCHAR(255) NOT NULL,
    price_per_kg DECIMAL(10,2) NOT NULL,
    quantity_kg DECIMAL(10,2) NOT NULL DEFAULT 1.00,
    total_amount DECIMAL(10,2) NOT NULL,
    status VARCHAR(80) NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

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

if (empty($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header('Location: /eco/auth/user-login.php');
    exit();
}

$allowed_pages = ['dashboard', 'waste-pricing', 'geolocation', 'report'];
$page = isset($_GET['page']) && in_array($_GET['page'], $allowed_pages, true) ? $_GET['page'] : 'dashboard';
$page_title = $page === 'waste-pricing' ? 'Junkshops' : ($page === 'geolocation' ? 'Geolocation' : ($page === 'report' ? 'Report an Issue' : 'Dashboard'));
$page_subtitle = $page === 'dashboard' ? 'Track your recycling activity and find nearby junkshops.' : ($page === 'report' ? 'Send feedback or report a problem to the EcoTrade admin team.' : '');
$route_shop_id = isset($_GET['shop']) ? (int) $_GET['shop'] : 0;
$display_name = $_SESSION['fullname'] ?? 'EcoTrade User';
$shop_initials = strtoupper(substr($display_name, 0, 1));
$user_flash_success = $_SESSION['user_flash_success'] ?? '';
unset($_SESSION['user_flash_success']);
$user_notifications = $items = $nearby_shops = $pricing_cards = [];
$shop_products_by_shop = [];
$user_unread_notification_count = 0;
$selected_shop_id = null;
$selected_shop_name = $shop_status_label = '';
$junkshop_summary = [];

$user_id = (int) ($_SESSION['id'] ?? 0);

if (isset($_POST['mark_user_notifications_read'])) {
    $conn->query("UPDATE notifications SET is_read=1 WHERE recipient_role='user' AND (recipient_user_id IS NULL OR recipient_user_id=$user_id) AND is_read=0");
    exit();
}

if (isset($_POST['create_transaction'])) {
    $selected_shop_id = isset($_POST['shop_id']) ? (int) $_POST['shop_id'] : 0;

    $raw_names = $_POST['waste_name'] ?? '';
    $raw_quantities = $_POST['quantity_kg'] ?? '';
    $waste_names = is_array($raw_names) ? $raw_names : [$raw_names];
    $raw_quantities = is_array($raw_quantities) ? $raw_quantities : [$raw_quantities];

    $requested_items = [];
    foreach ($waste_names as $index => $waste_name) {
        $waste_name = trim((string) $waste_name);
        if ($waste_name === '') continue;
        $quantity_kg = isset($raw_quantities[$index]) ? (float) $raw_quantities[$index] : 1.00;
        $quantity_kg = $quantity_kg > 0 ? $quantity_kg : 1.00;
        $requested_items[] = ['name' => $waste_name, 'quantity_kg' => $quantity_kg];
    }

    $created_item_names = [];
    $owner_user_id = 0;
    $shop_name_for_notice = '';

    foreach ($requested_items as $requested_item) {
        $safe_waste_name = $conn->real_escape_string($requested_item['name']);
        $quantity_kg = $requested_item['quantity_kg'];

        $product_result = $conn->query("SELECT sp.id, sp.item_name, sp.category, sp.price_per_kg, js.id AS shop_id, js.name AS shop_name, COALESCE(NULLIF(js.owner_user_id, 0), oa.user_id) AS owner_user_id FROM shop_products sp INNER JOIN junk_shops js ON js.id=sp.shop_id LEFT JOIN owner_accounts oa ON oa.shop_id=js.id WHERE sp.shop_id=$selected_shop_id AND LOWER(TRIM(sp.item_name))=LOWER(TRIM('$safe_waste_name')) AND js.approval_status='Approved' LIMIT 1");
        $product = $product_result && $product_result->num_rows > 0 ? $product_result->fetch_assoc() : null;

        if ($product && $user_id > 0) {
            $user_name = $conn->real_escape_string((string) ($_SESSION['fullname'] ?? 'EcoTrade User'));
            $shop_name = $conn->real_escape_string($product['shop_name']);
            $item_name = $conn->real_escape_string($product['item_name']);
            $category = $conn->real_escape_string($product['category']);
            $price_per_kg = (float) $product['price_per_kg'];
            $total_amount = $price_per_kg * $quantity_kg;

            $transaction_saved = $conn->query("INSERT INTO waste_transactions (user_id, user_name, junk_shop_id, junk_shop_name, item_id, item_name, category, price_per_kg, quantity_kg, total_amount, status) VALUES ($user_id, '$user_name', " . (int) $product['shop_id'] . ", '$shop_name', " . (int) $product['id'] . ", '$item_name', '$category', $price_per_kg, $quantity_kg, $total_amount, 'Pending')");

            if ($transaction_saved) {
                $created_item_names[] = $product['item_name'];
                $shop_name_for_notice = $product['shop_name'];

                if ($owner_user_id <= 0) {
                    $owner_user_id = (int) ($product['owner_user_id'] ?? 0);
                    if ($owner_user_id <= 0) {
                        $owner_lookup = $conn->query("SELECT user_id FROM owner_accounts WHERE shop_id=" . (int) $product['shop_id'] . " LIMIT 1");
                        if ($owner_lookup && $owner_lookup->num_rows > 0) {
                            $owner_user_id = (int) $owner_lookup->fetch_assoc()['user_id'];
                        }
                    }
                }
            }
        }
    }

    if (!empty($created_item_names)) {
        $items_label = implode(', ', $created_item_names);
        $notification_title = $conn->real_escape_string('New waste transaction');
        $notification_message = $conn->real_escape_string(($_SESSION['fullname'] ?? 'A user') . ' submitted a request for ' . $items_label . ' to ' . $shop_name_for_notice . ' for review.');
        $notification_link = $conn->real_escape_string('owner.php?page=transactions');
        $notification_saved = $owner_user_id > 0 && $conn->query("INSERT INTO notifications (recipient_role, recipient_user_id, title, message, link) VALUES ('owner', $owner_user_id, '$notification_title', '$notification_message', '$notification_link')");

        $item_count = count($created_item_names);
        $_SESSION['user_flash_success'] = $notification_saved
            ? ($item_count > 1 ? "Transaction submitted for $item_count items. The junkshop owner will review your request." : 'Transaction submitted. The junkshop owner will review your request.')
            : 'Transaction submitted, but the owner notification could not be delivered.';
    } else {
        $_SESSION['user_flash_success'] = 'Please select at least one product listed by this approved junkshop.';
    }

    header('Location: user.php?page=geolocation&shop=' . $selected_shop_id . '&route_after_transaction=1');
    exit();
}

if (isset($_POST['submit_report'])) {
    $report_category = trim((string) ($_POST['report_category'] ?? ''));
    $report_subject = trim((string) ($_POST['report_subject'] ?? ''));
    $report_message = trim((string) ($_POST['report_message'] ?? ''));
    $reported_shop_id = isset($_POST['reported_shop_id']) ? (int) $_POST['reported_shop_id'] : 0;
    $allowed_report_categories = ['Bug', 'Transaction', 'Junkshop', 'Account', 'Other'];

    if (!in_array($report_category, $allowed_report_categories, true)) {
        $report_category = 'Other';
    }

    $reported_shop = null;
    if ($reported_shop_id > 0) {
        $reported_shop_result = $conn->query("SELECT js.id, js.name, COALESCE(NULLIF(js.owner_user_id, 0), oa.user_id) AS owner_user_id FROM junk_shops js LEFT JOIN owner_accounts oa ON oa.shop_id=js.id WHERE js.id=$reported_shop_id AND js.approval_status='Approved' LIMIT 1");
        $reported_shop = $reported_shop_result && $reported_shop_result->num_rows > 0 ? $reported_shop_result->fetch_assoc() : null;
    }

    if ($report_category === 'Junkshop' && !$reported_shop) {
        $_SESSION['user_flash_success'] = 'Please select the junkshop you are reporting.';
    } elseif ($report_subject !== '' && $report_message !== '' && $user_id > 0) {
        $safe_report_name = $conn->real_escape_string((string) ($_SESSION['fullname'] ?? 'EcoTrade User'));
        $user_email_result = $conn->query("SELECT email FROM users WHERE id=$user_id LIMIT 1");
        $user_email_row = $user_email_result && $user_email_result->num_rows > 0 ? $user_email_result->fetch_assoc() : ['email' => ''];
        $safe_report_email = $conn->real_escape_string((string) ($user_email_row['email'] ?? ''));
        $safe_report_category = $conn->real_escape_string($report_category);
        $safe_report_subject = $conn->real_escape_string($report_subject);
        $safe_report_message = $conn->real_escape_string($report_message);
        $report_shop_id_sql = $reported_shop ? (int) $reported_shop['id'] : 'NULL';
        $safe_report_shop_name = $conn->real_escape_string($reported_shop['name'] ?? '');
        $report_shop_owner_id_sql = $reported_shop && (int) $reported_shop['owner_user_id'] > 0 ? (int) $reported_shop['owner_user_id'] : 'NULL';

        $report_saved = $conn->query("INSERT INTO user_reports (user_id, user_name, user_email, category, subject, message, junk_shop_id, junk_shop_name, junk_shop_owner_id) VALUES ($user_id, '$safe_report_name', '$safe_report_email', '$safe_report_category', '$safe_report_subject', '$safe_report_message', $report_shop_id_sql, '$safe_report_shop_name', $report_shop_owner_id_sql)");
        if ($report_saved) {
            $reported_shop_text = $reported_shop ? ' about ' . $reported_shop['name'] : '';
            $admin_message = $conn->real_escape_string($safe_report_name . ' submitted a ' . $report_category . ' report' . $reported_shop_text . ': ' . $report_subject);
            $conn->query("INSERT INTO notifications (recipient_role, recipient_user_id, title, message, link) VALUES ('admin', NULL, 'New user report', '$admin_message', 'admin.php?page=reports')");
            $_SESSION['user_flash_success'] = 'Your report was sent to the admin team.';
        }
    } else {
        $_SESSION['user_flash_success'] = 'Please complete the report subject and message.';
    }

    header('Location: user.php?page=report');
    exit();
}

$nearby_shops_result = $conn->query("SELECT * FROM junk_shops WHERE approval_status='Approved' ORDER BY name ASC");
if ($nearby_shops_result && $nearby_shops_result->num_rows > 0) {
    while ($shop = $nearby_shops_result->fetch_assoc()) {
        $shop['status'] = $shop['status'] ?? 'Open';
        $shop['status_class'] = strtolower((string) $shop['status']) === 'open' ? 'open' : 'limited';
        $shop['distance'] = 'Davao City';
        $shop['distance_label'] = 'Davao City';
        $nearby_shops[] = $shop;
    }
}

$shop_products_result = $conn->query("SELECT * FROM shop_products ORDER BY id DESC");
if ($shop_products_result) {
    while ($row = $shop_products_result->fetch_assoc()) {
        $shop_products_by_shop[(string) $row['shop_id']][] = $row;
    }
}

$open_shops = 0;
$limited_shops = 0;
foreach ($nearby_shops as $shop) {
    $status = strtolower((string) ($shop['status'] ?? 'Open'));
    if ($status === 'open') {
        $open_shops++;
    } else {
        $limited_shops++;
    }
}

$junkshop_summary = [
    'total' => count($nearby_shops),
    'open' => $open_shops,
    'limited' => $limited_shops,
    'updated_label' => date('M d, Y')
];

$user_notification_count_result = $conn->query("SELECT COUNT(*) AS total FROM notifications WHERE recipient_role='user' AND (recipient_user_id IS NULL OR recipient_user_id=$user_id) AND is_read=0");
if ($user_notification_count_result && $user_notification_count_result->num_rows > 0) {
    $user_unread_notification_count = (int) $user_notification_count_result->fetch_assoc()['total'];
}

$user_notification_result = $conn->query("SELECT title, message, link, created_at FROM notifications WHERE recipient_role='user' AND (recipient_user_id IS NULL OR recipient_user_id=$user_id) ORDER BY created_at DESC, id DESC LIMIT 10");
if ($user_notification_result) {
    while ($row = $user_notification_result->fetch_assoc()) {
        $user_notifications[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EcoTrade - <?php echo htmlspecialchars($page_title); ?></title>
    <link rel="stylesheet" href="../assets/css/user-style.css">
    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
        crossorigin=""
    >
    <?php if ($page === 'geolocation'): ?>
    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.css"
    >
    <?php endif; ?>

    <!-- ── Inline styles for the new transaction form inside products modal ── -->
    <style>
        /* ── Create-Transaction strip inside the products modal ── */
        .products-modal-transaction-strip {
            margin-top: 22px;
            border-top: 1px solid rgba(105, 180, 139, 0.18);
            padding-top: 18px;
        }

        .products-modal-transaction-toggle {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .products-modal-transaction-toggle p {
            margin: 0;
            font-size: 13px;
            color: #a9c4b4;
        }

        .btn-create-txn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 20px;
            border-radius: 12px;
            border: none;
            background: linear-gradient(135deg, #55e89a, #32b876);
            color: #052417;
            font-weight: 800;
            font-size: 14px;
            cursor: pointer;
            white-space: nowrap;
            transition: opacity 0.18s, transform 0.18s;
        }

        .btn-create-txn:hover {
            opacity: 0.88;
            transform: translateY(-1px);
        }

        .btn-create-txn svg {
            flex-shrink: 0;
        }

        /* ── Inline transaction form ── */
        .products-inline-txn-form {
            margin-top: 18px;
            padding: 18px;
            border: 1px solid rgba(78, 225, 143, 0.26);
            border-radius: 16px;
            background: rgba(10, 38, 25, 0.70);
            animation: slideDown 0.22s ease;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-8px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .products-inline-txn-form h4 {
            margin: 0 0 14px;
            font-size: 15px;
            color: #edf8f1;
        }

        .products-inline-txn-form .txn-field {
            display: grid;
            gap: 7px;
            margin-bottom: 14px;
        }

        .products-inline-txn-form .txn-field label {
            font-size: 13px;
            font-weight: 600;
            color: #e9d6b4;
        }

        .products-inline-txn-form .txn-field input {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid rgba(105, 180, 139, 0.28);
            border-radius: 12px;
            background: rgba(18, 196, 83, 0.06);
            color: #edf8f1;
            font: inherit;
            font-size: 14px;
        }

        .products-inline-txn-form .txn-field input:focus {
            outline: none;
            border-color: rgba(78, 225, 143, 0.6);
            box-shadow: 0 0 0 3px rgba(78, 225, 143, 0.10);
        }

        .products-inline-txn-form .txn-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .products-inline-txn-form .btn-txn-submit {
            flex: 1;
            padding: 12px 18px;
            border-radius: 12px;
            border: none;
            background: linear-gradient(135deg, #55e89a, #32b876);
            color: #052417;
            font-weight: 800;
            font-size: 14px;
            cursor: pointer;
            transition: opacity 0.18s;
        }

        .products-inline-txn-form .btn-txn-submit:hover {
            opacity: 0.88;
        }

        .products-inline-txn-form .btn-txn-submit:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }

        .products-inline-txn-form .btn-txn-cancel {
            padding: 12px 16px;
            border-radius: 12px;
            border: 1px solid rgba(248, 113, 113, 0.32);
            background: rgba(248, 113, 113, 0.10);
            color: #ffe4e4;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            transition: opacity 0.18s;
        }

        .products-inline-txn-form .btn-txn-cancel:hover {
            opacity: 0.80;
        }

        .txn-hint {
            margin: 10px 0 0;
            font-size: 12px;
            color: #7ee6aa;
            opacity: 0.80;
        }
    </style>
</head>
<body>

<div class="user-dashboard">
    <input type="checkbox" id="menu-toggle" class="menu-toggle">
    <label for="menu-toggle" class="menu-overlay" aria-hidden="true"></label>
    <aside class="side-drawer">
        <div class="drawer-head">
            <div class="drawer-brand">
                <span class="drawer-brand-icon">
                    <span></span>
                    <span></span>
                    <span></span>
                </span>
                <span>EcoTrade</span>
            </div>
            <label for="menu-toggle" class="drawer-close" aria-label="Close menu">×</label>
        </div>
        <nav class="drawer-links">
            <a href="user.php?page=dashboard" class="<?php echo $page === 'dashboard' ? 'active' : ''; ?>">Dashboard</a>
            <a href="user.php?page=waste-pricing" class="<?php echo $page === 'waste-pricing' ? 'active' : ''; ?>">Junkshops</a>
            <a href="user.php?page=geolocation" class="<?php echo $page === 'geolocation' ? 'active' : ''; ?>">Geolocation</a>
            <a href="user.php?page=report" class="<?php echo $page === 'report' ? 'active' : ''; ?>">Report an Issue</a>
        </nav>
        <div class="drawer-footer">
            <div class="drawer-user">
                <div class="drawer-avatar">
                    <?php echo strtoupper(substr($display_name, 0, 1)); ?>
                </div>
                <div>
                    <p class="drawer-user-name"><?php echo htmlspecialchars($display_name); ?></p>
                    <p class="drawer-user-role">Pro Member</p>
                </div>
            </div>
            <a href="../auth/logout.php?portal=user" class="drawer-settings">Log Out</a>
        </div>
    </aside>

    <header class="dashboard-topbar" id="dashboard-top">
        <div class="left-header">
            <div class="menu-wrapper">
                <label for="menu-toggle" class="menu-button" aria-label="Open menu">
                    <span></span>
                    <span></span>
                    <span></span>
                </label>
            </div>
            <h1>EcoTrade</h1>
        </div>
        <label class="user-search-bar" for="user-dashboard-search">
            <span aria-hidden="true"></span>
            <input type="search" id="user-dashboard-search" placeholder="Search junkshops..." autocomplete="off">
        </label>
        <details class="notification-menu">
            <summary>
                Notifications
                <?php if ($user_unread_notification_count > 0): ?>
                    <span><?php echo $user_unread_notification_count; ?></span>
                <?php endif; ?>
            </summary>
            <div class="notification-list">
                <?php if (empty($user_notifications)): ?>
                    <p>No notifications yet.</p>
                <?php else: ?>
                    <?php foreach ($user_notifications as $notification): ?>
                        <a href="<?php echo htmlspecialchars(!empty($notification['link']) ? $notification['link'] : 'user.php?page=dashboard'); ?>">
                            <strong><?php echo htmlspecialchars($notification['title']); ?></strong>
                            <small><?php echo htmlspecialchars($notification['message']); ?></small>
                            <em><?php echo htmlspecialchars(date('M d, h:i A', strtotime($notification['created_at']))); ?></em>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </details>
    </header>

    <script>
        (function () {
            const notificationMenu = document.querySelector('.notification-menu');
            if (!notificationMenu) return;
            notificationMenu.addEventListener('toggle', () => {
                if (!notificationMenu.open) return;
                const badge = notificationMenu.querySelector('summary span');
                if (badge) badge.remove();
                fetch('user.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'mark_user_notifications_read=1'
                });
            });
        })();
    </script>

    <?php if (!empty($user_flash_success)): ?>
        <div class="user-flash-success"><?php echo htmlspecialchars($user_flash_success); ?></div>
    <?php endif; ?>

    <?php if ($page === 'dashboard'): ?>
        <main class="dashboard-grid">
            <section class="main-column">
                <article class="glass-panel dashboard-intro-panel">
                    <div class="panel-header-row dashboard-section-head">
                        <div>
                            <h2>Track your recycling activity and find nearby junkshops.</h2>
                        </div>
                    </div>
                </article>

                <article class="glass-panel dashboard-nearest-panel">
                    <div class="panel-header-row dashboard-section-head">
                        <div>
                            <p class="eyebrow">Available nearby</p>
                            <h2>Nearest Junkshops</h2>
                            <p class="shops-count">Approved locations ready for your next drop-off.</p>
                        </div>
                        <a class="panel-link" href="user.php?page=geolocation">Open map</a>
                    </div>
                    <div class="dashboard-nearest-list">
                        <?php if (empty($nearby_shops)): ?>
                            <p class="small-note">No approved junkshops are available yet.</p>
                        <?php else: ?>
                            <?php foreach ($nearby_shops as $shop): ?>
                                <article class="dashboard-nearest-row">
                                    <div class="dashboard-nearest-actions">
                                        <a class="dashboard-nearest-action route" href="user.php?page=geolocation&amp;shop=<?php echo (int) ($shop['id'] ?? 0); ?>">Route</a>
                                        <button type="button" class="dashboard-nearest-action transact dashboard-transaction-trigger" data-shop-id="<?php echo (int) ($shop['id'] ?? 0); ?>" data-shop-name="<?php echo htmlspecialchars($shop['name']); ?>">Create Transaction</button>
                                    </div>
                                    <div class="dashboard-mini-map" data-mini-map data-lat="<?php echo htmlspecialchars((string) ($shop['lat'] ?? 0)); ?>" data-lng="<?php echo htmlspecialchars((string) ($shop['lng'] ?? 0)); ?>" aria-label="Map preview for <?php echo htmlspecialchars($shop['name']); ?>"></div>
                                    <span class="dashboard-nearest-dot <?php echo htmlspecialchars($shop['status_class']); ?>"></span>
                                    <span class="dashboard-nearest-info">
                                        <strong><?php echo htmlspecialchars($shop['name']); ?></strong>
                                        <small><?php echo htmlspecialchars($shop['address']); ?></small>
                                    </span>
                                    <span class="shop-status <?php echo htmlspecialchars($shop['status_class']); ?>"><?php echo htmlspecialchars($shop['status']); ?></span>
                                    <div class="dashboard-nearest-details">
                                        <div><span>Contact</span><strong><?php echo htmlspecialchars($shop['phone']); ?></strong></div>
                                        <div><span>Hours</span><strong><?php echo htmlspecialchars($shop['hours']); ?></strong></div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </article>
            </section>
        </main>

        <div class="products-modal" id="dashboard-transaction-modal" hidden>
            <div class="products-modal-backdrop" data-dashboard-modal-close></div>
            <div class="products-modal-dialog dashboard-transaction-dialog" role="dialog" aria-modal="true" aria-labelledby="dashboard-transaction-title">
                <button type="button" class="products-modal-close" data-dashboard-modal-close aria-label="Close transaction modal">×</button>
                <p class="eyebrow">Waste Transaction</p>
                <h3 id="dashboard-transaction-title">Create Transaction</h3>
                <p class="welcome" id="dashboard-transaction-shop">Selected junkshop</p>
                <form action="user.php?page=dashboard" method="POST" class="dashboard-transaction-form">
                    <input type="hidden" name="create_transaction" value="1">
                    <input type="hidden" name="shop_id" id="dashboard-transaction-shop-id" value="0">
                    <div class="transaction-field">
                        <span>Waste Listing <em class="transaction-field-hint">(select as many as you're transacting)</em></span>
                        <div class="dashboard-transaction-products" id="dashboard-transaction-products"></div>
                    </div>
                    <p class="dashboard-transaction-message" id="dashboard-transaction-message" hidden></p>
                    <button type="submit" class="transaction-submit" id="dashboard-transaction-submit">Submit Transaction</button>
                </form>
            </div>
        </div>

    <?php elseif ($page === 'waste-pricing'): ?>
        <main class="pricing-page-layout">
            <section class="pricing-page-main">
                <article class="pricing-board" id="market-rates-pricing">
                    <div class="pricing-hero">
                        <h2>Junkshops</h2>
                        <p>Approved junkshops available for recyclable drop-off in Davao City</p>
                    </div>

                    <div class="pricing-stats">
                        <div class="pricing-stat-card">
                            <div class="stat-icon">JS</div>
                            <div>
                                <p>Junkshops</p>
                                <strong><?php echo (int) $junkshop_summary['total']; ?></strong>
                            </div>
                        </div>
                        <div class="pricing-stat-card">
                            <div class="stat-icon">OP</div>
                            <div>
                                <p>Open Shops</p>
                                <strong><?php echo (int) $junkshop_summary['open']; ?></strong>
                            </div>
                        </div>
                        <div class="pricing-stat-card">
                            <div class="stat-icon">LM</div>
                            <div>
                                <p>Limited Status</p>
                                <strong><?php echo (int) $junkshop_summary['limited']; ?></strong>
                            </div>
                        </div>
                        <div class="pricing-stat-card">
                            <div class="stat-icon">UP</div>
                            <div>
                                <p>Last Updated</p>
                                <strong><?php echo htmlspecialchars($junkshop_summary['updated_label']); ?></strong>
                            </div>
                        </div>
                    </div>

                    <div class="pricing-toolbar">
                        <label class="pricing-search">
                            <span>SR</span>
                            <input type="text" value="" placeholder="Search junkshop..." aria-label="Search junkshop" id="pricing-search-input">
                        </label>
                        <button type="button" class="pricing-filter" id="pricing-filter-button">All Status</button>
                        <button type="button" class="pricing-clear" id="pricing-clear-button">Clear</button>
                    </div>

                    <div class="pricing-grid" id="pricing-grid">
                        <?php foreach ($nearby_shops as $index => $shop): ?>
                            <?php
                                $shop_initials = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', (string) $shop['name']), 0, 2));
                                if ($shop_initials === '') {
                                    $shop_initials = 'JS';
                                }
                                $shop_status_label = stripos((string) $shop['status'], 'open') !== false ? 'Open' : $shop['status'];
                            ?>
                            <article
                                class="pricing-item junkshop-pricing-item <?php echo htmlspecialchars($shop['status_class']); ?>"
                                data-shop-id="<?php echo (int) $shop['id']; ?>"
                                data-shop-display-name="<?php echo htmlspecialchars($shop['name']); ?>"
                                data-shop-name="<?php echo htmlspecialchars(strtolower($shop['name'])); ?>"
                                data-shop-address="<?php echo htmlspecialchars(strtolower($shop['address'])); ?>"
                                data-shop-status="<?php echo htmlspecialchars($shop['status_class']); ?>"
                            >
                                <div class="pricing-item-top">
                                    <div class="pricing-item-title">
                                        <div class="pricing-item-icon"><?php echo htmlspecialchars($shop_initials); ?></div>
                                        <div>
                                            <h3><?php echo htmlspecialchars($shop['name']); ?></h3>
                                            <p><?php echo htmlspecialchars($shop['address']); ?></p>
                                        </div>
                                    </div>
                                    <span class="trend-badge <?php echo htmlspecialchars($shop['status_class']); ?>">
                                        <?php echo htmlspecialchars($shop_status_label); ?>
                                    </span>
                                </div>

                                <div class="junkshop-card-details">
                                    <div>
                                        <span>Contact</span>
                                        <strong><?php echo htmlspecialchars($shop['phone']); ?></strong>
                                    </div>
                                    <div>
                                        <span>Hours</span>
                                        <strong><?php echo htmlspecialchars($shop['hours']); ?></strong>
                                    </div>
                                </div>

                                <div class="junkshop-card-actions">
                                    <button type="button" class="junkshop-products-button">View Products</button>
                                    <a href="user.php?page=geolocation">View on Map</a>
                                    <span><?php echo htmlspecialchars(!empty($shop['distance']) ? $shop['distance'] : 'Davao City'); ?></span>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <p class="pricing-empty-state" id="pricing-empty-state" hidden>No junkshops matched your search.</p>
                </article>
            </section>
        </main>

        <!-- ══════════════════════════════════════════════════════════════════
             Products modal — now includes an inline Create Transaction form
             ══════════════════════════════════════════════════════════════════ -->
        <div class="products-modal" id="products-modal" hidden>
            <div class="products-modal-backdrop" data-products-modal-close></div>
            <div class="products-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="products-modal-title">
                <button type="button" class="products-modal-close" aria-label="Close products" data-products-modal-close>×</button>
                <p class="eyebrow">We Buy These Products</p>
                <h3 id="products-modal-title">Junkshop Products</h3>
                <p class="welcome" id="products-modal-shop-name">Selected junkshop</p>

                <!-- Product list -->
                <div class="available-products-list" id="available-products-list"></div>
                <p class="pricing-empty-state" id="available-products-empty" hidden>No products listed by this junkshop yet.</p>

                <!-- ── Create Transaction strip ── -->
                <div class="products-modal-transaction-strip">
                    <div class="products-modal-transaction-toggle">
                        <p>Ready to drop off? Start a waste transaction with this junkshop.</p>
                        <button
                            type="button"
                            class="btn-create-txn"
                            id="products-modal-txn-toggle"
                            aria-expanded="false"
                            aria-controls="products-inline-txn-form"
                        >
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                            </svg>
                            Create Transaction
                        </button>
                    </div>

                    <!-- Inline transaction form (hidden until toggle) -->
                    <div class="products-inline-txn-form" id="products-inline-txn-form" hidden>
                        <h4>New Waste Transaction</h4>
                        <form action="user.php?page=geolocation" method="POST" id="products-inline-txn-form-el">
                            <input type="hidden" name="create_transaction" value="1">
                            <input type="hidden" name="shop_id" id="products-modal-shop-id" value="0">

                            <div class="txn-field">
                                <label for="products-modal-waste-input">Waste Item</label>
                                <input
                                    type="text"
                                    id="products-modal-waste-input"
                                    name="waste_name"
                                    list="products-modal-waste-datalist"
                                    placeholder="Type or pick a product from the list above…"
                                    autocomplete="off"
                                    required
                                >
                                <datalist id="products-modal-waste-datalist"></datalist>
                            </div>

                            <div class="txn-actions">
                                <button type="submit" class="btn-txn-submit" id="products-modal-txn-submit">
                                    Submit Transaction
                                </button>
                                <button type="button" class="btn-txn-cancel" id="products-modal-txn-cancel">
                                    Cancel
                                </button>
                            </div>
                            <p class="txn-hint" id="products-modal-txn-hint"></p>
                        </form>
                    </div>
                </div>
                <!-- ── /Create Transaction strip ── -->

            </div>
        </div>

    <?php elseif ($page === 'report'): ?>
        <main class="report-page-layout">
            <section class="glass-panel report-hero">
                <p class="eyebrow">Support Center</p>
                <h2>Report feedback or a problem</h2>
                <p class="hero-copy">Tell the EcoTrade admin team what happened so they can review and improve your experience.</p>
            </section>

            <section class="glass-panel report-form-panel">
                <form method="POST" action="user.php?page=report" class="report-form">
                    <label>
                        <span>Report category</span>
                        <select name="report_category" required>
                            <option value="Bug">Bug or technical problem</option>
                            <option value="Transaction">Transaction issue</option>
                            <option value="Junkshop">Junkshop information</option>
                            <option value="Account">Account or login</option>
                            <option value="Other">Other feedback</option>
                        </select>
                    </label>
                    <label>
                        <span>Junkshop involved <small>(required for junkshop reports)</small></span>
                        <select name="reported_shop_id" id="reported-shop-id">
                            <option value="">Select a junkshop</option>
                            <?php foreach ($nearby_shops as $shop): ?>
                                <option value="<?php echo (int) $shop['id']; ?>"><?php echo htmlspecialchars($shop['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>
                        <span>Subject</span>
                        <input type="text" name="report_subject" maxlength="255" placeholder="What do you need help with?" required>
                    </label>
                    <label class="report-field-wide">
                        <span>Message</span>
                        <textarea name="report_message" rows="7" maxlength="4000" placeholder="Describe the issue or feedback in detail..." required></textarea>
                    </label>
                    <button type="submit" name="submit_report">Send Report</button>
                </form>
                <script>
                    (function () {
                        const category = document.querySelector('.report-form select[name="report_category"]');
                        const shop = document.getElementById('reported-shop-id');
                        if (!category || !shop) return;
                        const updateRequirement = () => { shop.required = category.value === 'Junkshop'; };
                        category.addEventListener('change', updateRequirement);
                        updateRequirement();
                    })();
                </script>
            </section>
        </main>
    <?php else: ?>
        <main class="geo-layout">
            <section class="main-column">
                <article class="glass-panel page-hero">
                    <p class="eyebrow">Geolocation</p>
                    <h2>Find the nearest junkshop</h2>
                    <p class="hero-copy">Compare distance, open status, and nearby locations so you can choose the best drop-off point around Davao City.</p>
                </article>

                <article class="glass-panel geo-feature-panel">
                    <div class="panel-header-row shops-head">
                        <div>
                            <h2>Nearby Junkshops Map</h2>
                            <p>Live location preview for your closest partner shops</p>
                        </div>
                        <button type="button" class="panel-link geo-map-expand-toggle" id="geo-map-expand-toggle" aria-expanded="false">View Map</button>
                    </div>

                    <div class="geo-map-expanded-layout">
                        <div class="geo-map-main">
                            <div class="geo-map-tools" aria-label="Position controls">
                                <button type="button" class="geo-map-control" id="use-current-position">Use Current Location</button>
                                <button type="button" class="geo-map-control secondary" id="change-map-position">Change Position</button>
                                <button type="button" class="geo-map-control route" id="route-selected-shop">Route to Selected Shop</button>
                                <button type="button" class="geo-map-control secondary" id="clear-shop-route" hidden>Clear Route</button>
                            </div>
                            <div class="geo-map-tools geo-transport-tools" aria-label="Transport mode" id="geo-transport-tools">
                                <span class="geo-transport-label">Mode:</span>
                                <button type="button" class="geo-map-control transport-mode" id="mode-walk" data-transport-mode="walk">&#128694; Walk</button>
                                <button type="button" class="geo-map-control transport-mode" id="mode-motorcycle" data-transport-mode="motorcycle">&#127949; Motorcycle</button>
                                <button type="button" class="geo-map-control transport-mode active" id="mode-car" data-transport-mode="car">&#128663; Car</button>
                            </div>
                            <p class="geo-map-status" id="geo-position-status">Use your current location, or change your position by clicking the map.</p>
                            <div class="geo-map-box" id="geo-map" aria-label="Geolocation map"></div>
                        </div>

                        <aside class="geo-map-shop-panel">
                            <div class="panel-header-row shops-head">
                                <div>
                                    <h2>Shop List</h2>
                                    <p class="shops-count"><?php echo count($nearby_shops); ?> locations nearby</p>
                                </div>
                                <span class="city-chip">Davao City</span>
                            </div>
                            <div class="shop-list" data-dynamic-shops></div>
                        </aside>
                    </div>
                </article>
            </section>

            <aside class="side-column">
                <article class="glass-panel nearby-panel">
                    <div class="panel-header-row shops-head">
                        <div>
                            <h2>Shop List</h2>
                            <p class="shops-count"><?php echo count($nearby_shops); ?> locations nearby</p>
                        </div>
                        <span class="city-chip">Davao City</span>
                    </div>

                    <div class="shop-list" data-dynamic-shops>
                        <?php foreach ($nearby_shops as $shop): ?>
                            <button type="button" class="shop-row" data-shop-id="<?php echo (int) ($shop['id'] ?? 0); ?>" data-shop-name="<?php echo htmlspecialchars($shop['name']); ?>">
                                <div class="shop-meta">
                                    <span class="bullet <?php echo htmlspecialchars($shop['status_class']); ?>"></span>
                                    <div>
                                        <p class="shop-name"><?php echo htmlspecialchars($shop['name']); ?></p>
                                        <p class="shop-distance"><?php echo htmlspecialchars(!empty($shop['distance']) ? $shop['distance'] : $shop['address']); ?></p>
                                    </div>
                                </div>
                                <span class="shop-status <?php echo htmlspecialchars($shop['status_class']); ?>"><?php echo htmlspecialchars($shop['status']); ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </article>

                <article class="glass-panel compact">
                    <h3>Route Tip</h3>
                    <p class="welcome" id="route-tip-title">Start with the nearest</p>
                    <p class="small-note" id="route-tip-copy">Allow location access so EcoTrade can calculate the closest junkshop from your current position.</p>
                </article>
            </aside>
        </main>
    <?php endif; ?>
</div>

<?php if ($page === 'geolocation'): ?>
    <div class="transaction-modal" id="transaction-modal" hidden>
        <div class="transaction-modal-backdrop" id="transaction-modal-backdrop" data-modal-close></div>
        <div class="transaction-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="transaction-modal-title">
            <button type="button" class="transaction-modal-close" id="transaction-modal-close" aria-label="Close transaction modal" data-modal-close>×</button>
            <p class="eyebrow">Waste Transaction</p>
            <h3 id="transaction-modal-title">Create Transaction</h3>
            <p class="welcome" id="selected-shop-name"><?php echo htmlspecialchars($selected_shop_name); ?></p>
            <p class="small-note">You selected this junkshop. Enter the waste you want to list to create the transaction.</p>

            <form action="user.php?page=geolocation" method="POST" class="transaction-form">
                <input type="hidden" name="create_transaction" value="1">
                <input type="hidden" name="shop_id" id="selected-shop-id" value="<?php echo (int) $selected_shop_id; ?>">

                <label class="transaction-field">
                    <span>Waste Listing</span>
                    <input type="text" name="waste_name" list="waste-list-options" placeholder="Enter waste item" required>
                </label>

                <datalist id="waste-list-options">
                    <?php foreach ($items as $item): ?>
                        <option value="<?php echo htmlspecialchars($item['item_name']); ?>">
                    <?php endforeach; ?>
                </datalist>

                <button type="submit" class="transaction-submit" <?php echo $selected_shop_id === 0 ? 'disabled' : ''; ?>>Create Transaction</button>
            </form>
        </div>
    </div>
<?php endif; ?>

<script
    src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
    crossorigin=""
></script>
<?php if ($page === 'geolocation'): ?>
<script src="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.js"></script>
<?php endif; ?>
<script>
    /* ──────────────────────────────────────────────────────────────────────
       MAP + GEOLOCATION BLOCK (dashboard & geolocation pages)
       ────────────────────────────────────────────────────────────────────── */
    (function () {
        const mapElement = document.getElementById('nearby-map') || document.getElementById('geo-map');
        if (!mapElement) return;

        const shops = <?php echo json_encode($nearby_shops, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
        const shopProductsByShop = <?php echo json_encode($shop_products_by_shop, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
        const autoRouteShopId = <?php echo (int) ($route_shop_id ?? 0); ?>;
        const openRouteAfterTransaction = <?php echo isset($_GET['route_after_transaction']) && $_GET['route_after_transaction'] === '1' ? 'true' : 'false'; ?>;
        if (!Array.isArray(shops) || shops.length === 0) return;

        const shopLists = Array.from(document.querySelectorAll('[data-dynamic-shops]'));
        const shopCountLabels = Array.from(document.querySelectorAll('.shops-count'));
        const routeTipTitle = document.getElementById('route-tip-title');
        const routeTipCopy = document.getElementById('route-tip-copy');
        const selectedShopIdInput = document.getElementById('selected-shop-id');
        const selectedShopName = document.getElementById('selected-shop-name');
        const transactionModal = document.getElementById('transaction-modal');
        const transactionModalClose = document.getElementById('transaction-modal-close');
        const transactionModalBackdrop = document.getElementById('transaction-modal-backdrop');
        const transactionForm = document.querySelector('.transaction-form');
        const transactionSubmit = document.querySelector('.transaction-submit');
        const wasteOptionsList = document.getElementById('waste-list-options');
        const useCurrentPositionButton = document.getElementById('use-current-position');
        const changePositionButton = document.getElementById('change-map-position');
        const routeSelectedShopButton = document.getElementById('route-selected-shop');
        const clearShopRouteButton = document.getElementById('clear-shop-route');
        const transportModeButtons = Array.from(document.querySelectorAll('[data-transport-mode]'));
        const positionStatus = document.getElementById('geo-position-status');
        const routingEnabled = mapElement.id === 'geo-map';
        let manualPositionMode = false;
        let latestUserPosition = null;
        let lastSortedShops = shops;
        let selectedShopId = String(autoRouteShopId || shops[0].id || 0);
        let hasUserSelectedShop = autoRouteShopId > 0;
        let pendingAutoRouteShopId = autoRouteShopId > 0 ? String(autoRouteShopId) : '';
        let activeRouteControl = null;
        let shopMarkersById = {};
        let selectedRouteMode = 'car';
        const routeModes = {
            walk: { label: 'Walking', icon: '&#128694;', emoji: '\u{1F6B6}', speedKph: 5 },
            motorcycle: { label: 'Motorcycle', icon: '&#127949;', emoji: '\u{1F3CD}\u{FE0F}', speedKph: 30 },
            car: { label: 'Car', icon: '&#128663;', emoji: '\u{1F697}', speedKph: 40 }
        };

        function haversineMeters(from, to) {
            const toRadians = (value) => value * (Math.PI / 180);
            const earthRadius = 6371000;
            const dLat = toRadians(to.lat - from.lat);
            const dLng = toRadians(to.lng - from.lng);
            const lat1 = toRadians(from.lat);
            const lat2 = toRadians(to.lat);
            const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                Math.cos(lat1) * Math.cos(lat2) *
                Math.sin(dLng / 2) * Math.sin(dLng / 2);
            return 2 * earthRadius * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        }

        function formatDistance(distanceMeters) {
            if (distanceMeters < 1000) return `${Math.round(distanceMeters)} m away`;
            return `${(distanceMeters / 1000).toFixed(1)} km away`;
        }

        function formatRouteDistance(distanceMeters) {
            if (distanceMeters < 1000) return `${Math.round(distanceMeters)} m`;
            return `${(distanceMeters / 1000).toFixed(1)} km`;
        }

        function formatRouteTime(seconds) {
            const minutes = Math.max(1, Math.round(seconds / 60));
            if (minutes < 60) return `${minutes} min`;
            const hours = Math.floor(minutes / 60);
            const remainingMinutes = minutes % 60;
            return remainingMinutes > 0 ? `${hours} hr ${remainingMinutes} min` : `${hours} hr`;
        }

        function estimateRouteSeconds(distanceMeters, mode) {
            const speed = routeModes[mode] ? routeModes[mode].speedKph : routeModes.car.speedKph;
            return (distanceMeters / 1000 / speed) * 3600;
        }

        function renderShopLists(shopData) {
            const markup = shopData.map((shop) => `
                <button type="button" class="shop-row" data-shop-id="${shop.id || 0}" data-shop-name="${shop.name}">
                    <div class="shop-meta">
                        <span class="bullet ${shop.status_class}"></span>
                        <div>
                            <p class="shop-name">${shop.name}</p>
                            <p class="shop-distance">${shop.distance_label || shop.address || shop.distance}</p>
                        </div>
                    </div>
                    <span class="shop-status ${shop.status_class}">${shop.status}</span>
                </button>
            `).join('');
            shopLists.forEach((list) => { list.innerHTML = markup; });
            bindShopSelection();
        }

        function updateRouteTip(shopData) {
            if (!routeTipTitle || !routeTipCopy || !shopData.length) return;
            const nearest = shopData[0];
            routeTipTitle.textContent = nearest.name;
            if (nearest.distance_label) {
                routeTipCopy.textContent = `${nearest.name} is currently the closest junkshop at ${nearest.distance_label} and is ${nearest.status.toLowerCase()}.`;
                return;
            }
            routeTipCopy.textContent = `${nearest.name} is available at ${nearest.address} and is currently ${nearest.status.toLowerCase()}.`;
        }

        function updateShopCounts(shopData) {
            shopCountLabels.forEach((label) => {
                if (label.textContent.toLowerCase().includes('locations')) {
                    label.textContent = `${shopData.length} locations sorted by distance`;
                } else {
                    label.textContent = `${shopData.length} shops found near you`;
                }
            });
        }

        function setPositionStatus(message, state) {
            if (!positionStatus) return;
            positionStatus.textContent = message;
            if (state) positionStatus.dataset.state = state;
            else delete positionStatus.dataset.state;
        }

        function sortShopsByPosition(userPosition) {
            return shops
                .map((shop) => {
                    const distanceMeters = haversineMeters(userPosition, shop);
                    return { ...shop, distance_meters: distanceMeters, distance_label: formatDistance(distanceMeters) };
                })
                .sort((left, right) => left.distance_meters - right.distance_meters);
        }

        function getSelectedShop() {
            return shops.find((shop) => String(shop.id || 0) === String(selectedShopId)) || lastSortedShops[0] || shops[0];
        }

        function drawFallbackStraightRoute(shop, mode) {
            clearActiveRoute();
            const from = [latestUserPosition.lat, latestUserPosition.lng];
            const to = [shop.lat, shop.lng];
            const line = L.polyline([from, to], {
                color: '#22c55e', weight: 4, opacity: 0.9, dashArray: '8 8'
            }).addTo(map);
            activeRouteControl = { remove: () => map.removeLayer(line) };
            const distanceMeters = haversineMeters(latestUserPosition, shop);
            const distance = formatRouteDistance(distanceMeters);
            const time = formatRouteTime(estimateRouteSeconds(distanceMeters, mode.key));
            setPositionStatus(`${mode.emoji} ${mode.label} straight-line estimate: ${distance}, about ${time}. (Live road routing is unavailable right now.)`, 'success');
            map.fitBounds([from, to], { padding: [50, 50] });
            if (clearShopRouteButton) clearShopRouteButton.hidden = false;
        }

        function clearActiveRoute() {
            if (activeRouteControl) {
                if (typeof activeRouteControl.remove === 'function') activeRouteControl.remove();
                else map.removeControl(activeRouteControl);
                activeRouteControl = null;
            }
            if (clearShopRouteButton) clearShopRouteButton.hidden = true;
        }

        function syncOpenPopupRouteModeButtons() {
            document.querySelectorAll('.leaflet-popup [data-route-mode]').forEach((button) => {
                button.classList.toggle('active', button.dataset.routeMode === selectedRouteMode);
            });
        }

        function setSelectedRouteMode(mode, options) {
            const opts = options || {};
            selectedRouteMode = routeModes[mode] ? mode : 'car';
            transportModeButtons.forEach((button) => {
                button.classList.toggle('active', button.dataset.transportMode === selectedRouteMode);
            });
            syncOpenPopupRouteModeButtons();
            if (opts.reroute && (activeRouteControl || hasUserSelectedShop)) {
                drawRouteToShop(getSelectedShop());
            }
        }

        function drawRouteToShop(shop) {
            if (!routingEnabled) return;
            if (!shop || !latestUserPosition) {
                setPositionStatus('Set your current location first, then choose a junkshop to route to.', 'error');
                return;
            }
            clearActiveRoute();
            const modeKey = selectedRouteMode;
            const mode = Object.assign({ key: modeKey }, routeModes[modeKey] || routeModes.car);
            setPositionStatus(`${mode.label} route to ${shop.name} is being calculated...`, 'active');

            if (!L.Routing || !L.Routing.control) {
                drawFallbackStraightRoute(shop, mode);
                return;
            }

            const profileByMode = { walk: 'foot', motorcycle: 'driving', car: 'driving' };
            const router = L.Routing.osrmv1 ? L.Routing.osrmv1({
                serviceUrl: 'https://router.project-osrm.org/route/v1',
                profile: profileByMode[modeKey] || 'driving'
            }) : undefined;

            let settled = false;
            const fallbackTimer = window.setTimeout(() => {
                if (settled) return;
                settled = true;
                drawFallbackStraightRoute(shop, mode);
            }, 7000);

            const control = L.Routing.control(Object.assign({
                waypoints: [ L.latLng(latestUserPosition.lat, latestUserPosition.lng), L.latLng(shop.lat, shop.lng) ],
                addWaypoints: false, draggableWaypoints: false, fitSelectedRoutes: true,
                routeWhileDragging: false, show: false, createMarker: () => null,
                lineOptions: { styles: [ { color: '#0f172a', opacity: 0.28, weight: 8 }, { color: '#22c55e', opacity: 0.95, weight: 5 } ] }
            }, router ? { router } : {})).addTo(map);
            activeRouteControl = control;

            control.on('routesfound', (event) => {
                if (settled) return;
                settled = true;
                window.clearTimeout(fallbackTimer);
                const route = event.routes && event.routes[0];
                if (!route) { drawFallbackStraightRoute(shop, mode); return; }
                const distance = formatRouteDistance(route.summary.totalDistance);
                const time = formatRouteTime(estimateRouteSeconds(route.summary.totalDistance, modeKey));
                setPositionStatus(`${mode.emoji} ${mode.label} route ready: ${distance}, about ${time}.`, 'success');
                if (clearShopRouteButton) clearShopRouteButton.hidden = false;
            });
            control.on('routingerror', () => {
                if (settled) return;
                settled = true;
                window.clearTimeout(fallbackTimer);
                drawFallbackStraightRoute(shop, mode);
            });
        }

        function applyUserPosition(userPosition, shouldCenter) {
            latestUserPosition = userPosition;
            const sortedShops = sortShopsByPosition(userPosition);
            lastSortedShops = sortedShops;
            renderShopLists(sortedShops);
            renderMarkers(sortedShops, userPosition);
            updateRouteTip(sortedShops);
            updateShopCounts(sortedShops);
            if (shouldCenter) map.setView([userPosition.lat, userPosition.lng], 15);
            if (sortedShops.length && !hasUserSelectedShop) selectShop(sortedShops[0].id || 0, sortedShops[0].name);
            if (pendingAutoRouteShopId) {
                const routeShop = shops.find((shop) => String(shop.id || 0) === pendingAutoRouteShopId);
                if (routeShop) {
                    pendingAutoRouteShopId = '';
                    hasUserSelectedShop = true;
                    selectShop(routeShop.id || 0, routeShop.name);
                    drawRouteToShop(routeShop);
                    return;
                }
            }
            if (activeRouteControl) drawRouteToShop(getSelectedShop());
        }

        function renderMarkers(shopData, userPosition) {
            map.eachLayer((layer) => {
                if (layer instanceof L.Marker || layer instanceof L.CircleMarker || layer instanceof L.Circle) {
                    map.removeLayer(layer);
                }
            });
            shopMarkersById = {};
            const bounds = [];
            if (userPosition) {
                const userIcon = L.divIcon({
                    className: 'user-location-marker',
                    html: '<span class="user-location-pulse"></span><span class="user-location-dot">You</span>',
                    iconSize: [54, 54], iconAnchor: [27, 27]
                });
                const marker = L.marker([userPosition.lat, userPosition.lng], { draggable: true, icon: userIcon, title: 'Your location' }).addTo(map);
                const label = userPosition.source === 'manual' ? 'Selected location' : 'Your current location';
                marker.bindTooltip(label, { permanent: true, direction: 'top', offset: [0, -24], className: 'user-location-tooltip' })
                      .bindPopup(`<strong>${label}</strong><br>Drag this marker or click the map to change it.`)
                      .openPopup();
                marker.on('dragend', () => {
                    const dragged = marker.getLatLng();
                    manualPositionMode = true;
                    if (changePositionButton) { changePositionButton.classList.add('active'); changePositionButton.textContent = 'Changing Position'; }
                    applyUserPosition({ lat: dragged.lat, lng: dragged.lng, accuracy: 60, source: 'manual' }, false);
                    setPositionStatus('Position updated. Nearby junkshops are sorted from this selected point.', 'success');
                });
                L.circle([userPosition.lat, userPosition.lng], { radius: userPosition.accuracy || 60, color: '#60a5fa', weight: 1, fillColor: '#60a5fa', fillOpacity: 0.12 }).addTo(map);
                bounds.push([userPosition.lat, userPosition.lng]);
            }
            shopData.forEach((shop, index) => {
                const position = [shop.lat, shop.lng];
                bounds.push(position);
                const marker = L.marker(position).addTo(map);
                const label = shop.distance_label || shop.address || shop.distance;
                const nearestBadge = index === 0 && userPosition ? '<br><em>Nearest junkshop</em>' : '';
                const routeOptions = routingEnabled ? `<div class="map-popup-route-options" data-route-shop-id="${shop.id || 0}"><button type="button" class="map-popup-action map-popup-route-trigger" data-route-trigger>Route here</button><div><strong>Choose transport</strong><div class="map-popup-route-buttons"><button type="button" class="map-popup-action" data-route-mode="walk" data-route-shop-id="${shop.id || 0}">&#128694; Walk</button><button type="button" class="map-popup-action" data-route-mode="motorcycle" data-route-shop-id="${shop.id || 0}">&#127949; Motorcycle</button><button type="button" class="map-popup-action" data-route-mode="car" data-route-shop-id="${shop.id || 0}">&#128663; Car</button></div></div></div>` : '';
                marker.bindPopup(`<strong>${shop.name}</strong><br>${label}<br>${shop.status}${nearestBadge}${routeOptions}`);
                marker.bindTooltip(shop.name, { permanent: true, direction: 'top', offset: [0, -10], className: 'shop-name-label' });
                shopMarkersById[String(shop.id || 0)] = marker;
                if (openRouteAfterTransaction && String(shop.id || 0) === String(autoRouteShopId)) {
                    window.setTimeout(() => marker.openPopup(), 250);
                }
            });
            if (bounds.length > 1) map.fitBounds(bounds, { padding: [36, 36] });
            else if (bounds.length === 1) map.setView(bounds[0], 15);
        }

        function selectShop(shopId, shopName) {
            selectedShopId = String(shopId || 0);
            const selectedShopProducts = Array.isArray(shopProductsByShop[String(shopId)]) ? shopProductsByShop[String(shopId)] : [];
            if (selectedShopIdInput) selectedShopIdInput.value = shopId;
            if (selectedShopName) selectedShopName.textContent = shopName;
            if (transactionSubmit) transactionSubmit.disabled = String(shopId) === '0' || selectedShopProducts.length === 0;
            if (wasteOptionsList) {
                wasteOptionsList.innerHTML = selectedShopProducts.map((product) =>
                    `<option value="${String(product.item_name).replace(/"/g, '&quot;')}">`
                ).join('');
            }
            document.querySelectorAll('.shop-row').forEach((row) => {
                row.classList.toggle('selected', String(row.dataset.shopId) === String(shopId));
            });
        }

        function openTransactionModal() {
            if (!transactionModal) return;
            transactionModal.hidden = false;
            document.body.classList.add('modal-open');
        }

        function closeTransactionModal(event) {
            if (event) { event.preventDefault(); event.stopPropagation(); }
            if (!transactionModal) return;
            transactionModal.hidden = true;
            document.body.classList.remove('modal-open');
        }

        function bindShopSelection() {
            document.querySelectorAll('.shop-row').forEach((row) => {
                row.addEventListener('click', () => {
                    hasUserSelectedShop = true;
                    const shopId = row.dataset.shopId || '0';
                    selectShop(shopId, row.dataset.shopName || 'Choose a junkshop');
                    const shop = getSelectedShop();
                    if (shop) {
                        const marker = shopMarkersById[String(shopId)];
                        const openMarkerPopup = () => { if (marker) marker.openPopup(); };
                        map.once('moveend', openMarkerPopup);
                        map.setView([shop.lat, shop.lng], 16, { animate: true });
                        // Fallback in case the map is already at that view and no
                        // "moveend" event fires (e.g. re-clicking the same shop).
                        window.setTimeout(() => {
                            map.off('moveend', openMarkerPopup);
                            openMarkerPopup();
                        }, 400);
                    }
                });
            });
        }

        const first = shops[0];
        const map = L.map(mapElement, { zoomControl: true, scrollWheelZoom: false }).setView([first.lat, first.lng], 14);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }).addTo(map);

        window.addEventListener('geo-map-expanded', () => {
            window.setTimeout(() => {
                map.invalidateSize();
                if (latestUserPosition) {
                    map.setView([latestUserPosition.lat, latestUserPosition.lng], 16, { animate: true });
                }
            }, 180);
        });

        renderShopLists(shops);
        renderMarkers(shops, null);
        updateRouteTip(shops);
        updateShopCounts(shops);
        const initialSelectedShop = shops.find((shop) => String(shop.id || 0) === String(selectedShopId)) || shops[0];
        selectShop(initialSelectedShop.id || 0, initialSelectedShop.name);

        // ── Dashboard map: pin the user's current location ──────────────────
        if (mapElement.id === 'nearby-map' && navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    const userPos = { lat: position.coords.latitude, lng: position.coords.longitude, accuracy: position.coords.accuracy, source: 'gps' };
                    const userIcon = L.divIcon({
                        className: 'user-location-marker',
                        html: '<span class="user-location-pulse"></span><span class="user-location-dot">You</span>',
                        iconSize: [54, 54], iconAnchor: [27, 27]
                    });
                    L.marker([userPos.lat, userPos.lng], { icon: userIcon, title: 'Your location' })
                        .addTo(map)
                        .bindTooltip('Your current location', { permanent: true, direction: 'top', offset: [0, -24], className: 'user-location-tooltip' })
                        .bindPopup('<strong>Your current location</strong>');
                    L.circle([userPos.lat, userPos.lng], { radius: userPos.accuracy || 60, color: '#60a5fa', weight: 1, fillColor: '#60a5fa', fillOpacity: 0.12 }).addTo(map);
                    const bounds = [ [userPos.lat, userPos.lng], ...shops.map((s) => [s.lat, s.lng]) ];
                    map.fitBounds(bounds, { padding: [36, 36] });
                    const sorted = sortShopsByPosition(userPos);
                    lastSortedShops = sorted;
                    renderShopLists(sorted);
                    updateShopCounts(sorted);
                    updateRouteTip(sorted);
                },
                () => {},
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
            );
        }

        map.on('click', (event) => {
            if (!manualPositionMode) return;
            applyUserPosition({ lat: event.latlng.lat, lng: event.latlng.lng, accuracy: 60, source: 'manual' }, false);
            setPositionStatus('Position updated. Click another spot or drag the marker anytime.', 'success');
        });

        if (changePositionButton) {
            changePositionButton.addEventListener('click', () => {
                manualPositionMode = true;
                changePositionButton.classList.add('active');
                changePositionButton.textContent = 'Changing Position';
                setPositionStatus('Click anywhere on the map, or drag the position marker, to update your location.', 'active');
                if (latestUserPosition) map.setView([latestUserPosition.lat, latestUserPosition.lng], 15);
            });
        }

        function requestCurrentPosition() {
            if (!navigator.geolocation) {
                setPositionStatus('Your browser does not support location access. Use Change Position and click the map instead.', 'error');
                return;
            }
            setPositionStatus('Getting your current location...', 'active');
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    manualPositionMode = false;
                    if (changePositionButton) { changePositionButton.classList.remove('active'); changePositionButton.textContent = 'Change Position'; }
                    applyUserPosition({ lat: position.coords.latitude, lng: position.coords.longitude, accuracy: position.coords.accuracy, source: 'gps' }, true);
                    setPositionStatus('Current location applied. You can change it again anytime.', 'success');
                },
                () => { setPositionStatus('Location access was denied. Use Change Position and click the map instead.', 'error'); },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
            );
        }

        if (useCurrentPositionButton) useCurrentPositionButton.addEventListener('click', requestCurrentPosition);
        if (routeSelectedShopButton) routeSelectedShopButton.addEventListener('click', () => { hasUserSelectedShop = true; drawRouteToShop(getSelectedShop()); });
        if (clearShopRouteButton) clearShopRouteButton.addEventListener('click', () => { clearActiveRoute(); setPositionStatus('Route cleared. Choose another junkshop when you are ready.', 'success'); });

        transportModeButtons.forEach((button) => {
            button.addEventListener('click', () => {
                setSelectedRouteMode(button.dataset.transportMode, { reroute: true });
            });
        });
        setSelectedRouteMode(selectedRouteMode);

        map.on('popupopen', (event) => {
            const routeOptionsBox = event.popup.getElement().querySelector('.map-popup-route-options');
            const routeTrigger = event.popup.getElement().querySelector('[data-route-trigger]');

            if (routeTrigger && routeOptionsBox) {
                routeTrigger.addEventListener('click', () => {
                    const shop = shops.find((item) => String(item.id || 0) === String(routeOptionsBox.dataset.routeShopId));
                    if (shop) {
                        selectShop(shop.id || 0, shop.name);
                        hasUserSelectedShop = true;
                        drawRouteToShop(shop);
                    }
                });
            }

            event.popup.getElement().querySelectorAll('[data-route-mode]').forEach((routeButton) => {
                routeButton.classList.toggle('active', routeButton.dataset.routeMode === selectedRouteMode);
                routeButton.addEventListener('click', () => {
                    const shop = shops.find((item) => String(item.id || 0) === String(routeButton.dataset.routeShopId));
                    if (!shop) return;
                    setSelectedRouteMode(routeButton.dataset.routeMode || 'car');
                    selectShop(shop.id || 0, shop.name);
                    hasUserSelectedShop = true;
                    drawRouteToShop(shop);
                });
            });

        });

        if (transactionModalClose) transactionModalClose.addEventListener('click', closeTransactionModal);
        if (transactionModalBackdrop) transactionModalBackdrop.addEventListener('click', closeTransactionModal);
        if (transactionModal) {
            transactionModal.addEventListener('click', (event) => {
                if (event.target === transactionModal) closeTransactionModal(event);
            });
        }
        if (transactionForm) {
            transactionForm.addEventListener('submit', () => {
                hasUserSelectedShop = true;
                if (latestUserPosition) drawRouteToShop(getSelectedShop());
                else if (routingEnabled) { pendingAutoRouteShopId = selectedShopId; setPositionStatus('Transaction is being created. Route will appear as soon as your location is available.', 'active'); }
                closeTransactionModal();
                if (transactionSubmit) { transactionSubmit.disabled = true; transactionSubmit.textContent = 'Creating...'; }
            });
        }
        document.addEventListener('keydown', (event) => { if (event.key === 'Escape') closeTransactionModal(); });

        if (!navigator.geolocation) {
            if (pendingAutoRouteShopId) setPositionStatus('Transaction created. Use Change Position to set your location before EcoTrade can draw the route.', 'error');
            return;
        }

        navigator.geolocation.watchPosition(
            (position) => {
                if (manualPositionMode) return;
                const userPosition = { lat: position.coords.latitude, lng: position.coords.longitude, accuracy: position.coords.accuracy, source: 'gps' };
                applyUserPosition(userPosition, true);
                setPositionStatus('Current location detected. You can change it anytime.', 'success');
            },
            () => { setPositionStatus('Location access was denied. Use Change Position and click the map instead.', 'error'); updateRouteTip(lastSortedShops); },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 30000 }
        );
    })();

    /* ──────────────────────────────────────────────────────────────────────
       PRICING PAGE — search / filter
       ────────────────────────────────────────────────────────────────────── */
    (function () {
        const searchInput = document.getElementById('pricing-search-input');
        const clearButton = document.getElementById('pricing-clear-button');
        const filterButton = document.getElementById('pricing-filter-button');
        const pricingGrid = document.getElementById('pricing-grid');
        const emptyState = document.getElementById('pricing-empty-state');
        if (!searchInput || !clearButton || !filterButton || !pricingGrid || !emptyState) return;

        const pricingItems = Array.from(pricingGrid.querySelectorAll('.pricing-item'));

        function applyPricingFilters() {
            const searchTerm = searchInput.value.trim().toLowerCase();
            const activeStatus = filterButton.getAttribute('data-active-status') || 'all';
            let visibleCount = 0;
            pricingItems.forEach((item) => {
                const name = item.getAttribute('data-shop-name') || '';
                const address = item.getAttribute('data-shop-address') || '';
                const status = item.getAttribute('data-shop-status') || '';
                const matchesSearch = !searchTerm || name.includes(searchTerm) || address.includes(searchTerm);
                const matchesStatus = activeStatus === 'all' || status === activeStatus;
                const shouldShow = matchesSearch && matchesStatus;
                item.hidden = !shouldShow;
                if (shouldShow) visibleCount += 1;
            });
            emptyState.hidden = visibleCount !== 0;
        }

        filterButton.addEventListener('click', () => {
            const currentStatus = filterButton.getAttribute('data-active-status') || 'all';
            const nextStatus = currentStatus === 'all' ? 'open' : currentStatus === 'open' ? 'closing' : 'all';
            filterButton.setAttribute('data-active-status', nextStatus);
            filterButton.textContent = nextStatus === 'all' ? 'All Status' : nextStatus === 'open' ? 'Open Only' : 'Limited Only';
            applyPricingFilters();
        });
        searchInput.addEventListener('input', applyPricingFilters);
        clearButton.addEventListener('click', () => {
            searchInput.value = '';
            filterButton.setAttribute('data-active-status', 'all');
            filterButton.textContent = 'All Status';
            applyPricingFilters();
            searchInput.focus();
        });
        applyPricingFilters();
    })();

    /* ──────────────────────────────────────────────────────────────────────
       PRODUCTS MODAL — view products + inline Create Transaction form
       ────────────────────────────────────────────────────────────────────── */
    (function () {
        const productsModal        = document.getElementById('products-modal');
        const productsModalShopName = document.getElementById('products-modal-shop-name');
        const productsModalTitle   = document.getElementById('products-modal-title');
        const productsList         = document.getElementById('available-products-list');
        const productsEmpty        = document.getElementById('available-products-empty');
        const productCards         = Array.from(document.querySelectorAll('.junkshop-pricing-item'));
        const shopProducts         = <?php echo json_encode($shop_products_by_shop, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

        // Transaction elements inside the modal
        const txnToggleBtn  = document.getElementById('products-modal-txn-toggle');
        const txnFormWrap   = document.getElementById('products-inline-txn-form');
        const txnShopIdInput = document.getElementById('products-modal-shop-id');
        const txnWasteInput  = document.getElementById('products-modal-waste-input');
        const txnDatalist    = document.getElementById('products-modal-waste-datalist');
        const txnSubmitBtn   = document.getElementById('products-modal-txn-submit');
        const txnCancelBtn   = document.getElementById('products-modal-txn-cancel');
        const txnHint        = document.getElementById('products-modal-txn-hint');
        const txnFormEl      = document.getElementById('products-inline-txn-form-el');

        if (!productsModal || !productsModalShopName || !productsList || productCards.length === 0) return;

        let activeShopId   = '0';
        let activeShopName = '';

        // ── Helpers ──────────────────────────────────────────────────────────
        function formatPeso(value) {
            const amount = Number.parseFloat(value);
            return Number.isFinite(amount) ? amount.toFixed(2) : '0.00';
        }

        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c]));
        }

        // ── Populate product list ─────────────────────────────────────────────
        function renderProducts(shopId) {
            const products = Array.isArray(shopProducts[String(shopId)]) ? shopProducts[String(shopId)] : [];
            productsList.innerHTML = products.map((product) => `
                <div class="available-product-row">
                    <div>
                        <strong>${escapeHtml(product.item_name)}</strong>
                        <span>${escapeHtml(product.category)} · ${escapeHtml(product.availability_status)}</span>
                    </div>
                    <b>₱${formatPeso(product.price_per_kg)}/kg</b>
                </div>
            `).join('');
            if (productsEmpty) productsEmpty.hidden = products.length !== 0;

            // Populate datalist for the inline transaction form
            if (txnDatalist) {
                txnDatalist.innerHTML = products.map((product) =>
                    `<option value="${escapeHtml(product.item_name)}">`
                ).join('');
            }

            // If the shop has no products, disable the Create Transaction button and explain why
            if (txnToggleBtn) {
                txnToggleBtn.disabled = products.length === 0;
                txnToggleBtn.title = products.length === 0 ? 'This junkshop has no listed products yet.' : '';
            }
        }

        // ── Show / hide the inline transaction form ───────────────────────────
        function showTxnForm() {
            if (!txnFormWrap) return;
            txnFormWrap.hidden = false;
            if (txnToggleBtn) { txnToggleBtn.setAttribute('aria-expanded', 'true'); txnToggleBtn.textContent = '− Hide Form'; }
            if (txnWasteInput) { txnWasteInput.value = ''; txnWasteInput.focus(); }
            if (txnHint) txnHint.textContent = `Submitting for: ${activeShopName}`;
        }

        function hideTxnForm() {
            if (!txnFormWrap) return;
            txnFormWrap.hidden = true;
            if (txnToggleBtn) {
                txnToggleBtn.setAttribute('aria-expanded', 'false');
                txnToggleBtn.innerHTML = `<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> Create Transaction`;
            }
            if (txnWasteInput) txnWasteInput.value = '';
        }

        // ── Open / close modal ────────────────────────────────────────────────
        function openProductsModal(shopName, shopId) {
            activeShopId   = String(shopId || '0');
            activeShopName = shopName;

            if (productsModalShopName) productsModalShopName.textContent = shopName;
            if (productsModalTitle)   productsModalTitle.textContent = 'Wanted Products';
            if (txnShopIdInput)       txnShopIdInput.value = activeShopId;

            renderProducts(shopId);
            hideTxnForm();

            productsModal.hidden = false;
            document.body.classList.add('modal-open');
        }

        function closeProductsModal() {
            productsModal.hidden = true;
            hideTxnForm();
            document.body.classList.remove('modal-open');
        }

        // ── Wire up product card clicks ───────────────────────────────────────
        productCards.forEach((card) => {
            card.addEventListener('click', (event) => {
                if (event.target.closest('a')) return;
                openProductsModal(
                    card.getAttribute('data-shop-display-name') || 'Selected junkshop',
                    card.getAttribute('data-shop-id') || '0'
                );
            });
        });

        const requestedShopId = <?php echo (int) $route_shop_id; ?>;
        if (requestedShopId > 0) {
            const requestedCard = productCards.find((card) => String(card.getAttribute('data-shop-id')) === String(requestedShopId));
            if (requestedCard) {
                openProductsModal(
                    requestedCard.getAttribute('data-shop-display-name') || 'Selected junkshop',
                    requestedCard.getAttribute('data-shop-id') || '0'
                );
                if (txnToggleBtn && !txnToggleBtn.disabled) showTxnForm();
            }
        }

        // ── Toggle transaction form ───────────────────────────────────────────
        if (txnToggleBtn) {
            txnToggleBtn.addEventListener('click', () => {
                const isExpanded = txnToggleBtn.getAttribute('aria-expanded') === 'true';
                if (isExpanded) hideTxnForm(); else showTxnForm();
            });
        }

        // ── Cancel button ─────────────────────────────────────────────────────
        if (txnCancelBtn) txnCancelBtn.addEventListener('click', hideTxnForm);

        // ── Submit — disable button to prevent double-click ───────────────────
        if (txnFormEl) {
            txnFormEl.addEventListener('submit', () => {
                if (txnSubmitBtn) {
                    txnSubmitBtn.disabled = true;
                    txnSubmitBtn.textContent = 'Submitting…';
                }
            });
        }

        // ── Close modal on backdrop / close button / Escape ───────────────────
        productsModal.querySelectorAll('[data-products-modal-close]').forEach((element) => {
            element.addEventListener('click', closeProductsModal);
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !productsModal.hidden) closeProductsModal();
        });
    })();

    (function () {
        const searchInput = document.getElementById('user-dashboard-search');
        if (!searchInput) return;

        searchInput.addEventListener('input', () => {
            const query = searchInput.value.trim().toLowerCase();
            document.querySelectorAll('.dashboard-nearest-row, .junkshop-pricing-item').forEach((card) => {
                const searchableText = card.textContent.toLowerCase();
                card.hidden = query !== '' && !searchableText.includes(query);
            });
        });
    })();

    (function () {
        const modal = document.getElementById('dashboard-transaction-modal');
        const shopName = document.getElementById('dashboard-transaction-shop');
        const shopIdInput = document.getElementById('dashboard-transaction-shop-id');
        const productsWrap = document.getElementById('dashboard-transaction-products');
        const submitButton = document.getElementById('dashboard-transaction-submit');
        const message = document.getElementById('dashboard-transaction-message');
        const form = document.querySelector('.dashboard-transaction-form');
        const shopProducts = <?php echo json_encode($shop_products_by_shop, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
        if (!modal || !shopName || !shopIdInput || !productsWrap) return;

        const escapeHtml = (value) => String(value)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

        const closeModal = () => {
            modal.hidden = true;
            document.body.classList.remove('modal-open');
        };

        const updateSubmitState = () => {
            if (!submitButton) return;
            const anyChecked = productsWrap.querySelectorAll('input[type="checkbox"]:checked').length > 0;
            submitButton.disabled = !anyChecked;
        };

        document.querySelectorAll('.dashboard-transaction-trigger').forEach((trigger) => {
            trigger.addEventListener('click', () => {
                const selectedShopId = String(trigger.dataset.shopId || '0');
                const products = Array.isArray(shopProducts[selectedShopId]) ? shopProducts[selectedShopId] : [];
                shopName.textContent = trigger.dataset.shopName || 'Selected junkshop';
                shopIdInput.value = selectedShopId;

                productsWrap.innerHTML = products.map((product, index) => {
                    const safeName = escapeHtml(product.item_name);
                    const price = Number(product.price_per_kg || 0).toFixed(2);
                    const rowId = 'dtp-' + selectedShopId + '-' + index;
                    return `<div class="dashboard-transaction-product-row">
                        <label class="dtp-check-wrap" for="${rowId}">
                            <input type="checkbox" id="${rowId}" name="waste_name[]" value="${safeName}" data-role="dtp-check">
                            <span class="dtp-name">${safeName}<small>₱${price}/kg</small></span>
                        </label>
                        <div class="dtp-qty-wrap">
                            <span class="dtp-qty-label">Estimated kilo</span>
                            <div class="dtp-qty-stepper">
                                <input type="number" name="quantity_kg[]" class="dtp-qty" min="0.1" step="0.1" value="1" disabled inputmode="decimal" aria-label="Estimated kilo for ${safeName}">
                                <div class="dtp-qty-buttons">
                                    <button type="button" class="dtp-qty-btn dtp-qty-plus" data-role="dtp-plus" disabled aria-label="Increase quantity for ${safeName}">+</button>
                                    <button type="button" class="dtp-qty-btn dtp-qty-minus" data-role="dtp-minus" disabled aria-label="Decrease quantity for ${safeName}">−</button>
                                </div>
                            </div>
                        </div>
                    </div>`;
                }).join('');

                const step = 0.1;
                const clamp = (value) => Math.max(step, Math.round(value * 10) / 10);

                productsWrap.querySelectorAll('.dashboard-transaction-product-row').forEach((row) => {
                    const checkbox = row.querySelector('[data-role="dtp-check"]');
                    const qtyInput = row.querySelector('.dtp-qty');
                    const minusBtn = row.querySelector('[data-role="dtp-minus"]');
                    const plusBtn = row.querySelector('[data-role="dtp-plus"]');

                    checkbox.addEventListener('change', () => {
                        qtyInput.disabled = !checkbox.checked;
                        minusBtn.disabled = !checkbox.checked;
                        plusBtn.disabled = !checkbox.checked;
                        updateSubmitState();
                    });

                    minusBtn.addEventListener('click', () => {
                        qtyInput.value = clamp((Number.parseFloat(qtyInput.value) || step) - step).toFixed(1);
                    });

                    plusBtn.addEventListener('click', () => {
                        qtyInput.value = clamp((Number.parseFloat(qtyInput.value) || 0) + step).toFixed(1);
                    });

                    qtyInput.addEventListener('change', () => {
                        qtyInput.value = clamp(Number.parseFloat(qtyInput.value) || step).toFixed(1);
                    });
                });

                if (message) {
                    message.hidden = products.length > 0;
                    message.textContent = products.length > 0 ? '' : 'This junkshop has no products listed yet. The owner must add a product before you can create a transaction.';
                }
                updateSubmitState();
                modal.hidden = false;
                document.body.classList.add('modal-open');
            });
        });

        if (form) {
            form.addEventListener('submit', (event) => {
                const anyChecked = productsWrap.querySelectorAll('input[type="checkbox"]:checked').length > 0;
                if (!anyChecked) {
                    event.preventDefault();
                    if (message) {
                        message.hidden = false;
                        message.textContent = 'Select at least one waste item to transact.';
                    }
                }
            });
        }

        modal.querySelectorAll('[data-dashboard-modal-close]').forEach((element) => element.addEventListener('click', closeModal));
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.hidden) closeModal();
        });
    })();

    /* Small map previews for the nearest-shop cards. */
    (function () {
        if (typeof L === 'undefined') return;
        document.querySelectorAll('[data-mini-map]').forEach((element) => {
            const lat = Number.parseFloat(element.dataset.lat);
            const lng = Number.parseFloat(element.dataset.lng);
            if (!Number.isFinite(lat) || !Number.isFinite(lng) || (lat === 0 && lng === 0)) return;

            const miniMap = L.map(element, {
                zoomControl: false,
                attributionControl: false,
                dragging: false,
                scrollWheelZoom: false,
                doubleClickZoom: false,
                boxZoom: false,
                keyboard: false,
                tap: false
            }).setView([lat, lng], 13);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(miniMap);

            L.circleMarker([lat, lng], {
                radius: 7,
                color: '#eafff1',
                weight: 2,
                fillColor: '#36df8b',
                fillOpacity: 1
            }).addTo(miniMap);
        });
    })();

    (function () {
        const toggle = document.getElementById('geo-map-expand-toggle');
        const panel = document.querySelector('.geo-feature-panel');
        const mapElement = document.getElementById('geo-map');
        if (!toggle || !panel || !mapElement) return;

        toggle.addEventListener('click', () => {
            const expanded = panel.classList.toggle('map-expanded');
            toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            toggle.textContent = expanded ? 'Close Map' : 'View Map';
            document.body.classList.toggle('map-focus-open', expanded);
            if (expanded) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            window.dispatchEvent(new Event('resize'));
            if (expanded) window.dispatchEvent(new Event('geo-map-expanded'));
        });
    })();
</script>

</body>
</html>
