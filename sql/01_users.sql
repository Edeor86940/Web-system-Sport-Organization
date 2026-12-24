docker exec -i db-db-1 mysql -uroot -prootsecret <<'EOF'
CREATE DATABASE IF NOT EXISTS `Sport_organization`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `Sport_organization`;

CREATE ROLE IF NOT EXISTS 'guest_ro', 'student_ro', 'admin_rw';


GRANT SELECT ON `Sport_organization`.* TO 'guest_ro';
GRANT SELECT ON `Sport_organization`.* TO 'student_ro';


CREATE TABLE IF NOT EXISTS `users` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `login`         VARCHAR(64)  NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role`          ENUM('guest', 'student', 'admin') NOT NULL DEFAULT 'student',
  `email`         VARCHAR(100) NULL,
  `secret_note`   VARCHAR(200) NULL,
  `balance`       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`login`, `password_hash`, `role`, `email`, `secret_note`, `balance`) VALUES
('admin',   '$2y$12$hD9grNRtOxmYwz5RUeqv8unuXeeFjnE1f6emZ2/jDj3zGIBpQWcSm',   'admin',   'admin@sport.local',   'Повний доступ до керування', 0.00),
('student', '$2y$12$KS0g/1w2poRZoktMGWDUbuHgyjUnTpHOgnCT714zR27GobJutNJrm', 'student', 'student@sport.local', 'Особиста нотатка студента', 150.00),
('guest',   '$2y$12$Bu7vhaj1lCIZyfwV9J5RKOHo1ihZAXm9IF9YbtNcfNioiXVyCEuqm',   'guest',   'guest@sport.local',   NULL, 0.00)
ON DUPLICATE KEY UPDATE
  `password_hash` = VALUES(`password_hash`),
  `role`          = VALUES(`role`),
  `email`         = VALUES(`email`),
  `secret_note`   = VALUES(`secret_note`),
  `balance`       = VALUES(`balance`);


GRANT SELECT, INSERT, UPDATE, DELETE ON `Sport_organization`.* TO 'admin_rw';

CREATE ROLE IF NOT EXISTS 'app_rw', 'reporting_ro';
GRANT SELECT, INSERT, UPDATE, DELETE ON `Sport_organization`.* TO 'app_rw';
GRANT SELECT ON `Sport_organization`.* TO 'reporting_ro';

CREATE USER IF NOT EXISTS 'guest_user'@'%' IDENTIFIED BY 'Guest#Pass2026'
  FAILED_LOGIN_ATTEMPTS 5 PASSWORD_LOCK_TIME 1;
GRANT 'guest_ro' TO 'guest_user'@'%';
SET DEFAULT ROLE 'guest_ro' TO 'guest_user'@'%';

CREATE USER IF NOT EXISTS 'student_user'@'%' IDENTIFIED BY 'Student#Pass2026'
  FAILED_LOGIN_ATTEMPTS 5 PASSWORD_LOCK_TIME 1;
GRANT 'student_ro' TO 'student_user'@'%';
SET DEFAULT ROLE 'student_ro' TO 'student_user'@'%';

CREATE USER IF NOT EXISTS 'admin_user'@'%' IDENTIFIED BY 'Admin#Pass2026'
  FAILED_LOGIN_ATTEMPTS 3 PASSWORD_LOCK_TIME 1
  PASSWORD EXPIRE INTERVAL 90 DAY;
GRANT 'admin_rw' TO 'admin_user'@'%';
SET DEFAULT ROLE 'admin_rw' TO 'admin_user'@'%';

CREATE USER IF NOT EXISTS 'app_user'@'%' IDENTIFIED BY 'App#Pass2026'
  FAILED_LOGIN_ATTEMPTS 3 PASSWORD_LOCK_TIME 1;
GRANT 'app_rw' TO 'app_user'@'%';
SET DEFAULT ROLE 'app_rw' TO 'app_user'@'%';

CREATE USER IF NOT EXISTS 'report_user'@'%' IDENTIFIED BY 'Report#Pass2026'
  PASSWORD EXPIRE INTERVAL 90 DAY;
GRANT 'reporting_ro' TO 'report_user'@'%';
SET DEFAULT ROLE 'reporting_ro' TO 'report_user'@'%';

CREATE USER IF NOT EXISTS 'backup_user'@'%' IDENTIFIED BY 'Backup#Pass2026';
GRANT SELECT, SHOW VIEW, TRIGGER, EVENT ON `Sport_organization`.* TO 'backup_user'@'%';
GRANT SHOW_ROUTINE, RELOAD, PROCESS, REPLICATION CLIENT ON *.* TO 'backup_user'@'%';

CREATE USER IF NOT EXISTS 'repl'@'%' IDENTIFIED BY 'Repl#Pass2026';
GRANT REPLICATION SLAVE ON *.* TO 'repl'@'%';

FLUSH PRIVILEGES;