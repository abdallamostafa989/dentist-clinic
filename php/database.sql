-- قاعدة بيانات عيادة الأسنان — نسخة PHP/MySQL
-- الاستيراد: phpMyAdmin > Import > اختار الملف ده (أو من سطر الأوامر: mysql -u root -p < database.sql)

CREATE DATABASE IF NOT EXISTS `dentist_clinic` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `dentist_clinic`;

CREATE TABLE IF NOT EXISTS `settings` (
  `skey`   VARCHAR(64) NOT NULL,
  `svalue` TEXT NULL,
  PRIMARY KEY (`skey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `services` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `name`        VARCHAR(120) NOT NULL,
  `price`       DECIMAL(10,2) NOT NULL DEFAULT 0,
  `duration`    INT NOT NULL DEFAULT 30,
  `description` TEXT NULL,
  `active`      TINYINT(1) NOT NULL DEFAULT 1,
  `sort`        INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hours` (
  `day`        TINYINT NOT NULL,
  `is_open`    TINYINT(1) NOT NULL DEFAULT 1,
  `open_time`  TIME NOT NULL DEFAULT '10:00:00',
  `close_time` TIME NOT NULL DEFAULT '18:00:00',
  PRIMARY KEY (`day`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `closed_dates` (
  `d` DATE NOT NULL,
  PRIMARY KEY (`d`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `appointments` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `code`       VARCHAR(20) NULL UNIQUE,
  `name`       VARCHAR(120) NOT NULL,
  `phone`      VARCHAR(20) NOT NULL,
  `service_id` INT NULL,
  `appt_date`  DATE NOT NULL,
  `appt_time`  TIME NOT NULL,
  `duration`   INT NOT NULL DEFAULT 30,
  `notes`      TEXT NULL,
  `status`     ENUM('pending','confirmed','done','cancelled','noshow') NOT NULL DEFAULT 'pending',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_date` (`appt_date`),
  KEY `idx_phone` (`phone`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admins` (
  `id`            INT AUTO_INCREMENT PRIMARY KEY,
  `username`      VARCHAR(60) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `name`          VARCHAR(120) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- بيانات البداية ----------
INSERT INTO `settings` (`skey`, `svalue`) VALUES
  ('clinic_name', 'مثال للأسنان'),
  ('tagline', 'أسنان صحية وابتسامة تفرق'),
  ('doctor_name', 'د. أحمد سامي'),
  ('doctor_title', 'أخصائي طب وتجميل الأسنان'),
  ('phone', '0100 000 0000'),
  ('whatsapp', '201000000000'),
  ('email', 'info@smilecare.clinic'),
  ('address', '١٢ شارع ٩، المعادي، القاهرة'),
  ('currency', 'ج.م'),
  ('slot_minutes', '30')
ON DUPLICATE KEY UPDATE `svalue` = VALUES(`svalue`);

INSERT INTO `services` (`name`, `price`, `duration`, `description`, `active`, `sort`) VALUES
  ('كشف', 150, 30, 'فحص وتشخيص شامل للأسنان مع خطة علاج واضحة.', 1, 1),
  ('متابعة', 100, 30, 'متابعة بعد الجلسة والاطمئنان على النتيجة.', 1, 2);

INSERT INTO `hours` (`day`, `is_open`, `open_time`, `close_time`) VALUES
  (0, 1, '10:00:00', '18:00:00'),
  (1, 1, '10:00:00', '18:00:00'),
  (2, 1, '10:00:00', '18:00:00'),
  (3, 1, '10:00:00', '18:00:00'),
  (4, 1, '10:00:00', '18:00:00'),
  (5, 0, '10:00:00', '18:00:00'),
  (6, 1, '12:00:00', '20:00:00')
ON DUPLICATE KEY UPDATE `is_open` = VALUES(`is_open`);
