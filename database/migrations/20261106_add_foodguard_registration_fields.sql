ALTER TABLE users
    ADD COLUMN user_category ENUM('Consumer','Food Vendor','Food Handler') NULL AFTER password_hash,
    ADD COLUMN mobile_number CHAR(11) NULL AFTER user_category,
    ADD COLUMN food_establishment_name VARCHAR(100) NULL AFTER mobile_number,
    ADD COLUMN allergies_ciphertext BLOB NULL AFTER food_establishment_name,
    ADD COLUMN allergies_iv BINARY(12) NULL AFTER allergies_ciphertext,
    ADD COLUMN allergies_tag BINARY(16) NULL AFTER allergies_iv;
