-- Runs once, when the MySQL volume is first created.
-- Feature tests use their own database so they never wipe your dev data.
CREATE DATABASE IF NOT EXISTS clinicq_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON clinicq_test.* TO 'clinicq'@'%';
FLUSH PRIVILEGES;
