<?php
require_once __DIR__ . '/../includes/auth_session.php';
eco_start_session('owner');
include __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/mailer.php';

$role_column_check = $conn->query("SHOW COLUMNS FROM users LIKE 'role'");
if ($role_column_check && $role_column_check->num_rows > 0) {
    $role_column = $role_column_check->fetch_assoc();
    if (stripos($role_column['Type'], "'owner'") === false) {
        $conn->query("ALTER TABLE users MODIFY role ENUM('user', 'admin', 'owner') NOT NULL DEFAULT 'user'");
    }
}

$conn->query("
    CREATE TABLE IF NOT EXISTS owner_accounts (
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
    )
");

$owner_account_approval_check = $conn->query("SHOW COLUMNS FROM owner_accounts LIKE 'approval_status'");
if ($owner_account_approval_check && $owner_account_approval_check->num_rows === 0) {
    $conn->query("ALTER TABLE owner_accounts ADD approval_status VARCHAR(40) NOT NULL DEFAULT 'Pending' AFTER email");
}

$owner_account_password_check = $conn->query("SHOW COLUMNS FROM owner_accounts LIKE 'signup_password'");
if ($owner_account_password_check && $owner_account_password_check->num_rows === 0) {
    $conn->query("ALTER TABLE owner_accounts ADD signup_password VARCHAR(255) DEFAULT '' AFTER email");
}

$conn->query("
    CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        recipient_role VARCHAR(40) NOT NULL,
        recipient_user_id INT DEFAULT NULL,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        link VARCHAR(255) DEFAULT '',
        is_read TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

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

$error = '';

if (isset($_POST['signup'])) {
    $fullname = isset($_POST['fullname']) ? trim($_POST['fullname']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $shop_name = isset($_POST['shop_name']) ? trim($_POST['shop_name']) : '';
    $shop_address = isset($_POST['shop_address']) ? trim($_POST['shop_address']) : '';
    $shop_phone = isset($_POST['shop_phone']) ? trim($_POST['shop_phone']) : '';
    $shop_hours = isset($_POST['shop_hours']) ? trim($_POST['shop_hours']) : '';
    $shop_status = isset($_POST['shop_status']) ? trim($_POST['shop_status']) : 'Open';
    $shop_lat = isset($_POST['shop_lat']) ? (float) $_POST['shop_lat'] : 0;
    $shop_lng = isset($_POST['shop_lng']) ? (float) $_POST['shop_lng'] : 0;
    $business_permit_no = isset($_POST['business_permit_no']) ? trim($_POST['business_permit_no']) : '';
    $valid_id_type = isset($_POST['valid_id_type']) ? trim($_POST['valid_id_type']) : '';
    $valid_id_no = isset($_POST['valid_id_no']) ? trim($_POST['valid_id_no']) : '';
    $registration_no = isset($_POST['registration_no']) ? trim($_POST['registration_no']) : '';

    $safe_fullname = $conn->real_escape_string($fullname);
    $safe_email = $conn->real_escape_string($email);
    $safe_shop_name = $conn->real_escape_string($shop_name);
    $safe_shop_address = $conn->real_escape_string($shop_address);
    $safe_shop_phone = $conn->real_escape_string($shop_phone);
    $safe_shop_hours = $conn->real_escape_string($shop_hours);
    $safe_shop_status = $conn->real_escape_string($shop_status);
    $safe_signup_password = $conn->real_escape_string($password);
    $safe_business_permit_no = $conn->real_escape_string($business_permit_no);
    $safe_valid_id_type = $conn->real_escape_string($valid_id_type);
    $safe_valid_id_no = $conn->real_escape_string($valid_id_no);
    $safe_registration_no = $conn->real_escape_string($registration_no);
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    $check_email = $conn->query("SELECT id FROM users WHERE email='$safe_email' LIMIT 1");

    if ($fullname === '' || $email === '' || $password === '' || $shop_name === '' || $shop_address === '' || $shop_phone === '' || $shop_hours === '') {
        $error = 'Please complete all required owner and junkshop fields.';
    } elseif ($business_permit_no === '' || $valid_id_type === '' || $valid_id_no === '' || $registration_no === '') {
        $error = 'Please complete all required owner credential fields.';
    } elseif ($shop_lat == 0.0 && $shop_lng == 0.0) {
        $error = 'Please pin your junkshop location on the map.';
    } elseif ($check_email && $check_email->num_rows > 0) {
        $error = 'Email is already registered!';
    } else {
        $conn->begin_transaction();

        $user_sql = "INSERT INTO users (fullname, email, password, role, email_verified) VALUES ('$safe_fullname', '$safe_email', '$hashed_password', 'owner', 1)";

        if ($conn->query($user_sql)) {
            $owner_user_id = (int) $conn->insert_id;

            $shop_saved = $conn->query("
                INSERT INTO junk_shops (
                    owner_user_id, name, address, phone, hours, status, approval_status,
                    business_permit_no, valid_id_type, valid_id_no, registration_no,
                    lat, lng
                )
                VALUES (
                    $owner_user_id, '$safe_shop_name', '$safe_shop_address', '$safe_shop_phone',
                    '$safe_shop_hours', '$safe_shop_status', 'Pending',
                    '$safe_business_permit_no', '$safe_valid_id_type', '$safe_valid_id_no', '$safe_registration_no',
                    $shop_lat, $shop_lng
                )
            ");

            $shop_id = $shop_saved ? (int) $conn->insert_id : 0;
            $owner_saved = false;

            if ($shop_saved && $shop_id > 0) {
                $owner_saved = $conn->query("
                    INSERT INTO owner_accounts (user_id, shop_id, fullname, email, signup_password, approval_status)
                    VALUES ($owner_user_id, $shop_id, '$safe_fullname', '$safe_email', '$safe_signup_password', 'Pending')
                ");
            }

            if ($shop_saved && $owner_saved) {
                $notification_title = $conn->real_escape_string('New owner account pending');
                $notification_message = $conn->real_escape_string($fullname . ' registered ' . $shop_name . ' and is waiting for admin approval.');
                $notification_link = $conn->real_escape_string('admin.php?page=owner-users');

                $conn->query("
                    INSERT INTO notifications (recipient_role, recipient_user_id, title, message, link)
                    VALUES ('admin', NULL, '$notification_title', '$notification_message', '$notification_link')
                ");

                eco_send_notification_email(
                    $conn,
                    'admin',
                    null,
                    'New owner account pending',
                    $fullname . ' registered ' . $shop_name . ' and is waiting for admin approval.',
                    'pages/admin.php?page=owner-users'
                );

                $conn->commit();

                session_regenerate_id(true);
                $_SESSION['id'] = $owner_user_id;
                $_SESSION['fullname'] = $fullname;
                $_SESSION['email'] = $email;
                $_SESSION['role'] = 'owner';
                $_SESSION['owner_flash_success'] = 'Account created successfully. Your profile is pending admin approval.';

                header('Location: /eco/pages/owner.php?page=dashboard');
                exit();
            }
        }

        $conn->rollback();
        $error = 'Something went wrong. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EcoTrade - Junkshop Owner Sign Up</title>
    <link rel="stylesheet" href="../assets/css/auth-style.css">
    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
        crossorigin=""
    >
</head>
<body>

<div class="auth-container auth-container-user">
    <div class="glass-card user-auth-card owner-auth-card">
        <div class="user-auth-shell">
            <section class="user-auth-intro owner-auth-intro">
                <p class="auth-badge">Owner Portal</p>
                <p class="user-auth-kicker">Get Started</p>
                <h2>Create Your Owner Account</h2>
                <p class="auth-subtitle">Register your junkshop and start managing shop information and customer transactions directly inside EcoTrade.</p>

                <div class="user-auth-points">
                    <div class="user-auth-point owner-auth-point">
                        <strong>One Account, One Shop</strong>
                        <span>Create your owner login together with your junkshop profile.</span>
                    </div>
                    <div class="user-auth-point owner-auth-point">
                        <strong>Live Availability</strong>
                        <span>Control the status, hours, and contact details users see.</span>
                    </div>
                    <div class="user-auth-point owner-auth-point">
                        <strong>Pickup Decisions</strong>
                        <span>Review each incoming transaction and respond from your dashboard.</span>
                    </div>
                </div>
            </section>

            <section class="user-auth-form-panel owner-auth-form-panel">
                <div class="user-auth-form-head">
                    <h3>Open your owner account</h3>
                    <p>Use the form below to register your account and junkshop.</p>
                </div>

                <?php if (!empty($error)): ?>
                    <p class="error-msg"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>

                <form action="owner-signup.php" method="POST">
                    <div class="form-group">
                        <label for="owner-signup-fullname">Full Name</label>
                        <input type="text" id="owner-signup-fullname" name="fullname" placeholder="Juan Dela Cruz" required>
                    </div>

                    <div class="form-group">
                        <label for="owner-signup-email">Owner Email Address</label>
                        <input type="email" id="owner-signup-email" name="email" placeholder="owner@example.com" required>
                    </div>

                    <div class="form-group">
                        <label for="owner-signup-password">Password</label>
                        <input type="password" id="owner-signup-password" name="password" placeholder="Create a secure password" required>
                    </div>

                    <div class="form-group">
                        <label for="owner-signup-business-permit">Business Permit Number</label>
                        <input type="text" id="owner-signup-business-permit" name="business_permit_no" placeholder="Mayor's permit or local business permit no." required>
                    </div>

                    <div class="form-group">
                        <label for="owner-signup-valid-id-type">Valid ID Type</label>
                        <select id="owner-signup-valid-id-type" name="valid_id_type" required>
                            <option value="">Select valid ID</option>
                            <option value="National ID">National ID</option>
                            <option value="Driver's License">Driver's License</option>
                            <option value="Passport">Passport</option>
                            <option value="UMID">UMID</option>
                            <option value="Voter's ID">Voter's ID</option>
                            <option value="Other Government ID">Other Government ID</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="owner-signup-valid-id-no">Valid ID Number</label>
                        <input type="text" id="owner-signup-valid-id-no" name="valid_id_no" placeholder="ID number for verification" required>
                    </div>

                    <div class="form-group">
                        <label for="owner-signup-registration-no">DTI / SEC Registration Number</label>
                        <input type="text" id="owner-signup-registration-no" name="registration_no" placeholder="Business registration number" required>
                    </div>

                    <div class="form-group">
                        <label for="owner-signup-shop-name">Junkshop Name</label>
                        <input type="text" id="owner-signup-shop-name" name="shop_name" placeholder="Green Recycle Hub" required>
                    </div>

                    <div class="form-group">
                        <label for="owner-signup-shop-address">Shop Address</label>
                        <input type="text" id="owner-signup-shop-address" name="shop_address" placeholder="Buhangin, Davao City" required>
                    </div>

                    <div class="form-group">
                        <div class="auth-map-panel" id="owner-signup-map-panel">
                            <div class="auth-map-panel-head">
                                <div>
                                    <label>Pin Junkshop Location</label>
                                    <p class="map-helper-copy" id="owner-signup-map-status">Click the map to pin the exact junkshop location for admin approval.</p>
                                </div>
                                <button type="button" class="map-expand-toggle" id="owner-signup-map-expand-toggle" aria-expanded="false">View Map</button>
                            </div>
                            <div id="owner-signup-map" class="auth-map-box" aria-label="Pin junkshop location map"></div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="owner-signup-shop-phone">Phone Number</label>
                        <input type="text" id="owner-signup-shop-phone" name="shop_phone" placeholder="+63 912 345 6789" required>
                    </div>

                    <div class="form-group">
                        <label for="owner-signup-shop-hours">Operating Hours</label>
                        <input type="text" id="owner-signup-shop-hours" name="shop_hours" list="owner-signup-hours-options" placeholder="Mon-Sat, 8:00 AM - 6:00 PM" required>
                        <datalist id="owner-signup-hours-options">
                            <option value="Mon-Sat, 8:00 AM - 5:00 PM">
                            <option value="Mon-Sat, 8:00 AM - 6:00 PM">
                            <option value="Mon-Fri, 8:00 AM - 5:00 PM">
                            <option value="Mon-Fri, 9:00 AM - 6:00 PM">
                            <option value="Daily, 8:00 AM - 5:00 PM">
                            <option value="Daily, 8:00 AM - 6:00 PM">
                            <option value="24 Hours">
                        </datalist>
                    </div>

                    <div class="form-group">
                        <label for="owner-signup-shop-status">Shop Status</label>
                        <select id="owner-signup-shop-status" name="shop_status" required>
                            <option value="Open">Open</option>
                            <option value="Closed">Closed</option>
                            <option value="Closes 6PM">Closes 6PM</option>
                        </select>
                    </div>

                    <input type="hidden" id="owner-signup-shop-lat" name="shop_lat" required>
                    <input type="hidden" id="owner-signup-shop-lng" name="shop_lng" required>

                    <button type="submit" name="signup">Create Owner Account</button>
                </form>

                <div class="auth-footer">
                    <p>Already have an owner account? <a href="owner-login.php">Log In</a></p>
                </div>
            </section>
        </div>
    </div>
</div>

<script
    src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
    crossorigin=""
></script>
<script>
    (function () {
        const mapElement = document.getElementById('owner-signup-map');
        const latInput = document.getElementById('owner-signup-shop-lat');
        const lngInput = document.getElementById('owner-signup-shop-lng');
        const addressInput = document.getElementById('owner-signup-shop-address');
        const status = document.getElementById('owner-signup-map-status');
        const form = document.querySelector('form[action="owner-signup.php"]');
        const mapPanel = document.getElementById('owner-signup-map-panel');
        const expandToggle = document.getElementById('owner-signup-map-expand-toggle');

        if (!mapElement || !latInput || !lngInput || typeof L === 'undefined') return;

        const defaultCenter = [7.0731, 125.6128];
        const map = L.map(mapElement, {
            zoomControl: true,
            scrollWheelZoom: false
        }).setView(defaultCenter, 13);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        if (expandToggle && mapPanel) {
            // `.glass-card` uses backdrop-filter, which (like `transform`)
            // creates a new containing block for `position: fixed`
            // descendants — so a fixed-position panel inside it would only
            // ever fill the card, not the real viewport. Move the panel to
            // be a direct child of <body> while expanded so it truly goes
            // fullscreen, and put it back in place afterwards.
            const mapPanelPlaceholder = document.createComment('owner-signup-map-panel-slot');
            mapPanel.parentNode.insertBefore(mapPanelPlaceholder, mapPanel);

            const setExpanded = (expanded) => {
                if (expanded) {
                    document.body.appendChild(mapPanel);
                } else if (mapPanelPlaceholder.parentNode) {
                    mapPanelPlaceholder.parentNode.insertBefore(mapPanel, mapPanelPlaceholder);
                }
                mapPanel.classList.toggle('map-expanded', expanded);
                expandToggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
                expandToggle.textContent = expanded ? '✕ Close Map' : 'View Map';
                document.body.classList.toggle('auth-map-focus-open', expanded);
                window.setTimeout(() => {
                    map.invalidateSize();
                    if (marker) map.setView(marker.getLatLng(), map.getZoom(), { animate: true });
                }, 200);
            };

            expandToggle.addEventListener('click', () => {
                setExpanded(!mapPanel.classList.contains('map-expanded'));
            });
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && mapPanel.classList.contains('map-expanded')) {
                    setExpanded(false);
                }
            });
        }

        let marker = null;
        let addressLookupRequest = 0;

        function setStatus(message, state) {
            if (!status) return;
            status.textContent = message;
            if (state) {
                status.dataset.state = state;
            } else {
                delete status.dataset.state;
            }
        }

        function formatReverseAddress(result) {
            if (!result || typeof result !== 'object') {
                return '';
            }

            if (typeof result.display_name === 'string' && result.display_name.trim() !== '') {
                return result.display_name.trim();
            }

            return '';
        }

        async function fillAddressFromPin(lat, lng) {
            if (!addressInput) return;

            const requestId = ++addressLookupRequest;
            setStatus('Pinned location selected. Looking up the shop address...', 'loading');

            try {
                const query = new URLSearchParams({
                    format: 'jsonv2',
                    lat: String(lat),
                    lon: String(lng),
                    zoom: '18',
                    addressdetails: '1'
                });
                const response = await fetch(`https://nominatim.openstreetmap.org/reverse?${query.toString()}`, {
                    headers: {
                        'Accept': 'application/json',
                        'Accept-Language': 'en'
                    }
                });

                if (!response.ok) {
                    throw new Error('Address lookup failed');
                }

                const result = await response.json();
                const address = formatReverseAddress(result);

                if (requestId !== addressLookupRequest) {
                    return;
                }

                if (address !== '') {
                    addressInput.value = address;
                    setStatus(`Pinned at ${lat.toFixed(5)}, ${lng.toFixed(5)}. Shop address was filled automatically.`, 'success');
                    return;
                }

                setStatus('Pinned location selected, but no address was found. Please type the shop address manually.', 'error');
            } catch (error) {
                if (requestId !== addressLookupRequest) {
                    return;
                }

                setStatus('Pinned location selected, but the address could not be loaded. Please type the shop address manually.', 'error');
            }
        }

        function setPin(latlng) {
            const lat = Number(latlng.lat);
            const lng = Number(latlng.lng);

            if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
                return;
            }

            latInput.value = lat.toFixed(7);
            lngInput.value = lng.toFixed(7);

            if (!marker) {
                marker = L.marker([lat, lng], { draggable: true }).addTo(map);
                marker.on('dragend', function () {
                    setPin(marker.getLatLng());
                });
            } else {
                marker.setLatLng([lat, lng]);
            }

            marker.bindPopup('Pinned junkshop location').openPopup();
            fillAddressFromPin(lat, lng);
        }

        map.on('click', function (event) {
            setPin(event.latlng);
        });

        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function (position) {
                const current = [position.coords.latitude, position.coords.longitude];
                map.setView(current, 15);
                if (status) {
                    status.textContent = 'Click the map, or drag the pin after selecting, to set the exact junkshop location.';
                }
            });
        }

        if (form) {
            form.addEventListener('submit', function (event) {
                if (!latInput.value || !lngInput.value) {
                    event.preventDefault();
                    if (status) {
                        status.textContent = 'Please click the map to pin your junkshop location before creating the account.';
                        status.dataset.state = 'error';
                    }
                    mapElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        }
    })();
</script>
</body>
</html>
