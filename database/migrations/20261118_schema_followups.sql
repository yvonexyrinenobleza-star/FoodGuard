-- Backward-compatible follow-ups for the official fixed security settings.
-- Preflight before applying:
--   SELECT COUNT(*) FROM users
--   WHERE CHAR_LENGTH(CONCAT_WS(' ', first_name, NULLIF(middle_name, ''),
--         family_name, NULLIF(name_extension, ''))) > 160;
--   SELECT index_name, non_unique, GROUP_CONCAT(column_name ORDER BY seq_in_index)
--   FROM information_schema.statistics
--   WHERE table_schema = DATABASE() AND table_name = 'users'
--     AND index_name IN ('username', 'username_2')
--   GROUP BY index_name, non_unique;
-- Apply only after confirming the username unique index remains in place.

USE foodguard_db;

ALTER TABLE users
    MODIFY COLUMN full_name VARCHAR(160) NOT NULL;

SET @has_primary_username_unique := (
    SELECT COUNT(*) = 1
    FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'users'
      AND index_name = 'username'
      AND non_unique = 0
      AND seq_in_index = 1
      AND column_name = 'username'
);

SET @has_redundant_username_unique := (
    SELECT COUNT(*) = 1
    FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'users'
      AND index_name = 'username_2'
      AND non_unique = 0
      AND seq_in_index = 1
      AND column_name = 'username'
);

SET @remove_redundant_index := IF(
    @has_primary_username_unique AND @has_redundant_username_unique,
    'ALTER TABLE users DROP INDEX `username_2`',
    'SELECT ''No duplicate username index removed; verify schema preconditions'' AS migration_note'
);
PREPARE remove_redundant_index_stmt FROM @remove_redundant_index;
EXECUTE remove_redundant_index_stmt;
DEALLOCATE PREPARE remove_redundant_index_stmt;
