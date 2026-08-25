<?php
require_once __DIR__ . '/../includes/auth_session.php';
eco_start_session('owner');
include __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/mailer.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'owner') {
    header("Location: /eco/auth/owner-login.php");
    exit();
}

$conn->query("
    CREATE TABLE IF NOT EXISTS junk_shops (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        address VARCHAR(255) NOT NULL,
        phone VARCHAR(80) NOT NULL,
        hours VARCHAR(120) NOT NULL,
        status VARCHAR(80) NOT NULL DEFAULT 'Open',
        lat DECIMAL(10,7) NOT NULL,
        lng DECIMAL(10,7) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

$owner_column_check = $conn->query("SHOW COLUMNS FROM junk_shops LIKE 'owner_user_id'");
if ($owner_column_check && $owner_column_check->num_rows === 0) {
    $conn->query("ALTER TABLE junk_shops ADD owner_user_id INT DEFAULT NULL AFTER id");
}

$approval_column_check = $conn->query("SHOW COLUMNS FROM junk_shops LIKE 'approval_status'");
if ($approval_column_check && $approval_column_check->num_rows === 0) {
    $conn->query("ALTER TABLE junk_shops ADD approval_status VARCHAR(40) NOT NULL DEFAULT 'Approved' AFTER status");
}

$credential_columns = [
    'business_permit_no' => "ALTER TABLE junk_shops ADD business_permit_no VARCHAR(120) DEFAULT '' AFTER approval_status",
    'valid_id_type' => "ALTER TABLE junk_shops ADD valid_id_type VARCHAR(120) DEFAULT '' AFTER business_permit_no",
    'valid_id_no' => "ALTER TABLE junk_shops ADD valid_id_no VARCHAR(120) DEFAULT '' AFTER valid_id_type",
    'registration_no' => "ALTER TABLE junk_shops ADD registration_no VARCHAR(120) DEFAULT '' AFTER valid_id_no"
];

foreach ($credential_columns as $column => $alter_sql) {
    $column_check = $conn->query("SHOW COLUMNS FROM junk_shops LIKE '$column'");
    if ($column_check && $column_check->num_rows === 0) {
        $conn->query($alter_sql);
    }
}

$conn->query("
    CREATE TABLE IF NOT EXISTS waste_transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        user_name VARCHAR(255) NOT NULL,
        junk_shop_id INT DEFAULT NULL,
        junk_shop_name VARCHAR(255) NOT NULL,
        item_id INT NOT NULL,
        item_name VARCHAR(255) NOT NULL,
        category VARCHAR(255) NOT NULL,
        price_per_kg DECIMAL(10,2) NOT NULL,
        quantity_kg DECIMAL(10,2) NOT NULL,
        total_amount DECIMAL(10,2) NOT NULL,
        status VARCHAR(80) NOT NULL DEFAULT 'Pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

$conn->query("
    CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        recipient_role VARCHAR(40) NOT NULL,
        recipient_user_id INT DEFAULT NULL,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        link VARCHAR(255) DEFAULT '',
        report_id INT DEFAULT NULL,
        is_read TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

$notification_report_id_check = $conn->query("SHOW COLUMNS FROM notifications LIKE 'report_id'");
if ($notification_report_id_check && $notification_report_id_check->num_rows === 0) {
    $conn->query("ALTER TABLE notifications ADD report_id INT DEFAULT NULL AFTER link");
}

$conn->query("
    CREATE TABLE IF NOT EXISTS shop_products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        shop_id INT NOT NULL,
        owner_user_id INT NOT NULL,
        item_name VARCHAR(255) NOT NULL,
        category VARCHAR(255) NOT NULL,
        price_per_kg DECIMAL(10,2) NOT NULL,
        availability_status VARCHAR(40) NOT NULL DEFAULT 'Available',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

$conn->query("
    CREATE TABLE IF NOT EXISTS owner_waste_listings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        shop_id INT NOT NULL,
        owner_user_id INT NOT NULL,
        item_name VARCHAR(255) NOT NULL,
        category VARCHAR(255) NOT NULL,
        quantity_kg DECIMAL(10,2) NOT NULL,
        price_per_kg DECIMAL(10,2) NOT NULL,
        description TEXT,
        listing_status VARCHAR(40) NOT NULL DEFAULT 'Available',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

$allowed_pages = ['dashboard', 'overview', 'transactions', 'products', 'suggested-market-prices', 'sell-listings', 'shop-profile'];
$page = isset($_GET['page']) ? $_GET['page'] : 'overview';
if (!in_array($page, $allowed_pages, true)) {
    $page = 'dashboard';
}
if ($page === 'overview') {
    $page = 'dashboard';
}

$owner_id = (int) $_SESSION['id'];
$owner_name = isset($_SESSION['fullname']) ? $_SESSION['fullname'] : 'Junkshop Owner';

if (isset($_POST['mark_owner_notifications_read'])) {
    $conn->query("UPDATE notifications SET is_read=1 WHERE recipient_role='owner' AND recipient_user_id=$owner_id AND is_read=0");
    exit();
}

if (isset($_POST['send_owner_report_reply'])) {
    $reply_report_id = isset($_POST['report_id']) ? (int) $_POST['report_id'] : 0;
    $reply_message = trim((string) ($_POST['reply_message'] ?? ''));

    if ($reply_report_id > 0 && $reply_message !== '') {
        $report_lookup = $conn->query("SELECT junk_shop_name FROM user_reports WHERE id=$reply_report_id LIMIT 1");
        $report_row = $report_lookup && $report_lookup->num_rows > 0 ? $report_lookup->fetch_assoc() : null;
        $shop_name_for_reply = $report_row ? $report_row['junk_shop_name'] : ($owner_shop['name'] ?? 'the shop');

        $safe_reply_title = $conn->real_escape_string('Owner reply: junkshop report');
        $safe_reply_message = $conn->real_escape_string($owner_name . ' (' . $shop_name_for_reply . ') replied: ' . $reply_message);
        $safe_reply_link = $conn->real_escape_string('admin.php?page=reports');

        $conn->query("INSERT INTO notifications (recipient_role, recipient_user_id, title, message, link, report_id) VALUES ('admin', NULL, '$safe_reply_title', '$safe_reply_message', '$safe_reply_link', $reply_report_id)");
        $conn->query("UPDATE user_reports SET status='Owner responded' WHERE id=$reply_report_id LIMIT 1");
        $_SESSION['owner_flash_success'] = 'Your reply was sent to the admin.';
    } else {
        $_SESSION['owner_flash_success'] = 'Please enter a description before sending your reply.';
    }

    header('Location: owner.php?page=' . $page);
    exit();
}

$focused_transaction_id = isset($_GET['focus_transaction']) ? (int) $_GET['focus_transaction'] : 0;
$flash_message = isset($_SESSION['owner_flash_success']) ? $_SESSION['owner_flash_success'] : '';
unset($_SESSION['owner_flash_success']);

$shop_result = $conn->query("SELECT * FROM junk_shops WHERE owner_user_id = $owner_id ORDER BY id ASC LIMIT 1");
$owner_shop = $shop_result && $shop_result->num_rows > 0 ? $shop_result->fetch_assoc() : null;

if (isset($_POST['update_sidebar_shop_status']) && $owner_shop) {
    $shop_id = (int) $owner_shop['id'];
    $new_shop_status = $_POST['update_sidebar_shop_status'] === 'Open' ? 'Open' : ($_POST['update_sidebar_shop_status'] === 'Closed' ? 'Closed' : '');
    $status_updated = false;

    if ($new_shop_status !== '') {
        $safe_shop_status = $conn->real_escape_string($new_shop_status);
        $status_updated = (bool) $conn->query("UPDATE junk_shops SET status='$safe_shop_status' WHERE id=$shop_id AND owner_user_id=$owner_id LIMIT 1");
    }

    if (isset($_POST['sidebar_status_request'])) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => $status_updated,
            'status' => $new_shop_status
        ]);
        exit();
    }

    header('Location: owner.php?page=' . urlencode($page));
    exit();
}

if (isset($_POST['update_shop_profile']) && $owner_shop) {
    $shop_id = (int) $owner_shop['id'];
    $name = $conn->real_escape_string(trim($_POST['shop_name']));
    $address = $conn->real_escape_string(trim($_POST['shop_address']));
    $phone = $conn->real_escape_string(trim($_POST['shop_phone']));
    $hours = $conn->real_escape_string(trim($_POST['shop_hours']));
    $status = $conn->real_escape_string(trim($_POST['shop_status']));
    $lat = (float) $_POST['shop_lat'];
    $lng = (float) $_POST['shop_lng'];

    if ($name !== '' && $address !== '' && $phone !== '' && $hours !== '' && $status !== '') {
        $conn->query("
            UPDATE junk_shops
            SET name='$name',
                address='$address',
                phone='$phone',
                hours='$hours',
                status='$status',
                approval_status='Pending',
                lat=$lat,
                lng=$lng
            WHERE id=$shop_id AND owner_user_id=$owner_id
            LIMIT 1
        ");

        $conn->query("
            UPDATE waste_transactions
            SET junk_shop_name='$name'
            WHERE junk_shop_id=$shop_id
        ");

        $_SESSION['owner_flash_success'] = 'Shop profile updated successfully. Your location is pending admin approval before users can see it on the map.';
    }

    header("Location: owner.php?page=shop-profile");
    exit();
}

if (isset($_POST['add_shop_product']) && $owner_shop) {
    $shop_id = (int) $owner_shop['id'];
    $item_name = $conn->real_escape_string(trim($_POST['item_name']));
    $category = $conn->real_escape_string(trim($_POST['category']));
    $price_per_kg = isset($_POST['price_per_kg']) ? (float) $_POST['price_per_kg'] : 0;
    $availability_status = $conn->real_escape_string(trim($_POST['availability_status']));

    if ($item_name !== '' && $category !== '' && $price_per_kg >= 0 && $availability_status !== '') {
        $conn->query("
            INSERT INTO shop_products (shop_id, owner_user_id, item_name, category, price_per_kg, availability_status)
            VALUES ($shop_id, $owner_id, '$item_name', '$category', $price_per_kg, '$availability_status')
        ");

        if ($conn->affected_rows > 0) {
            $notification_title = $conn->real_escape_string('New junkshop product');
            $admin_message = $conn->real_escape_string($owner_shop['name'] . ' listed ' . trim($_POST['item_name']) . ' at ₱' . number_format($price_per_kg, 2) . '/kg.');
            $user_message = $conn->real_escape_string($owner_shop['name'] . ' listed ' . trim($_POST['item_name']) . ' for ₱' . number_format($price_per_kg, 2) . '/kg.');
            $admin_link = $conn->real_escape_string('admin.php?page=overview');
            $user_link = $conn->real_escape_string('user.php?page=waste-pricing');

            $conn->query("
                INSERT INTO notifications (recipient_role, recipient_user_id, title, message, link)
                VALUES ('admin', NULL, '$notification_title', '$admin_message', '$admin_link')
            ");

            eco_send_notification_email(
                $conn,
                'admin',
                null,
                'New junkshop product',
                $owner_shop['name'] . ' listed ' . trim($_POST['item_name']) . ' at ₱' . number_format($price_per_kg, 2) . '/kg.',
                'pages/admin.php?page=overview'
            );

            $conn->query("
                INSERT INTO notifications (recipient_role, recipient_user_id, title, message, link)
                SELECT 'user', id, '$notification_title', '$user_message', '$user_link'
                FROM users
                WHERE role='user'
            ");

            eco_send_notification_email(
                $conn,
                'user',
                null,
                'New junkshop product',
                $owner_shop['name'] . ' listed ' . trim($_POST['item_name']) . ' for ₱' . number_format($price_per_kg, 2) . '/kg.',
                'pages/user.php?page=geolocation'
            );
        }

        $_SESSION['owner_flash_success'] = 'Product added to your junkshop listing.';
    }

    header("Location: owner.php?page=products");
    exit();
}

if (isset($_POST['update_shop_product_price']) && $owner_shop) {
    $shop_id = (int) $owner_shop['id'];
    $product_id = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
    $new_price_per_kg = isset($_POST['updated_price_per_kg']) ? (float) $_POST['updated_price_per_kg'] : -1;

    if ($product_id > 0 && $new_price_per_kg >= 0) {
        $product_result = $conn->query("
            SELECT item_name, price_per_kg
            FROM shop_products
            WHERE id=$product_id AND shop_id=$shop_id AND owner_user_id=$owner_id
            LIMIT 1
        ");
        $product = $product_result && $product_result->num_rows > 0 ? $product_result->fetch_assoc() : null;

        if ($product) {
            $old_price_per_kg = (float) $product['price_per_kg'];

            $conn->query("
                UPDATE shop_products
                SET price_per_kg=$new_price_per_kg
                WHERE id=$product_id AND shop_id=$shop_id AND owner_user_id=$owner_id
                LIMIT 1
            ");

            if ($conn->affected_rows > 0 && abs($old_price_per_kg - $new_price_per_kg) >= 0.01) {
                $notification_title = $conn->real_escape_string('Product price updated');
                $notification_message = $conn->real_escape_string($owner_shop['name'] . ' updated ' . $product['item_name'] . ' from ₱' . number_format($old_price_per_kg, 2) . '/kg to ₱' . number_format($new_price_per_kg, 2) . '/kg.');
                $notification_link = $conn->real_escape_string('user.php?page=waste-pricing');

                $conn->query("
                    INSERT INTO notifications (recipient_role, recipient_user_id, title, message, link)
                    SELECT 'user', id, '$notification_title', '$notification_message', '$notification_link'
                    FROM users
                    WHERE role='user'
                ");

                eco_send_notification_email(
                    $conn,
                    'user',
                    null,
                    'Product price updated',
                    $owner_shop['name'] . ' updated ' . $product['item_name'] . ' from ₱' . number_format($old_price_per_kg, 2) . '/kg to ₱' . number_format($new_price_per_kg, 2) . '/kg.',
                    'pages/user.php?page=geolocation'
                );
            }

            $_SESSION['owner_flash_success'] = 'Product price updated successfully.';
        }
    }

    header("Location: owner.php?page=products");
    exit();
}

if (isset($_GET['delete_product']) && $owner_shop) {
    $product_id = (int) $_GET['delete_product'];
    $shop_id = (int) $owner_shop['id'];

    if ($product_id > 0) {
        $conn->query("DELETE FROM shop_products WHERE id=$product_id AND shop_id=$shop_id AND owner_user_id=$owner_id LIMIT 1");
        $_SESSION['owner_flash_success'] = 'Product removed from your junkshop listing.';
    }

    header("Location: owner.php?page=products");
    exit();
}

if (isset($_POST['add_owner_waste_listing']) && $owner_shop) {
    $shop_id = (int) $owner_shop['id'];
    $item_name = $conn->real_escape_string(trim($_POST['listing_item_name']));
    $category = $conn->real_escape_string(trim($_POST['listing_category']));
    $quantity_kg = isset($_POST['listing_quantity_kg']) ? (float) $_POST['listing_quantity_kg'] : 0;
    $price_per_kg = isset($_POST['listing_price_per_kg']) ? (float) $_POST['listing_price_per_kg'] : 0;
    $description = $conn->real_escape_string(trim($_POST['listing_description']));
    $listing_status = $conn->real_escape_string(trim($_POST['listing_status']));
    $allowed_listing_statuses = ['Available', 'Reserved', 'Sold'];

    if (!in_array($listing_status, $allowed_listing_statuses, true)) {
        $listing_status = 'Available';
    }

    if ($item_name !== '' && $category !== '' && $quantity_kg > 0 && $price_per_kg >= 0) {
        $conn->query("
            INSERT INTO owner_waste_listings (
                shop_id, owner_user_id, item_name, category,
                quantity_kg, price_per_kg, description, listing_status
            )
            VALUES (
                $shop_id, $owner_id, '$item_name', '$category',
                $quantity_kg, $price_per_kg, '$description', '$listing_status'
            )
        ");
        $_SESSION['owner_flash_success'] = 'Waste sale listing added successfully.';
    }

    header("Location: owner.php?page=sell-listings");
    exit();
}

if (isset($_GET['listing_status']) && isset($_GET['waste_listing']) && $owner_shop) {
    $listing_id = (int) $_GET['waste_listing'];
    $shop_id = (int) $owner_shop['id'];
    $listing_status = $_GET['listing_status'];
    $allowed_listing_statuses = ['Available', 'Reserved', 'Sold'];

    if ($listing_id > 0 && in_array($listing_status, $allowed_listing_statuses, true)) {
        $safe_listing_status = $conn->real_escape_string($listing_status);
        $conn->query("
            UPDATE owner_waste_listings
            SET listing_status='$safe_listing_status'
            WHERE id=$listing_id AND shop_id=$shop_id AND owner_user_id=$owner_id
            LIMIT 1
        ");
        $_SESSION['owner_flash_success'] = 'Waste sale listing status updated.';
    }

    header("Location: owner.php?page=sell-listings");
    exit();
}

if (isset($_GET['delete_waste_listing']) && $owner_shop) {
    $listing_id = (int) $_GET['delete_waste_listing'];
    $shop_id = (int) $owner_shop['id'];

    if ($listing_id > 0) {
        $conn->query("DELETE FROM owner_waste_listings WHERE id=$listing_id AND shop_id=$shop_id AND owner_user_id=$owner_id LIMIT 1");
        $_SESSION['owner_flash_success'] = 'Waste sale listing removed.';
    }

    header("Location: owner.php?page=sell-listings");
    exit();
}

if (isset($_GET['accept_transaction']) && $owner_shop) {
    $transaction_id = (int) $_GET['accept_transaction'];
    $shop_id = (int) $owner_shop['id'];

    if ($transaction_id > 0) {
        $transaction_result = $conn->query("SELECT user_id, item_name, junk_shop_name FROM waste_transactions WHERE id=$transaction_id AND junk_shop_id=$shop_id LIMIT 1");
        $transaction = $transaction_result && $transaction_result->num_rows > 0 ? $transaction_result->fetch_assoc() : null;

        $update_result = $conn->query("
            UPDATE waste_transactions
            SET status='Accepted'
            WHERE id=$transaction_id AND junk_shop_id=$shop_id AND status='Pending'
            LIMIT 1
        ");

        $transaction_updated = $update_result && $conn->affected_rows > 0;

        if ($transaction && $transaction_updated) {
            $recipient_user_id = (int) $transaction['user_id'];
            $notification_title = $conn->real_escape_string('Transaction accepted');
            $notification_message = $conn->real_escape_string($transaction['junk_shop_name'] . ' accepted your ' . $transaction['item_name'] . ' waste request.');
            $notification_link = $conn->real_escape_string('user.php?page=geolocation');

            $conn->query("
                INSERT INTO notifications (recipient_role, recipient_user_id, title, message, link)
                VALUES ('user', $recipient_user_id, '$notification_title', '$notification_message', '$notification_link')
            ");

            $user_email_result = $conn->query("SELECT fullname, email FROM users WHERE id=$recipient_user_id AND role='user' LIMIT 1");
            if ($user_email_result && $user_email_result->num_rows > 0) {
                $user_email = $user_email_result->fetch_assoc();
                eco_send_email_notification(
                    $user_email['email'],
                    $user_email['fullname'],
                    'EcoTrade transaction accepted',
                    $transaction['junk_shop_name'] . ' accepted your ' . $transaction['item_name'] . ' waste request.',
                    $notification_link
                );
            }
        }

        $_SESSION['owner_flash_success'] = $transaction_updated ? 'Transaction accepted successfully.' : 'That transaction was already completed.';
    }

    header("Location: owner.php?page=transactions");
    exit();
}

if (isset($_GET['decline_transaction']) && $owner_shop) {
    $transaction_id = (int) $_GET['decline_transaction'];
    $shop_id = (int) $owner_shop['id'];

    if ($transaction_id > 0) {
        $transaction_result = $conn->query("SELECT user_id, item_name, junk_shop_name FROM waste_transactions WHERE id=$transaction_id AND junk_shop_id=$shop_id LIMIT 1");
        $transaction = $transaction_result && $transaction_result->num_rows > 0 ? $transaction_result->fetch_assoc() : null;

        $update_result = $conn->query("
            UPDATE waste_transactions
            SET status='Declined'
            WHERE id=$transaction_id AND junk_shop_id=$shop_id AND status='Pending'
            LIMIT 1
        ");

        $transaction_updated = $update_result && $conn->affected_rows > 0;

        if ($transaction && $transaction_updated) {
            $recipient_user_id = (int) $transaction['user_id'];
            $notification_title = $conn->real_escape_string('Transaction declined');
            $notification_message = $conn->real_escape_string($transaction['junk_shop_name'] . ' declined your ' . $transaction['item_name'] . ' waste request.');
            $notification_link = $conn->real_escape_string('user.php?page=geolocation');

            $conn->query("
                INSERT INTO notifications (recipient_role, recipient_user_id, title, message, link)
                VALUES ('user', $recipient_user_id, '$notification_title', '$notification_message', '$notification_link')
            ");

            $user_email_result = $conn->query("SELECT fullname, email FROM users WHERE id=$recipient_user_id AND role='user' LIMIT 1");
            if ($user_email_result && $user_email_result->num_rows > 0) {
                $user_email = $user_email_result->fetch_assoc();
                eco_send_email_notification(
                    $user_email['email'],
                    $user_email['fullname'],
                    'EcoTrade transaction declined',
                    $transaction['junk_shop_name'] . ' declined your ' . $transaction['item_name'] . ' waste request.',
                    $notification_link
                );
            }
        }

        $_SESSION['owner_flash_success'] = $transaction_updated ? 'Transaction declined successfully.' : 'That transaction was already completed.';
    }

    header("Location: owner.php?page=transactions");
    exit();
}

$transactions = [];
$shop_id = $owner_shop ? (int) $owner_shop['id'] : 0;
$owner_products = [];
$owner_waste_listings = [];
$suggested_prices = [];
$suggested_prices_result = $conn->query("SELECT item_name, category, price_per_kg, created_at FROM admin_items WHERE archived_at IS NULL ORDER BY created_at DESC, id DESC LIMIT 6");
if ($suggested_prices_result) {
    while ($row = $suggested_prices_result->fetch_assoc()) {
        $suggested_prices[] = $row;
    }
}
if ($shop_id > 0) {
    $transactions_result = $conn->query("
        SELECT *
        FROM waste_transactions
        WHERE junk_shop_id = $shop_id
        ORDER BY created_at DESC, id DESC
    ");

    if ($transactions_result) {
        while ($row = $transactions_result->fetch_assoc()) {
            $transactions[] = $row;
        }
    }

    $owner_products_result = $conn->query("
        SELECT *
        FROM shop_products
        WHERE shop_id = $shop_id AND owner_user_id = $owner_id
        ORDER BY category ASC, item_name ASC
    ");

    if ($owner_products_result) {
        while ($row = $owner_products_result->fetch_assoc()) {
            $owner_products[] = $row;
        }
    }

    $owner_waste_listings_result = $conn->query("
        SELECT *
        FROM owner_waste_listings
        WHERE shop_id = $shop_id AND owner_user_id = $owner_id
        ORDER BY created_at DESC, id DESC
    ");

    if ($owner_waste_listings_result) {
        while ($row = $owner_waste_listings_result->fetch_assoc()) {
            $owner_waste_listings[] = $row;
        }
    }
}

$pending_count = 0;
$accepted_count = 0;
$declined_count = 0;
$total_earnings = 0;
$total_weight_kg = 0;
$pending_value = 0;
$recent_pending_transactions = [];
$owner_notifications = [];
$owner_unread_notification_count = 0;
$active_sale_listing_count = 0;
$sale_listing_value = 0;

foreach ($owner_waste_listings as $listing) {
    if (strtolower((string) $listing['listing_status']) === 'available') {
        $active_sale_listing_count++;
        $sale_listing_value += (float) $listing['quantity_kg'] * (float) $listing['price_per_kg'];
    }
}

foreach ($transactions as $transaction) {
    $status = strtolower((string) $transaction['status']);
    $transaction_weight = (float) $transaction['quantity_kg'];
    $transaction_total = (float) $transaction['total_amount'];

    $total_weight_kg += $transaction_weight;

    if ($status === 'pending') {
        $pending_count++;
        $pending_value += $transaction_total;
        $recent_pending_transactions[] = $transaction;
    } elseif ($status === 'accepted') {
        $accepted_count++;
        $total_earnings += $transaction_total;
    } elseif ($status === 'declined') {
        $declined_count++;
    }
}

$transaction_count = count($transactions);
$decision_count = $accepted_count + $declined_count;
$acceptance_rate = $decision_count > 0 ? (int) round(($accepted_count / $decision_count) * 100) : 0;
$average_weight_kg = $transaction_count > 0 ? $total_weight_kg / $transaction_count : 0;
$request_total = max($transaction_count, 1);
$pending_ratio = (int) round(($pending_count / $request_total) * 100);
$accepted_ratio = (int) round(($accepted_count / $request_total) * 100);
$declined_ratio = (int) round(($declined_count / $request_total) * 100);

$owner_notification_count_result = $conn->query("SELECT COUNT(*) AS total FROM notifications WHERE recipient_role='owner' AND recipient_user_id=$owner_id AND is_read=0");
if ($owner_notification_count_result) {
    $owner_unread_notification_count = (int) $owner_notification_count_result->fetch_assoc()['total'];
}

$owner_notification_result = $conn->query("
    SELECT id, title, message, link, report_id, created_at
    FROM notifications
    WHERE recipient_role='owner' AND recipient_user_id=$owner_id
    ORDER BY created_at DESC, id DESC
    LIMIT 5
");
if ($owner_notification_result) {
    while ($row = $owner_notification_result->fetch_assoc()) {
        $owner_notifications[] = $row;
    }
}

$page_meta = [
    'dashboard' => [
        'title' => 'Dashboard',
        'subtitle' => 'Monitor requests, User Activity, accepted value, and User Transactions.'
    ],
    'transactions' => [
        'title' => 'Transactions',
        'subtitle' => 'Review incoming waste requests tied to your junkshop.'
    ],
    'products' => [
        'title' => 'Products',
        'subtitle' => 'List the recyclable products your junkshop currently accepts.'
    ],
    'suggested-market-prices' => [
        'title' => 'Suggested Market Prices',
        'subtitle' => 'Use the latest admin-posted prices as a reference for your junkshop.'
    ],
    'sell-listings' => [
        'title' => 'Waste Sale Listings',
        'subtitle' => 'Post waste materials your junkshop wants to sell to buyers or recyclers.'
    ],
    'shop-profile' => [
        'title' => 'Shop Profile',
        'subtitle' => 'Keep your junkshop details accurate for EcoTrade users.'
    ]
];

$page_title = $page_meta[$page]['title'];
$page_subtitle = $page_meta[$page]['subtitle'];
$owner_initial = strtoupper(substr($owner_name, 0, 1));
$sidebar_shop_status_key = strtolower((string) ($owner_shop['status'] ?? 'Closed')) === 'open' ? 'open' : 'closed';
$sidebar_shop_status = $sidebar_shop_status_key === 'open' ? 'Open' : 'Closed';
$sidebar_shop_status_icon = $sidebar_shop_status_key === 'open' ? '✓' : '×';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EcoTrade - Owner Portal</title>
    <link rel="stylesheet" href="../assets/css/owner-style.css">
</head>
<body>
    <div class="owner-layout">
        <input type="checkbox" id="owner-menu-toggle" class="owner-menu-toggle">
        <label for="owner-menu-toggle" class="owner-menu-overlay" aria-hidden="true"></label>
        <aside class="owner-sidebar">
            <div class="owner-sidebar-head">
                <div class="owner-brand">
                    <div class="owner-brand-icon">E</div>
                    <div>
                        <h2>EcoTrade</h2>
                        <p>Owner Portal</p>
                    </div>
                </div>
                <label for="owner-menu-toggle" class="owner-sidebar-close" aria-label="Close menu">×</label>
            </div>

            <nav class="owner-nav">
                <a class="<?php echo $page === 'dashboard' ? 'active' : ''; ?>" href="owner.php?page=dashboard">Dashboard</a>
                <a class="<?php echo $page === 'transactions' ? 'active' : ''; ?>" href="owner.php?page=transactions">Transactions</a>
                <a class="<?php echo $page === 'products' ? 'active' : ''; ?>" href="owner.php?page=products">Products</a>
                <a class="<?php echo $page === 'suggested-market-prices' ? 'active' : ''; ?>" href="owner.php?page=suggested-market-prices">Suggested Market Prices</a>
                <a class="<?php echo $page === 'shop-profile' ? 'active' : ''; ?>" href="owner.php?page=shop-profile">Shop Profile</a>
                <a href="owner.php?page=shop-profile">Shop Snapshot</a>
            </nav>

            <div class="sidebar-shop-status">
                <span>Junkshop Status</span>
                <button type="button" class="sidebar-status-trigger sidebar-status-<?php echo $sidebar_shop_status_key; ?>" aria-haspopup="dialog" aria-controls="shop-status-modal">
                    <i aria-hidden="true"><?php echo $sidebar_shop_status_icon; ?></i>
                    <b class="sidebar-status-label"><?php echo htmlspecialchars($sidebar_shop_status); ?></b>
                    <em>Change</em>
                </button>
            </div>

            <?php if ($owner_shop): ?>
                <dialog class="shop-status-modal" id="shop-status-modal" aria-labelledby="shop-status-modal-title">
                    <div class="shop-status-modal-head">
                        <div>
                            <p>Junkshop Status</p>
                            <h2 id="shop-status-modal-title">Set availability</h2>
                        </div>
                        <button type="button" class="shop-status-modal-close" aria-label="Close status menu">×</button>
                    </div>
                    <p class="shop-status-modal-copy">Choose whether your junkshop is currently open or closed.</p>
                    <div class="shop-status-options">
                        <button type="button" data-shop-status="Open"><span aria-hidden="true">✓</span> Open</button>
                        <button type="button" data-shop-status="Closed"><span aria-hidden="true">×</span> Closed</button>
                    </div>
                </dialog>
            <?php endif; ?>

            <script>
                (function () {
                    const statusCard = document.querySelector('.sidebar-shop-status');
                    const statusTrigger = statusCard?.querySelector('.sidebar-status-trigger');
                    const statusModal = document.getElementById('shop-status-modal');
                    if (!statusCard || !statusTrigger || !statusModal) return;

                    statusTrigger.addEventListener('click', () => statusModal.showModal());
                    statusModal.querySelector('.shop-status-modal-close').addEventListener('click', () => statusModal.close());

                    statusModal.querySelectorAll('[data-shop-status]').forEach((button) => {
                        button.addEventListener('click', async () => {
                        const formData = new URLSearchParams();
                        formData.set('sidebar_status_request', '1');
                        formData.set('update_sidebar_shop_status', button.dataset.shopStatus);
                        button.disabled = true;

                        try {
                            const response = await fetch('owner.php?page=<?php echo urlencode($page); ?>', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                body: formData
                            });
                            const result = await response.json();
                            if (!result.success) return;

                            const isOpen = result.status === 'Open';
                            const statusLabel = statusCard.querySelector('.sidebar-status-label');
                            const statusIcon = statusTrigger.querySelector('i');
                            statusTrigger.className = 'sidebar-status-trigger sidebar-status-' + (isOpen ? 'open' : 'closed');
                            statusIcon.textContent = isOpen ? '✓' : '×';
                            statusLabel.textContent = result.status;
                            statusModal.close();
                        } catch (error) {
                            // Keep the current display if the status update could not be saved.
                        } finally {
                            button.disabled = false;
                        }
                        });
                    });
                })();
            </script>

            <div class="owner-sidebar-footer">
                <div class="owner-profile-mini">
                    <div class="owner-avatar"><?php echo htmlspecialchars($owner_initial); ?></div>
                    <div>
                        <strong><?php echo htmlspecialchars($owner_name); ?></strong>
                        <span>Junkshop Owner</span>
                    </div>
                </div>
                <a href="../auth/logout.php?portal=owner" class="logout-link" onclick="return confirm('Are you sure you want to log out?')">Log Out</a>
            </div>
        </aside>

        <main class="owner-main owner-page-<?php echo htmlspecialchars($page); ?>">
            <header class="owner-header">
                <div>
                    <div class="owner-header-title-row">
                        <label for="owner-menu-toggle" class="owner-menu-button" aria-label="Open menu">
                            <span></span>
                            <span></span>
                            <span></span>
                        </label>
                        <div>
                    <p class="eyebrow">Junkshop Owner Workspace</p>
                    <h1><?php echo htmlspecialchars($page_title); ?></h1>
                    <p class="header-copy"><?php echo htmlspecialchars($page_subtitle); ?></p>
                        </div>
                    </div>
                </div>
                <div class="owner-header-actions">
                <div class="shop-chip">
                    <strong><?php echo htmlspecialchars($owner_shop ? $owner_shop['name'] : 'No shop linked yet'); ?></strong>
                    <?php if ($owner_shop): ?>
                        <em><?php echo htmlspecialchars(isset($owner_shop['approval_status']) ? $owner_shop['approval_status'] : 'Approved'); ?></em>
                    <?php endif; ?>
                </div>
                <details class="owner-notification-menu" id="owner-notification-menu">
                    <summary>
                        Notifications
                        <?php if ($owner_unread_notification_count > 0): ?>
                            <span><?php echo $owner_unread_notification_count; ?></span>
                        <?php endif; ?>
                    </summary>
                    <div class="owner-notification-list">
                        <?php if (empty($owner_notifications)): ?>
                            <p>No notifications yet.</p>
                        <?php else: ?>
                            <?php foreach ($owner_notifications as $notification): ?>
                                <?php $is_report_notice = $notification['title'] === 'Admin notice: junkshop report' && (int) ($notification['report_id'] ?? 0) > 0; ?>
                                <?php if ($is_report_notice): ?>
                                    <button
                                        type="button"
                                        class="owner-notification-report-trigger"
                                        data-report-id="<?php echo (int) $notification['report_id']; ?>"
                                        data-title="<?php echo htmlspecialchars($notification['title']); ?>"
                                        data-message="<?php echo htmlspecialchars($notification['message']); ?>"
                                    >
                                        <strong><?php echo htmlspecialchars($notification['title']); ?></strong>
                                        <small><?php echo htmlspecialchars($notification['message']); ?></small>
                                        <em><?php echo htmlspecialchars(date('M d, h:i A', strtotime($notification['created_at']))); ?></em>
                                    </button>
                                <?php else: ?>
                                    <?php $notification_link = $notification['title'] === 'New suggested market price' ? 'owner.php?page=suggested-market-prices' : (!empty($notification['link']) ? $notification['link'] : 'owner.php?page=dashboard'); ?>
                                    <a href="<?php echo htmlspecialchars($notification_link); ?>">
                                        <strong><?php echo htmlspecialchars($notification['title']); ?></strong>
                                        <small><?php echo htmlspecialchars($notification['message']); ?></small>
                                        <em><?php echo htmlspecialchars(date('M d, h:i A', strtotime($notification['created_at']))); ?></em>
                                    </a>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </details>
                </div>
            </header>

            <div class="owner-modal-overlay" id="owner-report-reply-modal">
                <div class="owner-modal" role="dialog" aria-modal="true" aria-labelledby="owner-report-reply-title">
                    <button type="button" class="owner-modal-close" id="owner-report-reply-close" aria-label="Close">&times;</button>
                    <p class="eyebrow" id="owner-report-reply-title">Admin notice: junkshop report</p>
                    <p class="owner-modal-message" id="owner-report-reply-message"></p>
                    <form method="POST" action="owner.php?page=<?php echo htmlspecialchars($page); ?>" class="owner-modal-form">
                        <input type="hidden" name="report_id" id="owner-report-reply-report-id" value="">
                        <label for="owner-report-reply-textarea">Your description / reply to the admin</label>
                        <textarea
                            id="owner-report-reply-textarea"
                            name="reply_message"
                            rows="4"
                            placeholder="Explain your side or the action you took..."
                            required
                        ></textarea>
                        <div class="owner-modal-actions">
                            <button type="button" class="owner-modal-cancel" id="owner-report-reply-cancel">Cancel</button>
                            <button type="submit" name="send_owner_report_reply" class="owner-modal-submit">Send to admin</button>
                        </div>
                    </form>
                </div>
            </div>

            <script>
                (function () {
                    const notificationMenu = document.getElementById('owner-notification-menu');
                    if (!notificationMenu) return;
                    notificationMenu.addEventListener('toggle', () => {
                        if (!notificationMenu.open) return;
                        const badge = notificationMenu.querySelector('summary span');
                        if (badge) badge.remove();
                        fetch('owner.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: 'mark_owner_notifications_read=1'
                        });
                    });
                })();

                (function () {
                    const modal = document.getElementById('owner-report-reply-modal');
                    if (!modal) return;

                    const titleEl = document.getElementById('owner-report-reply-title');
                    const messageEl = document.getElementById('owner-report-reply-message');
                    const reportIdInput = document.getElementById('owner-report-reply-report-id');
                    const textarea = document.getElementById('owner-report-reply-textarea');
                    const closeBtn = document.getElementById('owner-report-reply-close');
                    const cancelBtn = document.getElementById('owner-report-reply-cancel');

                    function openModal(trigger) {
                        titleEl.textContent = trigger.dataset.title || 'Admin notice: junkshop report';
                        messageEl.textContent = trigger.dataset.message || '';
                        reportIdInput.value = trigger.dataset.reportId || '';
                        textarea.value = '';
                        modal.classList.add('is-open');
                        const menu = document.getElementById('owner-notification-menu');
                        if (menu && menu.open) {
                            menu.removeAttribute('open');
                        }
                        setTimeout(() => textarea.focus(), 50);
                    }

                    function closeModal() {
                        modal.classList.remove('is-open');
                    }

                    document.querySelectorAll('.owner-notification-report-trigger').forEach((trigger) => {
                        trigger.addEventListener('click', () => openModal(trigger));
                    });

                    closeBtn.addEventListener('click', closeModal);
                    cancelBtn.addEventListener('click', closeModal);
                    modal.addEventListener('click', (event) => {
                        if (event.target === modal) closeModal();
                    });
                })();
            </script>

            <?php if ($flash_message !== ''): ?>
                <div class="flash-success"><?php echo htmlspecialchars($flash_message); ?></div>
            <?php endif; ?>

            <?php if ($owner_shop && isset($owner_shop['approval_status']) && strtolower((string) $owner_shop['approval_status']) === 'pending'): ?>
                <div class="approval-modal-backdrop" style="position:fixed;inset:0;background:#063b25;display:flex;align-items:center;justify-content:center;z-index:9999;">
                    <div class="approval-modal" style="max-width:480px;width:min(90vw,480px);background:#0f2a20;border:1px solid rgba(125,255,180,0.3);border-radius:18px;padding:24px 24px 18px;box-shadow:0 25px 60px rgba(0,0,0,0.38);text-align:center;">
                        <div style="display:inline-flex;align-items:center;justify-content:center;width:56px;height:56px;border-radius:50%;background:rgba(96,245,160,0.14);color:#87f7b7;font-size:28px;margin-bottom:14px;">⏳</div>
                        <h2 style="margin:0 0 10px;color:#edfdf2;font-size:28px;">Waiting for approval</h2>
                        <p style="margin:0;color:#cfead7;line-height:1.6;">
                            Your junkshop registration has been submitted and is waiting for the admin to approve it before it appears in the user dashboard.
                        </p>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!$owner_shop): ?>
                <section class="empty-state">
                    <h2>No junkshop linked yet</h2>
                    <p>This owner account does not have a shop profile assigned yet. Create the account again through the owner signup flow or link a shop record with this owner user ID in the database.</p>
                </section>
            <?php else: ?>
                <?php if ($page === 'dashboard'): ?>
                    <section class="owner-dashboard-hero">
                        <div>
                            <p class="eyebrow">Today At A Glance</p>
                            <h2><?php echo htmlspecialchars($owner_shop['name']); ?></h2>
                            <p><?php echo htmlspecialchars($owner_shop['address']); ?></p>
                        </div>
                        <div class="hero-status-grid">
                            <div>
                                <span>Shop Status</span>
                                <strong><?php echo htmlspecialchars($owner_shop['status']); ?></strong>
                            </div>
                            <div>
                                <span>Map Approval</span>
                                <strong><?php echo htmlspecialchars(isset($owner_shop['approval_status']) ? $owner_shop['approval_status'] : 'Approved'); ?></strong>
                            </div>
                            <div>
                                <span>Open Queue</span>
                                <strong><?php echo $pending_count; ?></strong>
                            </div>
                        </div>
                    </section>

                    <section class="stats-grid">
                        <article class="stat-card accent-gold">
                            <span>Pending Requests</span>
                            <strong><?php echo $pending_count; ?></strong>
                            <p>Transactions waiting for your decision.</p>
                        </article>
                        <article class="stat-card accent-green">
                            <span>Accepted Deals</span>
                            <strong><?php echo $accepted_count; ?></strong>
                            <p>Requests already confirmed by your shop.</p>
                        </article>
                        <article class="stat-card accent-red">
                            <span>Declined Deals</span>
                            <strong><?php echo $declined_count; ?></strong>
                            <p>Requests your team chose not to process.</p>
                        </article>
                        <article class="stat-card accent-blue">
                            <span>Accepted Value</span>
                            <strong>₱<?php echo number_format($total_earnings, 2); ?></strong>
                            <p>Total based on accepted transaction amounts.</p>
                        </article>
                        <article class="stat-card accent-green">
                            <span>Waste For Sale</span>
                            <strong><?php echo $active_sale_listing_count; ?></strong>
                            <p>Active sale listings posted by your shop.</p>
                        </article>
                    </section>

                    <section class="owner-analytics-grid">
                        <article class="panel-card performance-panel">
                            <div class="panel-head">
                                <div>
                                    <p class="panel-kicker">Performance overview</p>
                                    <h2>Request activity</h2>
                                    <p>Current transaction mix for <?php echo htmlspecialchars($owner_shop['name']); ?>.</p>
                                </div>
                                <a href="owner.php?page=transactions">View report</a>
                            </div>
                            <div class="request-chart" aria-label="Transaction status summary">
                                <div class="request-chart-grid">
                                    <span></span><span></span><span></span><span></span>
                                </div>
                                <div class="request-bars">
                                    <div class="request-bar-group">
                                        <div class="request-bar bar-pending" style="height: <?php echo max($pending_ratio, 8); ?>%;"></div>
                                        <span>Pending</span>
                                        <strong><?php echo $pending_count; ?></strong>
                                    </div>
                                    <div class="request-bar-group">
                                        <div class="request-bar bar-accepted" style="height: <?php echo max($accepted_ratio, 8); ?>%;"></div>
                                        <span>Accepted</span>
                                        <strong><?php echo $accepted_count; ?></strong>
                                    </div>
                                    <div class="request-bar-group">
                                        <div class="request-bar bar-declined" style="height: <?php echo max($declined_ratio, 8); ?>%;"></div>
                                        <span>Declined</span>
                                        <strong><?php echo $declined_count; ?></strong>
                                    </div>
                                </div>
                            </div>
                        </article>

                        <article class="panel-card readiness-panel">
                            <div class="panel-head">
                                <div>
                                    <p class="panel-kicker">Shop readiness</p>
                                    <h2>Account health</h2>
                                    <p>Details customers and admins can rely on.</p>
                                </div>
                                <span class="readiness-score"> <?php echo htmlspecialchars(isset($owner_shop['approval_status']) ? $owner_shop['approval_status'] : 'Approved'); ?></span>
                            </div>
                            <div class="readiness-list">
                                <div><span>Shop profile</span><strong>Complete</strong><i style="width: 100%;"></i></div>
                                <div><span>Location approval</span><strong><?php echo htmlspecialchars(isset($owner_shop['approval_status']) ? $owner_shop['approval_status'] : 'Approved'); ?></strong><i style="width: <?php echo strtolower((string) ($owner_shop['approval_status'] ?? 'Approved')) === 'approved' ? '100' : '55'; ?>%;"></i></div>
                                <div><span>Active products</span><strong><?php echo count($owner_products); ?></strong><i style="width: <?php echo min(count($owner_products) * 20, 100); ?>%;"></i></div>
                            </div>
                        </article>
                    </section>

                    <section class="panel-grid owner-dashboard-secondary">
                        <article class="panel-card">
                            <div class="panel-head">
                                <h2>Recent Activity</h2>
                                <a href="owner.php?page=transactions">View all</a>
                            </div>
                            <?php if ($transaction_count === 0): ?>
                                <p class="muted-copy">Transactions from users will appear here once they choose your junkshop.</p>
                            <?php else: ?>
                                <div class="activity-timeline">
                                    <?php foreach (array_slice($transactions, 0, 6) as $transaction): ?>
                                        <div class="activity-item">
                                            <span class="activity-dot status-<?php echo htmlspecialchars(strtolower((string) $transaction['status'])); ?>"></span>
                                            <div>
                                                <strong><?php echo htmlspecialchars($transaction['item_name']); ?> from <?php echo htmlspecialchars($transaction['user_name']); ?></strong>
                                                <small><?php echo htmlspecialchars(date('M d, Y h:i A', strtotime($transaction['created_at']))); ?> · ₱<?php echo number_format((float) $transaction['total_amount'], 2); ?></small>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </article>

                        <article class="panel-card quick-actions-card">
                            <div class="panel-head">
                                <h2>Quick Actions</h2>
                            </div>
                            <div class="quick-actions">
                                <a href="owner.php?page=transactions">Review Transactions</a>
                                <a href="owner.php?page=products">Manage Products</a>
                                <a href="owner.php?page=sell-listings">Post Waste For Sale</a>
                                <a href="owner.php?page=shop-profile">Update Shop Profile</a>
                            </div>
                        </article>
                    </section>
                <?php elseif ($page === 'suggested-market-prices'): ?>
                    <section class="panel-card suggested-prices-panel">
                        <div class="panel-head">
                            <div>
                                <p class="panel-kicker">Admin guidance</p>
                                <h2>Suggested Market Prices</h2>
                                <p>Latest prices posted by the admin for owner reference.</p>
                            </div>
                            <a href="owner.php?page=products">Compare products</a>
                        </div>
                        <?php if (empty($suggested_prices)): ?>
                            <p class="muted-copy">No suggested market prices have been posted yet.</p>
                        <?php else: ?>
                            <div class="suggested-prices-list">
                                <?php foreach ($suggested_prices as $suggested_price): ?>
                                    <div class="suggested-price-row">
                                        <div><strong><?php echo htmlspecialchars($suggested_price['item_name']); ?></strong><span><?php echo htmlspecialchars($suggested_price['category']); ?></span></div>
                                        <b>₱<?php echo number_format((float) $suggested_price['price_per_kg'], 2); ?>/kg</b>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php elseif ($page === 'transactions'): ?>
                    <section class="panel-card">
                        <div class="panel-head">
                            <h2>Incoming Transactions</h2>
                            <p><?php echo count($transactions); ?> total records for <?php echo htmlspecialchars($owner_shop['name']); ?></p>
                        </div>

                        <?php if (count($transactions) === 0): ?>
                            <p class="muted-copy">No transactions found for this junkshop yet.</p>
                        <?php else: ?>
                            <div class="table-wrap">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>User</th>
                                            <th>Item</th>
                                            <th>Category</th>
                                            <th>Quantity</th>
                                            <th>Total</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($transactions as $transaction): ?>
                                            <?php $status_key = strtolower((string) $transaction['status']); ?>
                                            <tr id="transaction-<?php echo (int) $transaction['id']; ?>" class="<?php echo $focused_transaction_id === (int) $transaction['id'] ? 'focused-transaction' : ''; ?>">
                                                <td><?php echo htmlspecialchars($transaction['user_name']); ?></td>
                                                <td><?php echo htmlspecialchars($transaction['item_name']); ?></td>
                                                <td><?php echo htmlspecialchars($transaction['category']); ?></td>
                                                <td><?php echo number_format((float) $transaction['quantity_kg'], 2); ?> kg</td>
                                                <td>₱<?php echo number_format((float) $transaction['total_amount'], 2); ?></td>
                                                <td>
                                                    <span class="status-pill status-<?php echo htmlspecialchars($status_key); ?>">
                                                        <?php echo htmlspecialchars($transaction['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($status_key === 'pending'): ?>
                                                        <div class="action-row">
                                                            <a class="action-link accept" href="owner.php?page=transactions&amp;accept_transaction=<?php echo (int) $transaction['id']; ?>" onclick="return confirm('Accept this transaction?')">Accept</a>
                                                            <a class="action-link decline" href="owner.php?page=transactions&amp;decline_transaction=<?php echo (int) $transaction['id']; ?>" onclick="return confirm('Decline this transaction?')">Decline</a>
                                                        </div>
                                                    <?php else: ?>
                                                        <span class="muted-copy">Completed</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php elseif ($page === 'products'): ?>
                    <section class="panel-card owner-inventory-entry">
                        <div class="owner-inventory-copy">
                            <p class="owner-inventory-kicker">Inventory Studio</p>
                            <h2>Add New Tradable Item</h2>
                            <p>Keep your junkshop products clean, current, and ready for users.</p>
                        </div>

                        <form class="owner-inventory-form" action="owner.php?page=products" method="POST">
                            <div class="field">
                                <label for="product-name">Item Name</label>
                                <input type="text" id="product-name" name="item_name" placeholder="Corrugated Cardboard" required>
                            </div>
                            <div class="field">
                                <label for="product-category">Category</label>
                                <input type="text" id="product-category" name="category" placeholder="Paper" required>
                            </div>
                            <div class="field">
                                <label for="product-price">Price per KG</label>
                                <div class="num-stepper-wrap">
                                    <input type="number" id="product-price" name="price_per_kg" min="0" step="0.01" placeholder="5.50" required>
                                    <div class="num-stepper-buttons" data-stepper-for="product-price">
                                        <button type="button" class="num-stepper-up" aria-label="Increase price">+</button>
                                        <button type="button" class="num-stepper-down" aria-label="Decrease price">−</button>
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" name="availability_status" value="Available">
                            <button type="submit" name="add_shop_product">Add Item</button>
                        </form>
                    </section>

                    <section class="panel-card">
                        <div class="panel-head">
                            <div>
                                <h2>Current Products</h2>
                                <p><?php echo count($owner_products); ?> products shown to users for <?php echo htmlspecialchars($owner_shop['name']); ?></p>
                            </div>
                        </div>

                        <?php if (count($owner_products) === 0): ?>
                            <p class="muted-copy">No products listed yet. Add products here so users can see what this junkshop accepts.</p>
                        <?php else: ?>
                            <div class="table-wrap owner-products-table">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>Category</th>
                                            <th>Price</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($owner_products as $product): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($product['item_name']); ?></td>
                                                <td><?php echo htmlspecialchars($product['category']); ?></td>
                                                <td>
                                                    <form class="inline-price-form" action="owner.php?page=products" method="POST">
                                                        <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                                                        <label class="sr-only" for="product-price-<?php echo (int) $product['id']; ?>">Update price for <?php echo htmlspecialchars($product['item_name']); ?></label>
                                                        <div class="num-stepper-wrap num-stepper-wrap-inline">
                                                            <input type="number" id="product-price-<?php echo (int) $product['id']; ?>" name="updated_price_per_kg" min="0" step="0.01" value="<?php echo htmlspecialchars(number_format((float) $product['price_per_kg'], 2, '.', '')); ?>" required>
                                                            <div class="num-stepper-buttons" data-stepper-for="product-price-<?php echo (int) $product['id']; ?>">
                                                                <button type="button" class="num-stepper-up" aria-label="Increase price">+</button>
                                                                <button type="button" class="num-stepper-down" aria-label="Decrease price">−</button>
                                                            </div>
                                                        </div>
                                                        <span>/kg</span>
                                                        <button type="submit" name="update_shop_product_price">Update</button>
                                                    </form>
                                                </td>
                                                <td><span class="status-pill status-<?php echo strtolower(htmlspecialchars($product['availability_status'])); ?>"><?php echo htmlspecialchars($product['availability_status']); ?></span></td>
                                                <td>
                                                    <a class="action-link decline" href="owner.php?page=products&amp;delete_product=<?php echo (int) $product['id']; ?>" onclick="return confirm('Remove this product?')">Remove</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php elseif ($page === 'sell-listings'): ?>
                    <section class="panel-card">
                        <div class="panel-head">
                            <div>
                                <h2>Waste For Sale</h2>
                                <p><?php echo count($owner_waste_listings); ?> sale listings posted by <?php echo htmlspecialchars($owner_shop['name']); ?></p>
                            </div>
                        </div>

                        <form class="profile-form" action="owner.php?page=sell-listings" method="POST">
                            <div class="form-grid">
                                <div class="field">
                                    <label for="listing-item-name">Waste Item</label>
                                    <input type="text" id="listing-item-name" name="listing_item_name" placeholder="Scrap Metal Bundle" required>
                                </div>
                                <div class="field">
                                    <label for="listing-category">Category</label>
                                    <input type="text" id="listing-category" name="listing_category" placeholder="Metal" required>
                                </div>
                                <div class="field">
                                    <label for="listing-quantity">Quantity In Kg</label>
                                    <div class="num-stepper-wrap">
                                        <input type="number" id="listing-quantity" name="listing_quantity_kg" min="0.01" step="0.01" placeholder="150.00" required>
                                        <div class="num-stepper-buttons" data-stepper-for="listing-quantity">
                                            <button type="button" class="num-stepper-up" aria-label="Increase quantity">+</button>
                                            <button type="button" class="num-stepper-down" aria-label="Decrease quantity">−</button>
                                        </div>
                                    </div>
                                </div>
                                <div class="field">
                                    <label for="listing-price">Selling Price Per Kg</label>
                                    <div class="num-stepper-wrap">
                                        <input type="number" id="listing-price" name="listing_price_per_kg" min="0" step="0.01" placeholder="18.00" required>
                                        <div class="num-stepper-buttons" data-stepper-for="listing-price">
                                            <button type="button" class="num-stepper-up" aria-label="Increase price">+</button>
                                            <button type="button" class="num-stepper-down" aria-label="Decrease price">−</button>
                                        </div>
                                    </div>
                                </div>
                                <div class="field">
                                    <label for="listing-status">Listing Status</label>
                                    <select id="listing-status" name="listing_status" required>
                                        <option value="Available">Available</option>
                                        <option value="Reserved">Reserved</option>
                                        <option value="Sold">Sold</option>
                                    </select>
                                </div>
                                <div class="field field-wide">
                                    <label for="listing-description">Description</label>
                                    <textarea id="listing-description" name="listing_description" rows="4" placeholder="Add notes about quality, pickup terms, or sorting condition."></textarea>
                                </div>
                            </div>
                            <button type="submit" name="add_owner_waste_listing">Post Waste Listing</button>
                        </form>

                        <?php if (count($owner_waste_listings) === 0): ?>
                            <p class="muted-copy">No sale listings yet. Post waste materials here when your junkshop has recyclable stock ready to sell.</p>
                        <?php else: ?>
                            <div class="table-wrap owner-products-table">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Waste Item</th>
                                            <th>Category</th>
                                            <th>Quantity</th>
                                            <th>Price</th>
                                            <th>Total Value</th>
                                            <th>Status</th>
                                            <th>Posted</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($owner_waste_listings as $listing): ?>
                                            <?php
                                            $listing_status_key = strtolower((string) $listing['listing_status']);
                                            $listing_total_value = (float) $listing['quantity_kg'] * (float) $listing['price_per_kg'];
                                            ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($listing['item_name']); ?></strong>
                                                    <?php if (!empty($listing['description'])): ?>
                                                        <small class="table-note"><?php echo htmlspecialchars($listing['description']); ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($listing['category']); ?></td>
                                                <td><?php echo number_format((float) $listing['quantity_kg'], 2); ?> kg</td>
                                                <td>₱<?php echo number_format((float) $listing['price_per_kg'], 2); ?>/kg</td>
                                                <td>₱<?php echo number_format($listing_total_value, 2); ?></td>
                                                <td><span class="status-pill status-<?php echo htmlspecialchars($listing_status_key); ?>"><?php echo htmlspecialchars($listing['listing_status']); ?></span></td>
                                                <td><?php echo htmlspecialchars(date('M d, Y', strtotime($listing['created_at']))); ?></td>
                                                <td>
                                                    <div class="action-row">
                                                        <?php if ($listing['listing_status'] !== 'Available'): ?>
                                                            <a class="action-link accept" href="owner.php?page=sell-listings&amp;waste_listing=<?php echo (int) $listing['id']; ?>&amp;listing_status=Available">Available</a>
                                                        <?php endif; ?>
                                                        <?php if ($listing['listing_status'] !== 'Reserved'): ?>
                                                            <a class="action-link accept" href="owner.php?page=sell-listings&amp;waste_listing=<?php echo (int) $listing['id']; ?>&amp;listing_status=Reserved">Reserve</a>
                                                        <?php endif; ?>
                                                        <?php if ($listing['listing_status'] !== 'Sold'): ?>
                                                            <a class="action-link accept" href="owner.php?page=sell-listings&amp;waste_listing=<?php echo (int) $listing['id']; ?>&amp;listing_status=Sold">Sold</a>
                                                        <?php endif; ?>
                                                        <a class="action-link decline" href="owner.php?page=sell-listings&amp;delete_waste_listing=<?php echo (int) $listing['id']; ?>" onclick="return confirm('Remove this waste sale listing?')">Remove</a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php else: ?>
                    <section class="panel-card">
                        <div class="panel-head">
                            <h2>Update Shop Profile</h2>
                            <p>Location changes need admin approval before appearing on the user map.</p>
                        </div>

                        <form class="profile-form" action="owner.php?page=shop-profile" method="POST">
                            <div class="form-grid">
                                <div class="field">
                                    <label for="shop-name">Junkshop Name</label>
                                    <input type="text" id="shop-name" name="shop_name" value="<?php echo htmlspecialchars($owner_shop['name']); ?>" required>
                                </div>
                                <div class="field">
                                    <label for="shop-phone">Phone Number</label>
                                    <input type="text" id="shop-phone" name="shop_phone" value="<?php echo htmlspecialchars($owner_shop['phone']); ?>" required>
                                </div>
                                <div class="field field-wide">
                                    <label for="shop-address">Address</label>
                                    <input type="text" id="shop-address" name="shop_address" value="<?php echo htmlspecialchars($owner_shop['address']); ?>" required>
                                </div>
                                <div class="field">
                                    <label for="shop-hours">Operating Hours</label>
                                    <input type="text" id="shop-hours" name="shop_hours" value="<?php echo htmlspecialchars($owner_shop['hours']); ?>" required>
                                </div>
                                <div class="field">
                                    <label for="shop-status">Status</label>
                                    <select id="shop-status" name="shop_status" required>
                                        <?php
                                        $status_options = ['Open', 'Closed'];
                                        foreach ($status_options as $status_option):
                                        ?>
                                            <option value="<?php echo htmlspecialchars($status_option); ?>" <?php echo $owner_shop['status'] === $status_option ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($status_option); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="field">
                                    <label for="shop-lat">Latitude</label>
                                    <input type="number" id="shop-lat" name="shop_lat" value="<?php echo htmlspecialchars($owner_shop['lat']); ?>" step="0.0000001" required>
                                </div>
                                <div class="field">
                                    <label for="shop-lng">Longitude</label>
                                    <input type="number" id="shop-lng" name="shop_lng" value="<?php echo htmlspecialchars($owner_shop['lng']); ?>" step="0.0000001" required>
                                </div>
                            </div>

                            <button type="submit" name="update_shop_profile">Save Shop Changes</button>
                        </form>
                    </section>
                <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>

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
