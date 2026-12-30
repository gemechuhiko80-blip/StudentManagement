-- Run once against existing databases.
ALTER TABLE users
    ADD COLUMN last_seen_at DATETIME DEFAULT NULL AFTER must_change_password;
