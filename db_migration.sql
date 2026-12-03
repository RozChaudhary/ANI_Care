-- ANI Care authorization system migration
-- Renames the "citizen" role to "reporter" and adds provider profile storage.

ALTER TABLE users
    MODIFY role ENUM('reporter','provider') NOT NULL;

UPDATE users SET role = 'reporter'
    WHERE role = 'citizen' OR role = '' OR role IS NULL;

CREATE TABLE IF NOT EXISTS provider_profiles (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    user_id           INT NOT NULL,
    organization_name VARCHAR(150) NOT NULL,
    provider_role     ENUM('vet','shelter','rescue','other') NOT NULL,
    animal_type       VARCHAR(100) NOT NULL,
    service_area      VARCHAR(150) NOT NULL,
    emergency_support ENUM('yes','no') NOT NULL,
    contact           VARCHAR(50) NOT NULL,
    transportation    ENUM('available','not_available') NOT NULL,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_provider_user (user_id),
    CONSTRAINT fk_provider_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;