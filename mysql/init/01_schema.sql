CREATE DATABASE IF NOT EXISTS `Sport_organization`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `Sport_organization`;

CREATE TABLE IF NOT EXISTS `Coachs` (
  `coach_id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(255) NOT NULL,
  `specialization` VARCHAR(255),
  `adrres` VARCHAR(255)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `students` (
  `student_id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(255),
  `date_of_birth` DATE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `Session` (
  `session_id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `coach_id` INT NOT NULL,
  `date_of_session` DATE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


ALTER TABLE `Session`
  ADD CONSTRAINT `fk_session_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`),
  ADD CONSTRAINT `fk_session_coach`   FOREIGN KEY (`coach_id`)   REFERENCES `Coachs` (`coach_id`);

CREATE INDEX `idx_session_student` ON `Session` (`student_id`);
CREATE INDEX `idx_session_coach`   ON `Session` (`coach_id`);

-- Тестове оновлення тренера (спрацює, якщо запис з coach_id = 1 вже є)
START TRANSACTION;
UPDATE `Coachs`
SET `specialization` = 'Реабілітація та ЛФК',
    `adrres` = 'вул. Спортивна, 10'
WHERE `coach_id` = 1;
COMMIT;