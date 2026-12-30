-- Run once against existing databases. Fresh installs already include this column in sheme.sql.
ALTER TABLE users
    ADD COLUMN profile_image VARCHAR(255) DEFAULT NULL AFTER status;
