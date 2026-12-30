-- Run once against existing databases. Fresh installs already include this column in sheme.sql.
ALTER TABLE grades
    ADD COLUMN semester VARCHAR(80) DEFAULT NULL AFTER letter;
