-- ================================================================
--  LUXE MOTORS — SAFE UPGRADE  (previous luxe_motors.sql  ->  version 3)
--
--  For people who already imported the previous luxe_motors.sql and want to keep
--  their data (customers, bookings, reviews, sales...).
--
--  What it does:   ONLY ADDS things and repairs a few photo links.
--  What it never does:  it never removes or overwrites anything, and it
--                       does not touch customers, test drives, reviews or sales.
--  It can be run more than once: each step checks first.
--
--  HOW:  phpMyAdmin -> select the database luxe_motors -> Import -> this file -> Go.
--  (If you have no luxe_motors database yet, import database/luxe_motors.sql instead.)
-- ================================================================

USE `luxe_motors`;

-- 1. Cars can now be "deleted" safely (hidden, not erased): new column deleted_at
SET @q = (SELECT IF(COUNT(*) = 0,
    'ALTER TABLE `cars` ADD COLUMN `deleted_at` DATETIME NULL DEFAULT NULL',
    'SELECT ''cars.deleted_at already exists'' AS info')
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cars' AND COLUMN_NAME = 'deleted_at');
PREPARE step FROM @q; EXECUTE step; DEALLOCATE PREPARE step;

-- 2. Faster lookups (each index is created only if it is missing)
SET @q = (SELECT IF(COUNT(*) = 0, 'CREATE INDEX `idx_cars_deleted` ON `cars` (`deleted_at`)', 'SELECT ''index idx_cars_deleted exists'' AS info')
  FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cars' AND INDEX_NAME = 'idx_cars_deleted');
PREPARE step FROM @q; EXECUTE step; DEALLOCATE PREPARE step;

SET @q = (SELECT IF(COUNT(*) = 0, 'CREATE INDEX `idx_td_slot` ON `test_drives` (`car_id`, `drive_date`, `time_slot`)', 'SELECT ''index idx_td_slot exists'' AS info')
  FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'test_drives' AND INDEX_NAME = 'idx_td_slot');
PREPARE step FROM @q; EXECUTE step; DEALLOCATE PREPARE step;

SET @q = (SELECT IF(COUNT(*) = 0, 'CREATE INDEX `idx_reviews_status` ON `reviews` (`status`)', 'SELECT ''index idx_reviews_status exists'' AS info')
  FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reviews' AND INDEX_NAME = 'idx_reviews_status');
PREPARE step FROM @q; EXECUTE step; DEALLOCATE PREPARE step;

-- 3. Texts that the admin can change (Admin -> Website Content)
CREATE TABLE IF NOT EXISTS `settings` (
  `skey`       VARCHAR(60) NOT NULL PRIMARY KEY,
  `svalue`     TEXT,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Repair the two broken photo links (Porsche Panamera, Rolls-Royce Phantom).
--    The old Wikimedia thumbnails stopped working after the files were renamed.
UPDATE `car_images` SET `url` = 'https://commons.wikimedia.org/wiki/Special:Redirect/file/Rolls-Royce_Phantom%2C_Geneva_International_Motor_Show_2018%2C_Le_Grand-Saconnex_%281X7A1220%29.jpg?width=1600' WHERE `url` LIKE 'https://thumb.wikimedia.org/%/Rolls-Royce_Phantom%2C_Geneva_International_Motor_Show_2018%2C_Le_Grand-Saconnex_%281X7A1220%29.jpg/%';
UPDATE `cars` SET `image` = 'https://commons.wikimedia.org/wiki/Special:Redirect/file/Rolls-Royce_Phantom%2C_Geneva_International_Motor_Show_2018%2C_Le_Grand-Saconnex_%281X7A1220%29.jpg?width=1600' WHERE `image` LIKE 'https://thumb.wikimedia.org/%/Rolls-Royce_Phantom%2C_Geneva_International_Motor_Show_2018%2C_Le_Grand-Saconnex_%281X7A1220%29.jpg/%';
UPDATE `car_colours` SET `photo` = 'https://commons.wikimedia.org/wiki/Special:Redirect/file/Rolls-Royce_Phantom%2C_Geneva_International_Motor_Show_2018%2C_Le_Grand-Saconnex_%281X7A1220%29.jpg?width=1600' WHERE `photo` LIKE 'https://thumb.wikimedia.org/%/Rolls-Royce_Phantom%2C_Geneva_International_Motor_Show_2018%2C_Le_Grand-Saconnex_%281X7A1220%29.jpg/%';
UPDATE `car_images` SET `url` = 'https://commons.wikimedia.org/wiki/Special:Redirect/file/Porsche_Panamera_Turbo_S_Sport_Turismo_e-hybrid%2C_70_Years_Porsche_Sports_Car%2C_Berlin_%281X7A3892%29.jpg?width=1600' WHERE `url` LIKE 'https://thumb.wikimedia.org/%/Porsche_Panamera_Turbo_S_Sport_Turismo_e-hybrid%2C_70_Years_Porsche_Sports_Car%2C_Berlin_%281X7A3892%29.jpg/%';
UPDATE `cars` SET `image` = 'https://commons.wikimedia.org/wiki/Special:Redirect/file/Porsche_Panamera_Turbo_S_Sport_Turismo_e-hybrid%2C_70_Years_Porsche_Sports_Car%2C_Berlin_%281X7A3892%29.jpg?width=1600' WHERE `image` LIKE 'https://thumb.wikimedia.org/%/Porsche_Panamera_Turbo_S_Sport_Turismo_e-hybrid%2C_70_Years_Porsche_Sports_Car%2C_Berlin_%281X7A3892%29.jpg/%';
UPDATE `car_colours` SET `photo` = 'https://commons.wikimedia.org/wiki/Special:Redirect/file/Porsche_Panamera_Turbo_S_Sport_Turismo_e-hybrid%2C_70_Years_Porsche_Sports_Car%2C_Berlin_%281X7A3892%29.jpg?width=1600' WHERE `photo` LIKE 'https://thumb.wikimedia.org/%/Porsche_Panamera_Turbo_S_Sport_Turismo_e-hybrid%2C_70_Years_Porsche_Sports_Car%2C_Berlin_%281X7A3892%29.jpg/%';

-- 5. The Defender 110 used a very large (3000 px) photo from another website and a silver car
--    was shown as "Santorini Black". Use the normal Defender 110 gallery photo instead
--    and let the Colour Studio show the reference photo for that colour.
UPDATE `cars` SET `image` = 'https://images.pexels.com/photos/19721324/pexels-photo-19721324.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800' WHERE `image` LIKE 'https://images.carexpert.com.au/%';
UPDATE `car_colours` SET `photo` = NULL WHERE `photo` LIKE 'https://images.carexpert.com.au/%';

-- Done. Check: this should show the number of cars still in the showroom.
SELECT COUNT(*) AS cars_in_showroom FROM `cars` WHERE `deleted_at` IS NULL;
