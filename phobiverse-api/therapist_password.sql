ALTER TABLE therapists
    ADD COLUMN password_hash VARCHAR(255) NULL AFTER pin_hash;

UPDATE therapists
SET password_hash = pin_hash
WHERE password_hash IS NULL;

ALTER TABLE therapists
    MODIFY password_hash VARCHAR(255) NOT NULL;
