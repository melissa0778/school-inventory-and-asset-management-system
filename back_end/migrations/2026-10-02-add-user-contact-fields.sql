-- Run once against school_inventory_db before using setup.php or register.php.
-- Existing accounts retain NULL contact values.
ALTER TABLE users
    ADD COLUMN email VARCHAR(254) NULL AFTER username,
    ADD COLUMN phone VARCHAR(30) NULL AFTER email,
    ADD UNIQUE KEY users_email_unique (email);
