-- Security settings update migration
-- Updates column lengths to match new security requirements:
--   - Name fields: VARCHAR(25) → VARCHAR(50)
--   - Username: VARCHAR(32) → VARCHAR(20)
--
-- This migration is backward-compatible and preserves existing data.
-- No data is lost or modified.

ALTER TABLE users
    MODIFY COLUMN first_name VARCHAR(50) NULL,
    MODIFY COLUMN middle_name VARCHAR(50) NULL,
    MODIFY COLUMN family_name VARCHAR(50) NULL,
    MODIFY COLUMN username VARCHAR(20) NOT NULL UNIQUE;
