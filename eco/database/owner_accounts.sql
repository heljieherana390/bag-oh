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
);

ALTER TABLE owner_accounts
    ADD COLUMN IF NOT EXISTS approval_status VARCHAR(40) NOT NULL DEFAULT 'Pending' AFTER email;

ALTER TABLE owner_accounts
    ADD COLUMN IF NOT EXISTS signup_password VARCHAR(255) DEFAULT '' AFTER email;

ALTER TABLE junk_shops
    ADD COLUMN IF NOT EXISTS owner_user_id INT DEFAULT NULL AFTER id;
