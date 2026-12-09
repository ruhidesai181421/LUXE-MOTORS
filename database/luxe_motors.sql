-- ================================================================
--  LUXE MOTORS — Luxury Car Showroom Management System
--  FRESH INSTALL  (version 3)          MySQL / MariaDB
--
--  HOW TO IMPORT (XAMPP):
--    1. Start Apache and MySQL in the XAMPP control panel.
--    2. Open http://localhost/phpmyadmin  ->  Import  ->  choose this file  ->  Go.
--
--  SAFE BY DESIGN: this file only creates things; it never removes or overwrites existing data.
--  If a database called luxe_motors already exists, the import stops with an error
--  and your data stays untouched.  In that case:
--    * to KEEP your data, import database/upgrade.sql instead, or
--    * to start again from zero, delete the database yourself in phpMyAdmin
--      (select luxe_motors -> Operations -> Delete the database), then import this file.
--
--  LOGINS (sample data)
--    Admin     : admin@luxemotors.in   / admin123   (also ruhi@ and karishma@luxemotors.in)
--    Customers : demo@luxemotors.in    / demo123    (every sample customer uses demo123)
-- ================================================================

CREATE DATABASE IF NOT EXISTS `luxe_motors` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `luxe_motors`;

-- ---------------- people ----------------
CREATE TABLE `users` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `name`       VARCHAR(80)  NOT NULL,
  `email`      VARCHAR(120) NOT NULL UNIQUE,
  `contact`    VARCHAR(20)  DEFAULT NULL,
  `city`       VARCHAR(60)  DEFAULT NULL,
  `password`   VARCHAR(255) NOT NULL,
  `status`     ENUM('Active','Blocked') NOT NULL DEFAULT 'Active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `admins` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `name`       VARCHAR(80)  NOT NULL,
  `email`      VARCHAR(120) NOT NULL UNIQUE,
  `password`   VARCHAR(255) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------- catalogue ----------------
CREATE TABLE `brands` (
  `id`    INT AUTO_INCREMENT PRIMARY KEY,
  `name`  VARCHAR(60) NOT NULL UNIQUE,
  `blurb` TEXT,
  `image` VARCHAR(255) DEFAULT NULL,
  `zone`  VARCHAR(40)  DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `cars` (
  `id`           INT AUTO_INCREMENT PRIMARY KEY,
  `slug`         VARCHAR(60) NOT NULL UNIQUE,
  `brand_id`     INT NOT NULL,
  `division`     VARCHAR(12) DEFAULT '',
  `model`        VARCHAR(60) NOT NULL,
  `variant`      VARCHAR(80) DEFAULT '',
  `price`        BIGINT NOT NULL DEFAULT 0,
  `body_type`    VARCHAR(30) NOT NULL DEFAULT 'Sedan',
  `availability` ENUM('In Stock','Limited','On Order','Sold') NOT NULL DEFAULT 'In Stock',
  `zone`         VARCHAR(30) DEFAULT 'bmw',
  `image`        VARCHAR(255) DEFAULT NULL,
  `engine` VARCHAR(80), `power` VARCHAR(40), `torque` VARCHAR(40),
  `accel`  VARCHAR(20), `top_speed` VARCHAR(20), `gearbox` VARCHAR(60),
  `drivetrain` VARCHAR(20), `seats` TINYINT DEFAULT 5, `fuel` VARCHAR(30),
  `score_p` TINYINT DEFAULT 7, `score_c` TINYINT DEFAULT 7, `score_l` TINYINT DEFAULT 7,
  `tags`     VARCHAR(160) DEFAULT '',
  `blurb`    TEXT,
  `why_text` TEXT,
  `featured` TINYINT DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `deleted_at` DATETIME DEFAULT NULL,
  KEY `idx_cars_deleted` (`deleted_at`),
  FOREIGN KEY (`brand_id`) REFERENCES `brands`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `car_images` (
  `id`      INT AUTO_INCREMENT PRIMARY KEY,
  `car_id`  INT NOT NULL,
  `url`     VARCHAR(255) NOT NULL,
  `caption` VARCHAR(60) DEFAULT '',
  `sort`    TINYINT DEFAULT 0,
  FOREIGN KEY (`car_id`) REFERENCES `cars`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `car_colours` (
  `id`        INT AUTO_INCREMENT PRIMARY KEY,
  `car_id`    INT NOT NULL,
  `name`      VARCHAR(60) NOT NULL,
  `hex_value` VARCHAR(9)  NOT NULL,
  `status`    VARCHAR(20) NOT NULL DEFAULT 'In Stock',
  `photo`     VARCHAR(255) DEFAULT NULL,
  FOREIGN KEY (`car_id`) REFERENCES `cars`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------- customer activity ----------------
CREATE TABLE `favourites` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `user_id`    INT NOT NULL,
  `car_id`     INT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_fav` (`user_id`, `car_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`car_id`)  REFERENCES `cars`(`id`)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `test_drives` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `user_id`    INT DEFAULT NULL,
  `ref`        VARCHAR(14) NOT NULL UNIQUE,
  `name`       VARCHAR(80)  NOT NULL,
  `email`      VARCHAR(120) NOT NULL,
  `contact`    VARCHAR(20)  NOT NULL,
  `car_id`     INT NOT NULL,
  `drive_date` DATE NOT NULL,
  `time_slot`  VARCHAR(24) NOT NULL,
  `message`    TEXT,
  `status`     ENUM('Pending','Approved','Rejected','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  `admin_note` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_td_slot` (`car_id`, `drive_date`, `time_slot`),
  KEY `idx_td_user` (`user_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`car_id`)  REFERENCES `cars`(`id`)  ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `enquiries` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `user_id`     INT DEFAULT NULL,
  `name`        VARCHAR(80)  NOT NULL,
  `email`       VARCHAR(120) NOT NULL,
  `subject`     VARCHAR(120) NOT NULL,
  `message`     TEXT,
  `status`      ENUM('New','Replied','Closed') NOT NULL DEFAULT 'New',
  `admin_reply` TEXT,
  `replied_at`  DATETIME DEFAULT NULL,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `sales` (
  `id`             INT AUTO_INCREMENT PRIMARY KEY,
  `car_id`         INT NOT NULL,
  `user_id`        INT DEFAULT NULL,
  `customer_name`  VARCHAR(80) NOT NULL,
  `customer_email` VARCHAR(120) DEFAULT NULL,
  `price`          BIGINT NOT NULL,
  `payment`        ENUM('Pending','Partial','Paid') NOT NULL DEFAULT 'Pending',
  `sold_at`        DATE NOT NULL,
  `recorded_by`    VARCHAR(60) DEFAULT 'Showroom',
  `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`car_id`)  REFERENCES `cars`(`id`)  ON DELETE RESTRICT,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `reviews` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `user_id`     INT NOT NULL,
  `car_id`      INT NOT NULL,
  `rating`      TINYINT NOT NULL,
  `comment`     TEXT,
  `status`      ENUM('Pending','Approved','Hidden') NOT NULL DEFAULT 'Pending',
  `admin_reply` TEXT,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `one_review_per_car` (`user_id`, `car_id`),
  KEY `idx_reviews_status` (`status`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`car_id`)  REFERENCES `cars`(`id`)  ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `notifications` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `user_id`    INT NOT NULL,
  `message`    VARCHAR(255) NOT NULL,
  `is_read`    TINYINT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `settings` (
  `skey`       VARCHAR(60) NOT NULL PRIMARY KEY,
  `svalue`     TEXT,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `activity_log` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `admin_name` VARCHAR(80)  NOT NULL,
  `action`     VARCHAR(255) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------- brands ----------------
INSERT INTO `brands` (`name`, `blurb`, `image`, `zone`) VALUES
('BMW', 'Sheer driving pleasure — executive sedans and SUVs from Munich, defined by balance and precision.', 'https://images.pexels.com/photos/33419739/pexels-photo-33419739.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1400&h=900', 'bmw'),
('Mercedes-Benz', 'The inventor of the automobile, still writing its future. Comfort, safety and quiet authority.', 'https://images.pexels.com/photos/20123634/pexels-photo-20123634.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1400&h=1000', 'mercedes'),
('Defender', 'Capability made iconic. The shape of adventure since 1948, refined for the modern explorer.', 'https://images.pexels.com/photos/19721321/pexels-photo-19721321.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1400&h=1000', 'defender'),
('Rolls-Royce', 'Strive for perfection. Hand-built motor cars from Goodwood, commissioned by the world’s few.', 'https://thumb.wikimedia.org/wikipedia/commons/thumb/0/0d/2019_Rolls-Royce_Cullinan_V12_Automatic_6.75_Front.jpg/1920px-2019_Rolls-Royce_Cullinan_V12_Automatic_6.75_Front.jpg', 'rolls'),
('Porsche', 'There is no substitute. Sports cars and GTs engineered around the driver, from Zuffenhausen.', 'https://thumb.wikimedia.org/wikipedia/commons/thumb/4/47/Porsche_992%2C_GIMS_2019%2C_Le_Grand-Saconnex_%28GIMS9990%29.jpg/1920px-Porsche_992%2C_GIMS_2019%2C_Le_Grand-Saconnex_%28GIMS9990%29.jpg', 'porsche');

-- ---------------- admins (password for all: admin123) ----------------
INSERT INTO `admins` (`name`, `email`, `password`, `created_at`) VALUES
('Showroom Admin', 'admin@luxemotors.in', '$2y$12$LrBFNR0esO7ZsQiKrOFmUO/khQ/EfNgQM2deRHsVrUi/QwfuuFm1y', DATE_SUB(NOW(), INTERVAL 90 DAY)),
('Ruhi Desai', 'ruhi@luxemotors.in', '$2y$12$LrBFNR0esO7ZsQiKrOFmUO/khQ/EfNgQM2deRHsVrUi/QwfuuFm1y', DATE_SUB(NOW(), INTERVAL 60 DAY)),
('Karishma Parmar', 'karishma@luxemotors.in', '$2y$12$LrBFNR0esO7ZsQiKrOFmUO/khQ/EfNgQM2deRHsVrUi/QwfuuFm1y', DATE_SUB(NOW(), INTERVAL 60 DAY));

-- ---------------- customers (password for all: demo123) ----------------
INSERT INTO `users` (`name`, `email`, `contact`, `city`, `password`, `status`, `created_at`) VALUES
('Aarav Mehta', 'demo@luxemotors.in', '+91 98765 43210', 'Ahmedabad', '$2y$12$h6DNEN9oo4YUvYk6mWqhRuy9HTccwks54x7D9mlbxOryiBpwS5xxy', 'Active', DATE_SUB(NOW(), INTERVAL 80 DAY)),
('Ananya Shah', 'ananya.shah@gmail.com', '+91 98250 11122', 'Ahmedabad', '$2y$12$h6DNEN9oo4YUvYk6mWqhRuy9HTccwks54x7D9mlbxOryiBpwS5xxy', 'Active', DATE_SUB(NOW(), INTERVAL 74 DAY)),
('Vivaan Patel', 'vivaan.patel@gmail.com', '+91 98790 22233', 'Surat', '$2y$12$h6DNEN9oo4YUvYk6mWqhRuy9HTccwks54x7D9mlbxOryiBpwS5xxy', 'Active', DATE_SUB(NOW(), INTERVAL 66 DAY)),
('Isha Trivedi', 'isha.trivedi@outlook.com', '+91 99090 33344', 'Vadodara', '$2y$12$h6DNEN9oo4YUvYk6mWqhRuy9HTccwks54x7D9mlbxOryiBpwS5xxy', 'Active', DATE_SUB(NOW(), INTERVAL 58 DAY)),
('Rohan Joshi', 'rohan.joshi@gmail.com', '+91 97270 44455', 'Rajkot', '$2y$12$h6DNEN9oo4YUvYk6mWqhRuy9HTccwks54x7D9mlbxOryiBpwS5xxy', 'Active', DATE_SUB(NOW(), INTERVAL 51 DAY)),
('Kavya Desai', 'kavya.desai@yahoo.com', '+91 98980 55566', 'Ahmedabad', '$2y$12$h6DNEN9oo4YUvYk6mWqhRuy9HTccwks54x7D9mlbxOryiBpwS5xxy', 'Active', DATE_SUB(NOW(), INTERVAL 45 DAY)),
('Arjun Kapoor', 'arjun.kapoor@gmail.com', '+91 99250 66677', 'Gandhinagar', '$2y$12$h6DNEN9oo4YUvYk6mWqhRuy9HTccwks54x7D9mlbxOryiBpwS5xxy', 'Active', DATE_SUB(NOW(), INTERVAL 39 DAY)),
('Meera Nair', 'meera.nair@gmail.com', '+91 94270 77788', 'Mumbai', '$2y$12$h6DNEN9oo4YUvYk6mWqhRuy9HTccwks54x7D9mlbxOryiBpwS5xxy', 'Active', DATE_SUB(NOW(), INTERVAL 33 DAY)),
('Dhruv Parikh', 'dhruv.parikh@gmail.com', '+91 98240 88899', 'Ahmedabad', '$2y$12$h6DNEN9oo4YUvYk6mWqhRuy9HTccwks54x7D9mlbxOryiBpwS5xxy', 'Active', DATE_SUB(NOW(), INTERVAL 27 DAY)),
('Sanya Malhotra', 'sanya.m@outlook.com', '+91 99780 99900', 'Delhi', '$2y$12$h6DNEN9oo4YUvYk6mWqhRuy9HTccwks54x7D9mlbxOryiBpwS5xxy', 'Active', DATE_SUB(NOW(), INTERVAL 21 DAY)),
('Yash Thakkar', 'yash.thakkar@gmail.com', '+91 90990 12121', 'Surat', '$2y$12$h6DNEN9oo4YUvYk6mWqhRuy9HTccwks54x7D9mlbxOryiBpwS5xxy', 'Active', DATE_SUB(NOW(), INTERVAL 16 DAY)),
('Riya Bhatt', 'riya.bhatt@gmail.com', '+91 98253 23232', 'Bhavnagar', '$2y$12$h6DNEN9oo4YUvYk6mWqhRuy9HTccwks54x7D9mlbxOryiBpwS5xxy', 'Active', DATE_SUB(NOW(), INTERVAL 11 DAY)),
('Kabir Singh', 'kabir.singh@gmail.com', '+91 98981 34343', 'Pune', '$2y$12$h6DNEN9oo4YUvYk6mWqhRuy9HTccwks54x7D9mlbxOryiBpwS5xxy', 'Blocked', DATE_SUB(NOW(), INTERVAL 8 DAY)),
('Naina Mistry', 'naina.mistry@gmail.com', '+91 97374 45454', 'Vadodara', '$2y$12$h6DNEN9oo4YUvYk6mWqhRuy9HTccwks54x7D9mlbxOryiBpwS5xxy', 'Active', DATE_SUB(NOW(), INTERVAL 4 DAY));

-- ---------------- 27 cars ----------------
INSERT INTO cars (slug,brand_id,division,model,variant,price,body_type,availability,zone,image,engine,power,torque,accel,top_speed,gearbox,drivetrain,seats,fuel,score_p,score_c,score_l,tags,blurb,why_text,featured) VALUES ('bmw-3-series',1,'','3 Series','330i M Sport',5250000,'Sedan','In Stock','bmw','https://images.pexels.com/photos/33419739/pexels-photo-33419739.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=780','2.0L TwinPower Turbo I4','255 hp','400 Nm','5.8 s','250 km/h','8-Speed Steptronic','RWD',5,'Petrol',7,7,6,'executive,family','The definitive sports sedan — balanced, precise and effortlessly elegant. The 3 Series remains the benchmark by which every executive sedan is judged.','For the executive who drives daily yet refuses an ordinary commute, the 3 Series delivers agility with first-class manners. Its compact footprint suits the city while the M Sport trim keeps every journey distinctly engaging.',0);
INSERT INTO cars (slug,brand_id,division,model,variant,price,body_type,availability,zone,image,engine,power,torque,accel,top_speed,gearbox,drivetrain,seats,fuel,score_p,score_c,score_l,tags,blurb,why_text,featured) VALUES ('bmw-5-series',1,'','5 Series','530i M Sport',6850000,'Sedan','In Stock','bmw','https://images.pexels.com/photos/16439514/pexels-photo-16439514.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=780','2.0L TwinPower Turbo I4','255 hp','400 Nm','6.1 s','250 km/h','8-Speed Steptronic','RWD',5,'Petrol',7,9,8,'executive,family,chauffeur','The executive express — serene on the motorway, composed in the city. The 5 Series blends business-class comfort with the poise BMW is famous for.','If your days move between boardrooms and airport runs, the 5 Series is tailored precisely for you: a hushed cabin, admiral-class rear seats and adaptive suspension that irons out imperfect roads.',0);
INSERT INTO cars (slug,brand_id,division,model,variant,price,body_type,availability,zone,image,engine,power,torque,accel,top_speed,gearbox,drivetrain,seats,fuel,score_p,score_c,score_l,tags,blurb,why_text,featured) VALUES ('bmw-7-series',1,'','7 Series','740i M Sport',18200000,'Sedan','Limited','bmw','https://images.pexels.com/photos/16551633/pexels-photo-16551633.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=780','3.0L TwinPower Turbo I6 · 48V','375 hp','520 Nm','5.4 s','250 km/h','8-Speed Steptronic','RWD',5,'Petrol Hybrid',8,10,10,'executive,chauffeur','BMW’s flagship saloon — a rolling private lounge. Executive Lounge seating, crystal glass detailing and theatre-screen technology define modern flagship travel.','For those who measure travel in calm rather than kilometres: the 7 Series cocoons its passengers with active air suspension, rear executive seating and a cabin closer to a members’ club than a motorcar.',0);
INSERT INTO cars (slug,brand_id,division,model,variant,price,body_type,availability,zone,image,engine,power,torque,accel,top_speed,gearbox,drivetrain,seats,fuel,score_p,score_c,score_l,tags,blurb,why_text,featured) VALUES ('bmw-x5',1,'','X5','xDrive40i M Sport',9600000,'SUV','In Stock','bmw','https://images.pexels.com/photos/14428164/pexels-photo-14428164.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=780','3.0L TwinPower Turbo I6 · 48V','375 hp','520 Nm','5.6 s','243 km/h','8-Speed Steptronic','AWD',5,'Petrol Hybrid',8,9,8,'family,executive,adventure','The original luxury SAV — commanding, versatile and quietly athletic. xDrive intelligence keeps the X5 surefooted from rain-soaked boulevards to mountain switchbacks.','A family that wants one car for everything will settle into the X5 immediately: vast cabin, confident all-weather traction and a ride that stays supple over broken tarmac.',0);
INSERT INTO cars (slug,brand_id,division,model,variant,price,body_type,availability,zone,image,engine,power,torque,accel,top_speed,gearbox,drivetrain,seats,fuel,score_p,score_c,score_l,tags,blurb,why_text,featured) VALUES ('bmw-x7',1,'','X7','xDrive40i M Sport',12700000,'SUV','On Order','bmw','https://images.pexels.com/photos/7154532/pexels-photo-7154532.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=780','3.0L TwinPower Turbo I6 · 48V','375 hp','520 Nm','5.8 s','250 km/h','8-Speed Steptronic','AWD',7,'Petrol Hybrid',7,10,9,'family,chauffeur','Seven seats, zero compromise. The X7 is BMW’s largest statement — a full-size luxury SUV where even the third row travels first class.','Larger families and frequent hosts: the X7 carries seven adults in genuine comfort, with a panoramic sky lounge roof and effortless six-cylinder refinement on every school run and outstation escape.',0);
INSERT INTO cars (slug,brand_id,division,model,variant,price,body_type,availability,zone,image,engine,power,torque,accel,top_speed,gearbox,drivetrain,seats,fuel,score_p,score_c,score_l,tags,blurb,why_text,featured) VALUES ('bmw-m3',1,'M','M3','Competition',14800000,'Sedan','Limited','m','https://images.pexels.com/photos/5313947/pexels-photo-5313947.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=780','3.0L M TwinPower Turbo I6','503 hp','650 Nm','3.9 s','290 km/h','8-Speed M Steptronic','RWD',5,'Petrol',10,7,7,'performance,weekend','The legend that started it all. The M3 Competition is a supercar wrapped in a four-door saloon — a precision instrument for people who truly drive.','If performance ranked first in your priorities, the M3’s 503 hp twin-turbo straight six, M xDrive traction and carbon bucket seats answer in full — yet it still commutes in complete civility.',0);
INSERT INTO cars (slug,brand_id,division,model,variant,price,body_type,availability,zone,image,engine,power,torque,accel,top_speed,gearbox,drivetrain,seats,fuel,score_p,score_c,score_l,tags,blurb,why_text,featured) VALUES ('bmw-m4',1,'M','M4','Competition Coupé',15600000,'Coupé','In Stock','m','https://images.pexels.com/photos/30166138/pexels-photo-30166138.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=780','3.0L M TwinPower Turbo I6','503 hp','650 Nm','3.8 s','290 km/h','8-Speed M Steptronic','RWD',4,'Petrol',10,6,7,'performance,weekend','Sculpted aggression. The M4 Competition Coupé takes the M3’s ferocity and wraps it in a two-door silhouette built for mountain passes and circuit days alike.','For weekend grand touring with a pulse: the M4’s chassis balance and explosive delivery turn every ribbon of tarmac into an occasion, while four seats keep it honest as a daily.',0);
INSERT INTO cars (slug,brand_id,division,model,variant,price,body_type,availability,zone,image,engine,power,torque,accel,top_speed,gearbox,drivetrain,seats,fuel,score_p,score_c,score_l,tags,blurb,why_text,featured) VALUES ('bmw-m5',1,'M','M5','Competition',18500000,'Sedan','In Stock','m','https://thumb.wikimedia.org/wikipedia/commons/thumb/3/31/2018_BMW_M5_Automatic_4.4.jpg/1920px-2018_BMW_M5_Automatic_4.4.jpg','4.4L M TwinPower Turbo V8','617 hp','750 Nm','3.3 s','305 km/h','8-Speed M Steptronic','AWD',5,'Petrol',10,9,9,'performance,executive','The business express with a racing heart. The M5 Competition pairs a 617 hp twin-turbo V8 with M xDrive — a saloon that humbles supercars then wafts home in silence.','When your list reads “boardroom by day, autobahn by heart”, the M5 is the single answer: executive-saloon comfort, five proper seats and acceleration that eclipses most sports cars.',1);
INSERT INTO cars (slug,brand_id,division,model,variant,price,body_type,availability,zone,image,engine,power,torque,accel,top_speed,gearbox,drivetrain,seats,fuel,score_p,score_c,score_l,tags,blurb,why_text,featured) VALUES ('bmw-m8',1,'M','M8','Competition Coupé',23500000,'Coupé','On Order','m','https://images.pexels.com/photos/9976801/pexels-photo-9976801.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=780','4.4L M TwinPower Turbo V8','617 hp','750 Nm','3.2 s','305 km/h','8-Speed M Steptronic','AWD',4,'Petrol',10,8,9,'performance,weekend','The flagship of M. The M8 Competition Coupé fuses grand-touring luxury with 617 hp of twin-turbo theatre — the most powerful road car BMW builds.','For the collector who wants one coupé that does everything: devastating pace, rich Merino leather, and a silhouette that earns every glance at every valet stand.',0);
INSERT INTO cars (slug,brand_id,division,model,variant,price,body_type,availability,zone,image,engine,power,torque,accel,top_speed,gearbox,drivetrain,seats,fuel,score_p,score_c,score_l,tags,blurb,why_text,featured) VALUES ('bmw-xm',1,'M','XM','Label',26000000,'SUV','Limited','m','https://images.pexels.com/photos/9411661/pexels-photo-9411661.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=780','4.4L V8 M Hybrid','644 hp','800 Nm','4.3 s','270 km/h','8-Speed M Steptronic','AWD',5,'Plug-in Hybrid',9,9,10,'performance,family','The first M-only model since the M1 — an electrified V8 super-SUV with a sculpture of a body and a lounge that redefines what an M interior can be.','If you want supercar presence with SUV practicality and an electric-only city mode, the XM stands alone: 644 hp, plug-in hybrid efficiency and unmistakable road theatre.',0);
INSERT INTO cars (slug,brand_id,division,model,variant,price,body_type,availability,zone,image,engine,power,torque,accel,top_speed,gearbox,drivetrain,seats,fuel,score_p,score_c,score_l,tags,blurb,why_text,featured) VALUES ('mb-c-class',2,'','C-Class','C 300 AMG Line',5850000,'Sedan','In Stock','mercedes','https://images.pexels.com/photos/33323574/pexels-photo-33323574.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=780','2.0L Turbo I4 · 48V EQ Boost','255 hp','400 Nm','6.0 s','250 km/h','9G-Tronic Automatic','RWD',5,'Petrol Hybrid',7,8,8,'executive,family','The junior S-Class. The C-Class distils Mercedes-Benz luxury into a compact, athletic sedan with one of the finest cabins in its class.','Young executives who value design and serenity: the C 300’s ambient lighting, MBUX intelligence and supple ride make every single commute feel like an occasion.',0);
INSERT INTO cars (slug,brand_id,division,model,variant,price,body_type,availability,zone,image,engine,power,torque,accel,top_speed,gearbox,drivetrain,seats,fuel,score_p,score_c,score_l,tags,blurb,why_text,featured) VALUES ('mb-e-class',2,'','E-Class','E 300 Exclusive',7650000,'Sedan','In Stock','mercedes','https://images.pexels.com/photos/35417660/pexels-photo-35417660.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=780','2.0L Turbo I4 · 48V EQ Boost','255 hp','400 Nm','6.2 s','250 km/h','9G-Tronic Automatic','RWD',5,'Petrol Hybrid',7,9,9,'executive,family,chauffeur','The executive class, perfected. The E-Class pairs a whisper-quiet cabin with intuitive technology and the effortless grace expected of the three-pointed star.','For high-mileage professionals and those often chauffeured: reclining rear comfort, velvety power delivery and fatigue-reducing driver assistance turn long days into short journeys.',0);
INSERT INTO cars (slug,brand_id,division,model,variant,price,body_type,availability,zone,image,engine,power,torque,accel,top_speed,gearbox,drivetrain,seats,fuel,score_p,score_c,score_l,tags,blurb,why_text,featured) VALUES ('mb-s-class',2,'','S-Class','S 500 4MATIC',17700000,'Sedan','In Stock','mercedes','https://images.pexels.com/photos/20123634/pexels-photo-20123634.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=780','3.0L Turbo I6 · EQ Boost','429 hp','520 Nm','4.9 s','250 km/h','9G-Tronic Automatic','AWD',5,'Petrol Hybrid',8,10,10,'executive,chauffeur','The best car in the world, as the world keeps agreeing. The S-Class is the flagship against which every luxury sedan is measured — technology, silence and grace.','Chosen by heads of state and founders alike: if your life is spent between terminals and towers, the S-Class rear cabin — with massage, recline and active noise compensation — is your true office.',1);
INSERT INTO cars (slug,brand_id,division,model,variant,price,body_type,availability,zone,image,engine,power,torque,accel,top_speed,gearbox,drivetrain,seats,fuel,score_p,score_c,score_l,tags,blurb,why_text,featured) VALUES ('mb-glc',2,'','GLC','300 4MATIC AMG Line',7250000,'SUV','In Stock','mercedes','https://images.pexels.com/photos/35440178/pexels-photo-35440178.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=780','2.0L Turbo I4 · 48V','255 hp','400 Nm','6.2 s','240 km/h','9G-Tronic Automatic','AWD',5,'Petrol Hybrid',7,9,8,'family,executive','Mercedes’ bestselling luxury SUV — elegant, intelligent and perfectly sized for family life with an S-Class-inspired digital cockpit.','Urban families needing one refined workhorse: the GLC offers an elevated driving position, generous rear space and all-weather 4MATIC security without ever feeling bulky.',0);
INSERT INTO cars (slug,brand_id,division,model,variant,price,body_type,availability,zone,image,engine,power,torque,accel,top_speed,gearbox,drivetrain,seats,fuel,score_p,score_c,score_l,tags,blurb,why_text,featured) VALUES ('mb-gle',2,'','GLE','450 4MATIC',9650000,'SUV','Limited','mercedes','https://images.pexels.com/photos/35440180/pexels-photo-35440180.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=780','3.0L Turbo I6 · EQ Boost','375 hp','500 Nm','5.6 s','250 km/h','9G-Tronic Automatic','AWD',7,'Petrol Hybrid',8,10,9,'family,adventure','Grand touring for seven. The GLE combines E-Active Body Control suspension with genuine long-haul luxury and effortless six-cylinder thrust.','For outstation weekends and seven-seat duties: pillowy ride comfort, cavernous boot space and confident towing make the GLE the definitive long-distance family flagship.',0);
INSERT INTO cars (slug,brand_id,division,model,variant,price,body_type,availability,zone,image,engine,power,torque,accel,top_speed,gearbox,drivetrain,seats,fuel,score_p,score_c,score_l,tags,blurb,why_text,featured) VALUES ('def-90',3,'','90','P400 X-Dynamic HSE',9500000,'SUV','Limited','defender','https://images.pexels.com/photos/14901782/pexels-photo-14901782.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=780','3.0L Turbo I6 MHEV','395 hp','550 Nm','6.0 s','209 km/h','8-Speed Automatic','AWD',6,'Petrol Hybrid',7,8,8,'adventure,weekend','The shortest, cheekiest Defender — a three-door icon with unstoppable all-terrain talent and a silhouette that turns heads from Chelsea to the Himalayas.','For weekend adventurers who take the road less paved: 900 mm wading depth, Terrain Response 2 and a compact body that squeezes down trails — then scrubs up beautifully for the city.',0);
INSERT INTO cars (slug,brand_id,division,model,variant,price,body_type,availability,zone,image,engine,power,torque,accel,top_speed,gearbox,drivetrain,seats,fuel,score_p,score_c,score_l,tags,blurb,why_text,featured) VALUES ('def-110',3,'','110','P400 X-Dynamic HSE',10500000,'SUV','In Stock','defender','https://images.pexels.com/photos/19721324/pexels-photo-19721324.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','3.0L Turbo I6 MHEV','395 hp','550 Nm','6.1 s','209 km/h','8-Speed Automatic','AWD',7,'Petrol Hybrid',7,9,8,'adventure,family','The definitive Defender — five doors, unstoppable capability and design integrity in equal measure. The 110 is the adventure flagship of the range.','Families who genuinely explore: seven seats, airline-grade interior durability, air suspension for the rough stuff and manners refined enough for the school run.',0);
INSERT INTO cars (slug,brand_id,division,model,variant,price,body_type,availability,zone,image,engine,power,torque,accel,top_speed,gearbox,drivetrain,seats,fuel,score_p,score_c,score_l,tags,blurb,why_text,featured) VALUES ('def-130',3,'','130','P400 Outbound',13000000,'SUV','On Order','defender','https://images.pexels.com/photos/9023626/pexels-photo-9023626.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=780','3.0L Turbo I6 MHEV','395 hp','550 Nm','6.6 s','209 km/h','8-Speed Automatic','AWD',8,'Petrol Hybrid',7,9,8,'adventure,family','Eight seats, endless horizon. The Defender 130 stretches the legend to carry the whole expedition — people, kit and everything in between.','For the big-family explorer: three rows of usable seating, immense load space and go-anywhere mechanicals. No other eight-seater is this capable, this composed or this cool.',0);
INSERT INTO cars (slug,brand_id,division,model,variant,price,body_type,availability,zone,image,engine,power,torque,accel,top_speed,gearbox,drivetrain,seats,fuel,score_p,score_c,score_l,tags,blurb,why_text,featured) VALUES ('rr-ghost',4,'','Ghost','Extended',69500000,'Sedan','Limited','rolls','https://thumb.wikimedia.org/wikipedia/commons/thumb/5/5c/Rolls-Royce_Ghost_II_deep_blue_%281%29.jpg/1920px-Rolls-Royce_Ghost_II_deep_blue_%281%29.jpg','6.75L Twin-Turbo V12','563 hp','850 Nm','4.8 s','250 km/h','8-Speed Satellite-Aided','AWD',5,'Petrol',8,10,10,'chauffeur,executive','Post Opulence. The Ghost is Rolls-Royce at its purest — a V12 saloon engineered around absolute serenity, with Planar suspension that reads the road ahead.','For those who find luxury in silence: the Ghost’s 100 kg of acoustic damping and satellite-guided gearbox deliver travel so calm, arrival feels like renewal.',0);
INSERT INTO cars (slug,brand_id,division,model,variant,price,body_type,availability,zone,image,engine,power,torque,accel,top_speed,gearbox,drivetrain,seats,fuel,score_p,score_c,score_l,tags,blurb,why_text,featured) VALUES ('rr-phantom',4,'','Phantom','Extended Series II',95000000,'Sedan','On Order','rolls','https://thumb.wikimedia.org/wikipedia/commons/thumb/8/86/Rolls-Royce_Phantom_VIII_EWB_Genf_2018.jpg/1920px-Rolls-Royce_Phantom_VIII_EWB_Genf_2018.jpg','6.75L Twin-Turbo V12','571 hp','900 Nm','5.4 s','250 km/h','8-Speed Satellite-Aided','RWD',5,'Petrol',8,10,10,'chauffeur','The pinnacle. Phantom remains the most exclusive motorcar on Earth — an architecture of luxury with a gallery of art across its dashboard.','When nothing but the summit will do: every Phantom is a commission, from bespoke marquetry to a starlight headliner of 1,600 hand-placed fibres. Owning one is a statement few can make.',0);
INSERT INTO cars (slug,brand_id,division,model,variant,price,body_type,availability,zone,image,engine,power,torque,accel,top_speed,gearbox,drivetrain,seats,fuel,score_p,score_c,score_l,tags,blurb,why_text,featured) VALUES ('rr-cullinan',4,'','Cullinan','Black Badge',82000000,'SUV','In Stock','rolls','https://thumb.wikimedia.org/wikipedia/commons/thumb/7/79/2019_Rolls-Royce_Cullinan_in_Arctic_White%2C_front_left.jpg/1920px-2019_Rolls-Royce_Cullinan_in_Arctic_White%2C_front_left.jpg','6.75L Twin-Turbo V12','591 hp','900 Nm','5.2 s','250 km/h','8-Speed Satellite-Aided','AWD',5,'Petrol',8,10,10,'family,adventure,chauffeur','Effortless, everywhere. The Cullinan carries Rolls-Royce’s magic-carpet ride onto any terrain — the most famous name in luxury, in its most versatile form.','For estates, ski seasons and monsoon weekends: Cullinan glides where others crawl, cosseting five adults in highest-grade leather while the world passes silently outside.',1);
INSERT INTO cars (slug,brand_id,division,model,variant,price,body_type,availability,zone,image,engine,power,torque,accel,top_speed,gearbox,drivetrain,seats,fuel,score_p,score_c,score_l,tags,blurb,why_text,featured) VALUES ('rr-spectre',4,'','Spectre','',75000000,'Electric','Limited','rolls','https://thumb.wikimedia.org/wikipedia/commons/thumb/8/87/2023_Rolls-Royce_Spectre.jpg/1920px-2023_Rolls-Royce_Spectre.jpg','Dual-Motor Electric · 102 kWh','577 hp','895 Nm','4.5 s','250 km/h','Single-Speed','AWD',4,'Electric',8,10,10,'chauffeur,eco','The world’s first ultra-luxury electric super coupé. Spectre is prophecy fulfilled — silent V12-equivalent power and coach doors, reborn electric.','For pioneers of conscience and taste: 530 km of range, a Bespoke interior lit by starlight doors, and effortless torque — the clear future of grand touring.',0);
INSERT INTO cars (slug,brand_id,division,model,variant,price,body_type,availability,zone,image,engine,power,torque,accel,top_speed,gearbox,drivetrain,seats,fuel,score_p,score_c,score_l,tags,blurb,why_text,featured) VALUES ('po-911',5,'','911','Carrera S',19000000,'Sports Car','In Stock','porsche','https://thumb.wikimedia.org/wikipedia/commons/thumb/4/47/Porsche_992%2C_GIMS_2019%2C_Le_Grand-Saconnex_%28GIMS9990%29.jpg/1920px-Porsche_992%2C_GIMS_2019%2C_Le_Grand-Saconnex_%28GIMS9990%29.jpg','3.0L Twin-Turbo Flat-6','443 hp','530 Nm','3.5 s','308 km/h','8-Speed PDK','RWD',4,'Petrol',10,7,8,'performance,weekend','The sports car, singular. Sixty years of evolution have made the 911 the benchmark for engagement, precision and everyday usability alike.','If driving is the point: rear-engine traction, telepathic PDK shifts and a chassis that speaks fluent apex. The 992’s refinement also makes it the easiest 911 ever to live with daily.',1);
INSERT INTO cars (slug,brand_id,division,model,variant,price,body_type,availability,zone,image,engine,power,torque,accel,top_speed,gearbox,drivetrain,seats,fuel,score_p,score_c,score_l,tags,blurb,why_text,featured) VALUES ('po-cayenne',5,'','Cayenne','',14500000,'SUV','In Stock','porsche','https://thumb.wikimedia.org/wikipedia/commons/thumb/4/49/Porsche_Cayenne%2C_IAA_2017_%281Y7A2256%29.jpg/1920px-Porsche_Cayenne%2C_IAA_2017_%281Y7A2256%29.jpg','3.0L Turbo V6','348 hp','500 Nm','6.0 s','248 km/h','8-Speed Tiptronic S','AWD',5,'Petrol',8,9,9,'family,performance','The SUV that thinks it’s a sports car. Cayenne brought Porsche dynamics to the family segment and has never relinquished the crown.','For driving enthusiasts with family duties: five seats, real boot space and a chassis that still feels like Stuttgart on a Sunday-morning B-road.',0);
INSERT INTO cars (slug,brand_id,division,model,variant,price,body_type,availability,zone,image,engine,power,torque,accel,top_speed,gearbox,drivetrain,seats,fuel,score_p,score_c,score_l,tags,blurb,why_text,featured) VALUES ('po-panamera',5,'','Panamera','4 E-Hybrid',16800000,'Sedan','Limited','porsche','https://commons.wikimedia.org/wiki/Special:Redirect/file/Porsche_Panamera_Turbo_S_Sport_Turismo_e-hybrid%2C_70_Years_Porsche_Sports_Car%2C_Berlin_%281X7A3892%29.jpg?width=1600','2.9L Twin-Turbo V6 Hybrid','463 hp','650 Nm','4.1 s','280 km/h','8-Speed PDK','AWD',4,'Plug-in Hybrid',9,9,9,'executive,performance','The four-door sports car. Panamera blends 911-bred dynamics with limousine comfort — executive presence without executive dullness.','For the executive who still takes the long way home: hybrid commuting through the week, genuine sports-car responses on the weekend escape.',0);
INSERT INTO cars (slug,brand_id,division,model,variant,price,body_type,availability,zone,image,engine,power,torque,accel,top_speed,gearbox,drivetrain,seats,fuel,score_p,score_c,score_l,tags,blurb,why_text,featured) VALUES ('po-macan',5,'','Macan','T',8800000,'SUV','In Stock','porsche','https://thumb.wikimedia.org/wikipedia/commons/thumb/9/9c/2022_Porsche_Macan_1X7A6048.jpg/1920px-2022_Porsche_Macan_1X7A6048.jpg','2.0L Turbo I4','261 hp','400 Nm','6.2 s','232 km/h','7-Speed PDK','AWD',5,'Petrol',8,8,8,'family,executive','The sports car of compact SUVs. The Macan T sharpens Porsche’s bestseller with lowered suspension and(driver-focused tuning) — manageable size, maximal grin.','For first-time Porsche owners and city families: compact enough for tight lanes, engaging enough to remind you daily why you chose the crest.',0);
INSERT INTO cars (slug,brand_id,division,model,variant,price,body_type,availability,zone,image,engine,power,torque,accel,top_speed,gearbox,drivetrain,seats,fuel,score_p,score_c,score_l,tags,blurb,why_text,featured) VALUES ('po-taycan',5,'','Taycan','4S',16100000,'Electric','In Stock','porsche','https://thumb.wikimedia.org/wikipedia/commons/thumb/1/18/Porsche_Taycan_IAA_2019_JM_0787.jpg/1920px-Porsche_Taycan_IAA_2019_JM_0787.jpg','Dual-Motor Electric · 93 kWh','563 hp','650 Nm','3.7 s','250 km/h','2-Speed (Rear)','AWD',4,'Electric',9,8,9,'performance,eco','The electric sports car, resolved. Taycan delivers repeatable launch performance and 800-volt charging wrapped in a silhouette that needs no engine note.','For the future-facing enthusiast: 0–100 in 3.7 seconds, silent city running and a charging curve as impressive as its power curve.',0);

-- ---------------- gallery photographs ----------------
INSERT INTO car_images (car_id,url,caption,sort) VALUES (1,'https://images.pexels.com/photos/34562593/pexels-photo-34562593.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Profile View',1);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (1,'https://images.pexels.com/photos/29240317/pexels-photo-29240317.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Detail View',2);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (1,'https://images.pexels.com/photos/15822324/pexels-photo-15822324.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=760','Interior View',3);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (2,'https://images.pexels.com/photos/16439513/pexels-photo-16439513.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Profile View',1);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (2,'https://images.pexels.com/photos/17601809/pexels-photo-17601809.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Detail View',2);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (2,'https://images.pexels.com/photos/15822324/pexels-photo-15822324.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=760','Interior View',3);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (3,'https://images.pexels.com/photos/9460614/pexels-photo-9460614.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Profile View',1);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (3,'https://images.pexels.com/photos/11139416/pexels-photo-11139416.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Detail View',2);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (3,'https://images.pexels.com/photos/11139413/pexels-photo-11139413.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=760','Interior View',3);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (4,'https://images.pexels.com/photos/12532746/pexels-photo-12532746.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Profile View',1);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (4,'https://images.pexels.com/photos/7154531/pexels-photo-7154531.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Detail View',2);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (4,'https://images.pexels.com/photos/15822324/pexels-photo-15822324.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=760','Interior View',3);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (5,'https://images.pexels.com/photos/14850136/pexels-photo-14850136.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Profile View',1);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (5,'https://images.pexels.com/photos/12532746/pexels-photo-12532746.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Detail View',2);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (5,'https://images.pexels.com/photos/15223424/pexels-photo-15223424.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=760','Interior View',3);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (6,'https://images.pexels.com/photos/32726172/pexels-photo-32726172.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Profile View',1);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (6,'https://images.pexels.com/photos/17940818/pexels-photo-17940818.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Detail View',2);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (6,'https://images.pexels.com/photos/36742939/pexels-photo-36742939.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=760','Interior View',3);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (7,'https://images.pexels.com/photos/15501093/pexels-photo-15501093.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Profile View',1);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (7,'https://images.pexels.com/photos/11921988/pexels-photo-11921988.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Detail View',2);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (7,'https://images.pexels.com/photos/36742939/pexels-photo-36742939.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=760','Interior View',3);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (8,'https://thumb.wikimedia.org/wikipedia/commons/thumb/e/e1/BMW_M5_%28F90%29_1X7A6242.jpg/1920px-BMW_M5_%28F90%29_1X7A6242.jpg','Profile View',1);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (8,'https://thumb.wikimedia.org/wikipedia/commons/thumb/a/aa/BMW_M5_%28F90%29_Washington_DC_Metro_Area%2C_USA_%281%29.jpg/1920px-BMW_M5_%28F90%29_Washington_DC_Metro_Area%2C_USA_%281%29.jpg','Detail View',2);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (8,'https://images.pexels.com/photos/36742939/pexels-photo-36742939.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=760','Interior View',3);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (9,'https://images.pexels.com/photos/34071079/pexels-photo-34071079.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Profile View',1);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (9,'https://images.pexels.com/photos/34071078/pexels-photo-34071078.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Detail View',2);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (9,'https://images.pexels.com/photos/36742939/pexels-photo-36742939.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=760','Interior View',3);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (10,'https://images.pexels.com/photos/17940818/pexels-photo-17940818.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Profile View',1);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (10,'https://images.pexels.com/photos/14850136/pexels-photo-14850136.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Detail View',2);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (10,'https://images.pexels.com/photos/36742939/pexels-photo-36742939.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=760','Interior View',3);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (11,'https://images.pexels.com/photos/31040148/pexels-photo-31040148.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Profile View',1);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (11,'https://images.pexels.com/photos/35417660/pexels-photo-35417660.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Detail View',2);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (11,'https://images.pexels.com/photos/18198200/pexels-photo-18198200.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=760','Interior View',3);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (12,'https://images.pexels.com/photos/31040120/pexels-photo-31040120.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Profile View',1);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (12,'https://images.pexels.com/photos/31040148/pexels-photo-31040148.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Detail View',2);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (12,'https://images.pexels.com/photos/11139413/pexels-photo-11139413.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=760','Interior View',3);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (13,'https://images.pexels.com/photos/10638649/pexels-photo-10638649.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Profile View',1);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (13,'https://images.pexels.com/photos/20123633/pexels-photo-20123633.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Detail View',2);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (13,'https://images.pexels.com/photos/11139413/pexels-photo-11139413.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=760','Interior View',3);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (14,'https://images.pexels.com/photos/10222264/pexels-photo-10222264.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Profile View',1);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (14,'https://images.pexels.com/photos/10222085/pexels-photo-10222085.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Detail View',2);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (14,'https://images.pexels.com/photos/15223424/pexels-photo-15223424.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=760','Interior View',3);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (15,'https://images.pexels.com/photos/35440219/pexels-photo-35440219.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Profile View',1);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (15,'https://images.pexels.com/photos/10222363/pexels-photo-10222363.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Detail View',2);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (15,'https://images.pexels.com/photos/15223424/pexels-photo-15223424.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=760','Interior View',3);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (16,'https://images.pexels.com/photos/19721312/pexels-photo-19721312.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Profile View',1);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (16,'https://images.pexels.com/photos/35474226/pexels-photo-35474226.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Detail View',2);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (16,'https://images.pexels.com/photos/15264154/pexels-photo-15264154.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=760','Interior View',3);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (17,'https://images.pexels.com/photos/19721324/pexels-photo-19721324.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Profile View',1);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (17,'https://images.pexels.com/photos/19721318/pexels-photo-19721318.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Detail View',2);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (17,'https://images.pexels.com/photos/15264154/pexels-photo-15264154.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=760','Interior View',3);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (18,'https://images.pexels.com/photos/9155306/pexels-photo-9155306.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Profile View',1);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (18,'https://images.pexels.com/photos/35474226/pexels-photo-35474226.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800','Detail View',2);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (18,'https://images.pexels.com/photos/15264154/pexels-photo-15264154.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=760','Interior View',3);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (19,'https://thumb.wikimedia.org/wikipedia/commons/thumb/c/c7/Rolls-Royce_Ghost_II_deep_blue_%282%29.jpg/1920px-Rolls-Royce_Ghost_II_deep_blue_%282%29.jpg','Profile View',1);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (19,'https://thumb.wikimedia.org/wikipedia/commons/thumb/b/b7/Rolls-Royce_Ghost_I_Series_II_black.jpg/1920px-Rolls-Royce_Ghost_I_Series_II_black.jpg','Detail View',2);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (19,'https://images.pexels.com/photos/14973527/pexels-photo-14973527.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=760','Interior View',3);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (20,'https://commons.wikimedia.org/wiki/Special:Redirect/file/Rolls-Royce_Phantom%2C_Geneva_International_Motor_Show_2018%2C_Le_Grand-Saconnex_%281X7A1220%29.jpg?width=1600','Profile View',1);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (20,'https://upload.wikimedia.org/wikipedia/commons/7/75/Rolls-Royce_Phantom_VIII_001.jpg','Detail View',2);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (20,'https://images.pexels.com/photos/14973527/pexels-photo-14973527.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=760','Interior View',3);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (21,'https://thumb.wikimedia.org/wikipedia/commons/thumb/0/0d/2019_Rolls-Royce_Cullinan_V12_Automatic_6.75_Front.jpg/1920px-2019_Rolls-Royce_Cullinan_V12_Automatic_6.75_Front.jpg','Profile View',1);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (21,'https://thumb.wikimedia.org/wikipedia/commons/thumb/1/17/2019_Rolls-Royce_Cullinan_in_Arctic_White%2C_rear_right.jpg/1920px-2019_Rolls-Royce_Cullinan_in_Arctic_White%2C_rear_right.jpg','Detail View',2);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (21,'https://thumb.wikimedia.org/wikipedia/commons/thumb/4/40/2019_Rolls-Royce_Cullinan_dashboard%2C_Greenwich_2019.jpg/1920px-2019_Rolls-Royce_Cullinan_dashboard%2C_Greenwich_2019.jpg','Interior View',3);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (22,'https://thumb.wikimedia.org/wikipedia/commons/thumb/f/fb/Rolls_Royce_Spectre_001.jpg/1920px-Rolls_Royce_Spectre_001.jpg','Profile View',1);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (22,'https://thumb.wikimedia.org/wikipedia/commons/thumb/a/a2/Rolls-Royce_Spectre_Anthracite_%2815%29.jpg/1920px-Rolls-Royce_Spectre_Anthracite_%2815%29.jpg','Detail View',2);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (22,'https://images.pexels.com/photos/12043278/pexels-photo-12043278.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=760','Interior View',3);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (23,'https://thumb.wikimedia.org/wikipedia/commons/thumb/3/38/Porsche_992_Carrera_S_coupe_IMG_5832.jpg/1920px-Porsche_992_Carrera_S_coupe_IMG_5832.jpg','Profile View',1);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (23,'https://thumb.wikimedia.org/wikipedia/commons/thumb/b/b8/Porsche_992_Carrera_S_coupe_IMG_5838.jpg/1920px-Porsche_992_Carrera_S_coupe_IMG_5838.jpg','Detail View',2);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (23,'https://images.pexels.com/photos/36742939/pexels-photo-36742939.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=760','Interior View',3);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (24,'https://thumb.wikimedia.org/wikipedia/commons/thumb/f/fd/2019_Porsche_Cayenne_V6_Tiptronic_3.0_Front.jpg/1920px-2019_Porsche_Cayenne_V6_Tiptronic_3.0_Front.jpg','Profile View',1);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (24,'https://thumb.wikimedia.org/wikipedia/commons/thumb/4/49/Porsche_Cayenne%2C_IAA_2017_%281Y7A2256%29.jpg/1920px-Porsche_Cayenne%2C_IAA_2017_%281Y7A2256%29.jpg','Detail View',2);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (24,'https://images.pexels.com/photos/36742939/pexels-photo-36742939.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=760','Interior View',3);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (25,'https://thumb.wikimedia.org/wikipedia/commons/thumb/a/a0/Porsche_Panamera_Sport_Turismo_e-Hybrid_IMG_0621_%282%29.jpg/1920px-Porsche_Panamera_Sport_Turismo_e-Hybrid_IMG_0621_%282%29.jpg','Profile View',1);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (25,'https://commons.wikimedia.org/wiki/Special:Redirect/file/Porsche_Panamera_Turbo_S_Sport_Turismo_e-hybrid%2C_70_Years_Porsche_Sports_Car%2C_Berlin_%281X7A3892%29.jpg?width=1600','Detail View',2);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (25,'https://images.pexels.com/photos/36742939/pexels-photo-36742939.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=760','Interior View',3);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (26,'https://thumb.wikimedia.org/wikipedia/commons/thumb/3/3b/Porsche_Macan_T_1X7A6049.jpg/1920px-Porsche_Macan_T_1X7A6049.jpg','Profile View',1);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (26,'https://thumb.wikimedia.org/wikipedia/commons/thumb/9/9c/2022_Porsche_Macan_1X7A6048.jpg/1920px-2022_Porsche_Macan_1X7A6048.jpg','Detail View',2);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (26,'https://images.pexels.com/photos/18198200/pexels-photo-18198200.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=760','Interior View',3);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (27,'https://thumb.wikimedia.org/wikipedia/commons/thumb/f/f5/Porsche_Taycan_4S_1X7A0337.jpg/1920px-Porsche_Taycan_4S_1X7A0337.jpg','Profile View',1);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (27,'https://thumb.wikimedia.org/wikipedia/commons/thumb/1/18/Porsche_Taycan_IAA_2019_JM_0787.jpg/1920px-Porsche_Taycan_IAA_2019_JM_0787.jpg','Detail View',2);
INSERT INTO car_images (car_id,url,caption,sort) VALUES (27,'https://images.pexels.com/photos/36742939/pexels-photo-36742939.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=760','Interior View',3);

-- ---------------- paint colours ----------------
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (1,'Alpine White','#F2F4F4','In Stock','https://images.pexels.com/photos/34562593/pexels-photo-34562593.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1500&h=940');
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (1,'Black Sapphire','#131722','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (1,'Portimao Blue','#1C4F9C','Limited','https://images.pexels.com/photos/33419739/pexels-photo-33419739.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1500&h=940');
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (1,'Skyscraper Grey','#9BA1A6','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (1,'Tanzanite Blue','#152B57','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (2,'Alpine White','#F2F4F4','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (2,'Black Sapphire','#131722','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (2,'Portimao Blue','#1C4F9C','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (2,'Skyscraper Grey','#9BA1A6','In Stock','https://images.pexels.com/photos/16439513/pexels-photo-16439513.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1500&h=940');
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (2,'Tanzanite Blue','#152B57','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (3,'Alpine White','#F2F4F4','In Stock','https://images.pexels.com/photos/16551633/pexels-photo-16551633.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1500&h=940');
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (3,'Black Sapphire','#131722','In Stock','https://images.pexels.com/photos/9460614/pexels-photo-9460614.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1500&h=940');
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (3,'Portimao Blue','#1C4F9C','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (3,'Skyscraper Grey','#9BA1A6','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (3,'Tanzanite Blue','#152B57','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (4,'Alpine White','#F2F4F4','In Stock','https://images.pexels.com/photos/12532746/pexels-photo-12532746.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1500&h=940');
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (4,'Black Sapphire','#131722','In Stock','https://images.pexels.com/photos/14428164/pexels-photo-14428164.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1500&h=940');
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (4,'Portimao Blue','#1C4F9C','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (4,'Skyscraper Grey','#9BA1A6','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (4,'Tanzanite Blue','#152B57','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (5,'Alpine White','#F2F4F4','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (5,'Black Sapphire','#131722','In Stock','https://images.pexels.com/photos/7154532/pexels-photo-7154532.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1500&h=940');
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (5,'Portimao Blue','#1C4F9C','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (5,'Skyscraper Grey','#9BA1A6','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (5,'Tanzanite Blue','#152B57','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (6,'Frozen Pure Grey','#B9BEC6','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (6,'Black Sapphire','#131722','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (6,'Isle of Man Green','#1E3A2B','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (6,'Toronto Red','#8E2434','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (6,'São Paulo Lime','#C9CF6A','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (6,'Alpine White','#F2F4F4','In Stock','https://images.pexels.com/photos/5313947/pexels-photo-5313947.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1500&h=940');
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (6,'Portimao Blue','#1C4F9C','Limited','https://images.pexels.com/photos/32726172/pexels-photo-32726172.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1500&h=940');
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (7,'Frozen Pure Grey','#B9BEC6','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (7,'Black Sapphire','#131722','In Stock','https://images.pexels.com/photos/30166138/pexels-photo-30166138.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1500&h=940');
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (7,'Isle of Man Green','#1E3A2B','On Order','https://images.pexels.com/photos/15501093/pexels-photo-15501093.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1500&h=940');
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (7,'Toronto Red','#8E2434','Limited','https://images.pexels.com/photos/11921988/pexels-photo-11921988.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1500&h=940');
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (7,'São Paulo Lime','#C9CF6A','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (7,'Alpine White','#F2F4F4','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (7,'Portimao Blue','#1C4F9C','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (8,'Frozen Pure Grey','#B9BEC6','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (8,'Black Sapphire','#131722','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (8,'Isle of Man Green','#1E3A2B','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (8,'Toronto Red','#8E2434','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (8,'São Paulo Lime','#C9CF6A','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (8,'Alpine White','#F2F4F4','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (8,'Portimao Blue','#1C4F9C','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (9,'Frozen Pure Grey','#B9BEC6','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (9,'Black Sapphire','#131722','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (9,'Isle of Man Green','#1E3A2B','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (9,'Toronto Red','#8E2434','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (9,'São Paulo Lime','#C9CF6A','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (9,'Alpine White','#F2F4F4','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (9,'Portimao Blue','#1C4F9C','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (10,'Frozen Pure Grey','#B9BEC6','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (10,'Black Sapphire','#131722','In Stock','https://images.pexels.com/photos/9411661/pexels-photo-9411661.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1500&h=940');
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (10,'Isle of Man Green','#1E3A2B','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (10,'Toronto Red','#8E2434','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (10,'São Paulo Lime','#C9CF6A','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (10,'Alpine White','#F2F4F4','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (10,'Portimao Blue','#1C4F9C','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (11,'Polar White','#F5F6F2','In Stock','https://images.pexels.com/photos/33323574/pexels-photo-33323574.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1500&h=940');
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (11,'Obsidian Black','#121218','In Stock','https://images.pexels.com/photos/31040148/pexels-photo-31040148.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1500&h=940');
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (11,'Selenite Grey','#A7ADB3','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (11,'Spectral Blue','#2C3E5F','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (11,'Emerald Green','#1E3A30','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (12,'Polar White','#F5F6F2','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (12,'Obsidian Black','#121218','In Stock','https://images.pexels.com/photos/35417660/pexels-photo-35417660.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1500&h=940');
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (12,'Selenite Grey','#A7ADB3','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (12,'Spectral Blue','#2C3E5F','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (12,'Emerald Green','#1E3A30','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (13,'Polar White','#F5F6F2','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (13,'Obsidian Black','#121218','In Stock','https://images.pexels.com/photos/20123634/pexels-photo-20123634.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1500&h=940');
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (13,'Selenite Grey','#A7ADB3','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (13,'Spectral Blue','#2C3E5F','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (13,'Emerald Green','#1E3A30','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (14,'Polar White','#F5F6F2','In Stock','https://images.pexels.com/photos/10222264/pexels-photo-10222264.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1500&h=940');
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (14,'Obsidian Black','#121218','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (14,'Selenite Grey','#A7ADB3','In Stock','https://images.pexels.com/photos/35440178/pexels-photo-35440178.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1500&h=940');
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (14,'Spectral Blue','#2C3E5F','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (14,'Emerald Green','#1E3A30','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (15,'Polar White','#F5F6F2','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (15,'Obsidian Black','#121218','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (15,'Selenite Grey','#A7ADB3','In Stock','https://images.pexels.com/photos/10222363/pexels-photo-10222363.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1500&h=940');
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (15,'Spectral Blue','#2C3E5F','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (15,'Emerald Green','#1E3A30','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (16,'Fuji White','#F2F3EF','In Stock','https://images.pexels.com/photos/14901782/pexels-photo-14901782.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1500&h=940');
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (16,'Santorini Black','#15161A','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (16,'Carpathian Grey','#6E7276','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (16,'Tasman Blue','#243451','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (16,'Pangea Green','#3A4636','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (17,'Fuji White','#F2F3EF','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (17,'Santorini Black','#15161A','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (17,'Carpathian Grey','#6E7276','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (17,'Tasman Blue','#243451','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (17,'Pangea Green','#3A4636','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (18,'Fuji White','#F2F3EF','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (18,'Santorini Black','#15161A','In Stock','https://images.pexels.com/photos/9023626/pexels-photo-9023626.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1500&h=940');
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (18,'Carpathian Grey','#6E7276','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (18,'Tasman Blue','#243451','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (18,'Pangea Green','#3A4636','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (19,'English White','#F4F3EC','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (19,'Black Diamond','#101014','In Stock','https://thumb.wikimedia.org/wikipedia/commons/thumb/b/b7/Rolls-Royce_Ghost_I_Series_II_black.jpg/1920px-Rolls-Royce_Ghost_I_Series_II_black.jpg');
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (19,'Midnight Sapphire','#1B2340','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (19,'Belladonna Violet','#4A3458','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (19,'Icicle Turchese','#9FBFB4','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (20,'English White','#F4F3EC','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (20,'Black Diamond','#101014','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (20,'Midnight Sapphire','#1B2340','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (20,'Belladonna Violet','#4A3458','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (20,'Icicle Turchese','#9FBFB4','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (21,'English White','#F4F3EC','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (21,'Black Diamond','#101014','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (21,'Midnight Sapphire','#1B2340','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (21,'Belladonna Violet','#4A3458','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (21,'Icicle Turchese','#9FBFB4','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (22,'English White','#F4F3EC','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (22,'Black Diamond','#101014','In Stock','https://thumb.wikimedia.org/wikipedia/commons/thumb/a/a2/Rolls-Royce_Spectre_Anthracite_%2815%29.jpg/1920px-Rolls-Royce_Spectre_Anthracite_%2815%29.jpg');
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (22,'Midnight Sapphire','#1B2340','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (22,'Belladonna Violet','#4A3458','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (22,'Icicle Turchese','#9FBFB4','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (23,'Carrara White','#F3F4F0','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (23,'Jet Black','#141417','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (23,'GT Silver','#C3C7CB','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (23,'Gentian Blue','#1F3F7C','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (23,'Aventurine Green','#24433A','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (24,'Carrara White','#F3F4F0','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (24,'Jet Black','#141417','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (24,'GT Silver','#C3C7CB','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (24,'Gentian Blue','#1F3F7C','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (24,'Aventurine Green','#24433A','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (25,'Carrara White','#F3F4F0','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (25,'Jet Black','#141417','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (25,'GT Silver','#C3C7CB','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (25,'Gentian Blue','#1F3F7C','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (25,'Aventurine Green','#24433A','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (26,'Carrara White','#F3F4F0','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (26,'Jet Black','#141417','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (26,'GT Silver','#C3C7CB','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (26,'Gentian Blue','#1F3F7C','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (26,'Aventurine Green','#24433A','On Order',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (27,'Carrara White','#F3F4F0','In Stock','https://thumb.wikimedia.org/wikipedia/commons/thumb/f/f5/Porsche_Taycan_4S_1X7A0337.jpg/1920px-Porsche_Taycan_4S_1X7A0337.jpg');
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (27,'Jet Black','#141417','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (27,'GT Silver','#C3C7CB','In Stock',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (27,'Gentian Blue','#1F3F7C','Limited',NULL);
INSERT INTO car_colours (car_id,name,hex_value,status,photo) VALUES (27,'Aventurine Green','#24433A','On Order',NULL);

-- ---------------- test drive requests ----------------
INSERT INTO `test_drives` (`user_id`,`ref`,`name`,`email`,`contact`,`car_id`,`drive_date`,`time_slot`,`message`,`status`,`admin_note`,`created_at`) VALUES
(1, 'LM-TD-2001', 'Aarav Mehta', 'demo@luxemotors.in', '+91 98765 43210', 8, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '10:00 – 11:30 AM', 'Would like to compare it with the M4 on the same day.', 'Pending', NULL, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(2, 'LM-TD-2002', 'Ananya Shah', 'ananya.shah@gmail.com', '+91 98250 11122', 13, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '10:00 – 11:30 AM', 'First time in an S-Class — happy to drive in the city.', 'Approved', 'Confirmed. Please bring your driving licence and one photo ID.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(3, 'LM-TD-2003', 'Vivaan Patel', 'vivaan.patel@gmail.com', '+91 98790 22233', 23, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '02:30 – 04:00 PM', 'Interested in the 911 Carrera S.', 'Pending', NULL, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(4, 'LM-TD-2004', 'Isha Trivedi', 'isha.trivedi@outlook.com', '+91 99090 33344', 21, DATE_ADD(CURDATE(), INTERVAL 5 DAY), '12:00 – 01:30 PM', 'Evening light would be lovely for the Cullinan.', 'Approved', 'Confirmed. Our concierge will meet you at the entrance.', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(5, 'LM-TD-2005', 'Rohan Joshi', 'rohan.joshi@gmail.com', '+91 97270 44455', 17, DATE_SUB(CURDATE(), INTERVAL 4 DAY), '02:30 – 04:00 PM', 'Planning a Rann of Kutch trip.', 'Completed', 'Thank you for visiting — we hope you enjoyed the Defender.', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(6, 'LM-TD-2006', 'Kavya Desai', 'kavya.desai@yahoo.com', '+91 98980 55566', 22, DATE_ADD(CURDATE(), INTERVAL 4 DAY), '05:00 – 06:30 PM', 'Curious about the electric Spectre.', 'Pending', NULL, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(7, 'LM-TD-2007', 'Arjun Kapoor', 'arjun.kapoor@gmail.com', '+91 99250 66677', 10, DATE_SUB(CURDATE(), INTERVAL 9 DAY), '12:00 – 01:30 PM', 'Deciding between XM and X7.', 'Completed', 'Thank you for visiting.', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(8, 'LM-TD-2008', 'Meera Nair', 'meera.nair@gmail.com', '+91 94270 77788', 14, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '10:00 – 11:30 AM', 'Weekend morning please.', 'Rejected', 'Sorry, that slot is not available. Please book another time.', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(9, 'LM-TD-2009', 'Dhruv Parikh', 'dhruv.parikh@gmail.com', '+91 98240 88899', 7, DATE_ADD(CURDATE(), INTERVAL 6 DAY), '05:00 – 06:30 PM', 'Interested in the M4 Competition.', 'Approved', 'Confirmed. See you at the showroom.', DATE_SUB(NOW(), INTERVAL 7 DAY)),
(10, 'LM-TD-2010', 'Sanya Malhotra', 'sanya.m@outlook.com', '+91 99780 99900', 27, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '05:00 – 06:30 PM', 'Would like to test the Taycan range.', 'Pending', NULL, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(11, 'LM-TD-2011', 'Yash Thakkar', 'yash.thakkar@gmail.com', '+91 90990 12121', 4, DATE_SUB(CURDATE(), INTERVAL 6 DAY), '12:00 – 01:30 PM', 'Change of plans, cancelled by customer.', 'Cancelled', NULL, DATE_SUB(NOW(), INTERVAL 7 DAY)),
(2, 'LM-TD-2012', 'Ananya Shah', 'ananya.shah@gmail.com', '+91 98250 11122', 3, DATE_ADD(CURDATE(), INTERVAL 8 DAY), '10:00 – 11:30 AM', 'Also keen on the 7 Series after the S-Class.', 'Pending', NULL, DATE_SUB(NOW(), INTERVAL 9 DAY)),
(1, 'LM-TD-2013', 'Aarav Mehta', 'demo@luxemotors.in', '+91 98765 43210', 23, DATE_SUB(CURDATE(), INTERVAL 12 DAY), '02:30 – 04:00 PM', 'Loved it — thank you.', 'Completed', 'Thank you for visiting.', DATE_SUB(NOW(), INTERVAL 13 DAY));

-- ---------------- enquiries ----------------
INSERT INTO `enquiries` (`user_id`,`name`,`email`,`subject`,`message`,`status`,`admin_reply`,`replied_at`,`created_at`) VALUES
(2, 'Ananya Shah', 'ananya.shah@gmail.com', 'Car enquiry — Mercedes-Benz S-Class', 'Is the S-Class available in Obsidian Black with beige interior? Please share the delivery timeline.', 'Replied', 'Yes — the Obsidian Black S-Class with beige leather is in stock. Delivery can be arranged within 5 working days. Please visit us for a private viewing.', DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY)),
(3, 'Vivaan Patel', 'vivaan.patel@gmail.com', 'Car enquiry — Porsche 911', 'Do you offer finance options and what is the on-road price in Surat?', 'New', NULL, NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(4, 'Isha Trivedi', 'isha.trivedi@outlook.com', 'Trade-in valuation', 'I would like a valuation for my 2021 BMW 5 Series before upgrading.', 'Replied', 'Happy to help. Please bring the car and its papers; our valuer will complete the assessment in about 30 minutes.', DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY)),
(6, 'Kavya Desai', 'kavya.desai@yahoo.com', 'Car enquiry — Rolls-Royce Spectre', 'What is the waiting period for the Spectre and can I customise the interior?', 'New', NULL, NULL, DATE_SUB(NOW(), INTERVAL 0 DAY)),
(8, 'Meera Nair', 'meera.nair@gmail.com', 'General enquiry', 'Do you ship cars to Mumbai and what are the charges?', 'Closed', 'We arrange enclosed transport to Mumbai. Our concierge has shared the quotation by email.', DATE_SUB(NOW(), INTERVAL 8 DAY), DATE_SUB(NOW(), INTERVAL 9 DAY)),
(10, 'Sanya Malhotra', 'sanya.m@outlook.com', 'Car enquiry — Porsche Taycan', 'What is the real-world range and is a home charger included?', 'New', NULL, NULL, DATE_SUB(NOW(), INTERVAL 0 DAY)),
(NULL, 'Pratik Solanki', 'pratik.solanki@gmail.com', 'General enquiry', 'What are your showroom timings on Sundays?', 'Replied', 'We are open Monday to Saturday, 10:00 – 20:00. Sunday visits are by appointment.', DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY)),
(7, 'Arjun Kapoor', 'arjun.kapoor@gmail.com', 'Car enquiry — BMW XM', 'Is the XM eligible for any exchange offer?', 'New', NULL, NULL, DATE_SUB(NOW(), INTERVAL 0 DAY));

-- ---------------- sales ----------------
INSERT INTO `sales` (`car_id`,`user_id`,`customer_name`,`customer_email`,`price`,`payment`,`sold_at`,`created_at`,`recorded_by`) VALUES
(1, 5, 'Rohan Joshi', 'rohan.joshi@gmail.com', 5250000, 'Paid', DATE_SUB(CURDATE(), INTERVAL 1 MONTH), NOW(), 'Showroom Admin'),
(14, 8, 'Meera Nair', 'meera.nair@gmail.com', 7250000, 'Paid', DATE_SUB(CURDATE(), INTERVAL 2 MONTH), NOW(), 'Showroom Admin'),
(12, 4, 'Isha Trivedi', 'isha.trivedi@outlook.com', 7650000, 'Paid', DATE_SUB(CURDATE(), INTERVAL 3 MONTH), NOW(), 'Showroom Admin'),
(26, 9, 'Dhruv Parikh', 'dhruv.parikh@gmail.com', 8800000, 'Partial', DATE_SUB(CURDATE(), INTERVAL 2 MONTH), NOW(), 'Showroom Admin'),
(24, 12, 'Riya Bhatt', 'riya.bhatt@gmail.com', 14500000, 'Paid', DATE_SUB(CURDATE(), INTERVAL 1 MONTH), NOW(), 'Showroom Admin'),
(11, 2, 'Ananya Shah', 'ananya.shah@gmail.com', 5850000, 'Pending', DATE_SUB(CURDATE(), INTERVAL 3 DAY), NOW(), 'Showroom Admin');
UPDATE `cars` SET `availability` = 'Sold' WHERE `id` IN (1, 14, 12, 26, 24, 11);

-- ---------------- reviews and ratings ----------------
INSERT INTO `reviews` (`user_id`,`car_id`,`rating`,`comment`,`status`,`admin_reply`,`created_at`) VALUES
(2, 13, 5, 'Silent, serene and beautifully finished. The rear cabin is genuinely a place to unwind.', 'Approved', 'Thank you Ananya — it was a pleasure hosting you.', DATE_SUB(NOW(), INTERVAL 20 DAY)),
(5, 17, 5, 'Took it to the Rann of Kutch and it never flinched. Premium inside, tough outside.', 'Approved', NULL, DATE_SUB(NOW(), INTERVAL 19 DAY)),
(7, 10, 4, 'Enormous presence and very quick. The ride is firm but the cabin is a work of art.', 'Approved', NULL, DATE_SUB(NOW(), INTERVAL 18 DAY)),
(1, 23, 5, 'The benchmark sports car. Steering feel is unmatched and it is easy to live with.', 'Approved', NULL, DATE_SUB(NOW(), INTERVAL 17 DAY)),
(3, 8, 5, 'Absolute rocket. Stunning pace yet calm enough for the daily commute.', 'Approved', 'Thank you Vivaan — the M5 is a favourite here too.', DATE_SUB(NOW(), INTERVAL 16 DAY)),
(4, 21, 5, 'Like gliding on a cloud. The Cullinan is in a class of its own.', 'Approved', NULL, DATE_SUB(NOW(), INTERVAL 15 DAY)),
(6, 22, 4, 'Eerily quiet and effortless. I would love a slightly longer range.', 'Approved', NULL, DATE_SUB(NOW(), INTERVAL 14 DAY)),
(9, 7, 5, 'The M4 is razor-sharp. Everything about the drive feels connected.', 'Approved', NULL, DATE_SUB(NOW(), INTERVAL 13 DAY)),
(10, 27, 4, 'Brilliant acceleration and genuinely practical. Charging network is the only thought.', 'Approved', NULL, DATE_SUB(NOW(), INTERVAL 12 DAY)),
(12, 3, 4, 'Superb comfort and technology. The theatre screen is a talking point.', 'Approved', NULL, DATE_SUB(NOW(), INTERVAL 11 DAY)),
(14, 26, 5, 'Perfect everyday Porsche. Compact, quick and beautifully built.', 'Approved', NULL, DATE_SUB(NOW(), INTERVAL 10 DAY)),
(8, 14, 4, 'Refined and easy to drive in the city. Cabin quality is excellent.', 'Approved', NULL, DATE_SUB(NOW(), INTERVAL 9 DAY)),
(11, 4, 4, 'Powerful and spacious. The X5 does everything well.', 'Approved', NULL, DATE_SUB(NOW(), INTERVAL 8 DAY)),
(2, 3, 5, 'Executive luxury at its finest — rear seat comfort is superb.', 'Pending', NULL, DATE_SUB(NOW(), INTERVAL 7 DAY)),
(3, 23, 3, 'Great car but the waiting time for delivery felt long.', 'Pending', NULL, DATE_SUB(NOW(), INTERVAL 6 DAY)),
(1, 8, 5, 'Absolutely love the sound and the sharpness of the M5.', 'Pending', NULL, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(13, 9, 1, 'Spam comment with a link — hidden by admin.', 'Hidden', NULL, DATE_SUB(NOW(), INTERVAL 4 DAY));

-- ---------------- garage favourites ----------------
INSERT INTO `favourites` (`user_id`,`car_id`) VALUES
(1,8),(1,23),(1,21),(2,13),(2,3),(3,23),(3,8),(4,21),(4,22),(5,17),(6,22),(7,10),(8,14),(9,7),(10,27),(14,26);

-- ---------------- notifications for customers ----------------
INSERT INTO `notifications` (`user_id`,`message`,`is_read`,`created_at`) VALUES
(2, 'Your test drive LM-TD-2002 for the Mercedes-Benz S-Class is Approved.', 0, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(4, 'Your test drive LM-TD-2004 for the Rolls-Royce Cullinan is Approved.', 0, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(9, 'Your test drive LM-TD-2009 for the BMW M4 is Approved.', 0, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(8, 'Your test drive LM-TD-2008 could not be arranged for that slot. Please book another time.', 1, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, 'We replied to your enquiry about the S-Class. See your dashboard.', 1, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(5, 'Thank you for visiting. Your Defender test drive is marked Completed.', 1, DATE_SUB(NOW(), INTERVAL 4 DAY));

-- ---------------- admin activity log ----------------
INSERT INTO `activity_log` (`admin_name`,`action`,`created_at`) VALUES
('Showroom Admin', 'Approved test drive LM-TD-2002', DATE_SUB(NOW(), INTERVAL 1 DAY)),
('Ruhi Desai', 'Replied to enquiry from Ananya Shah', DATE_SUB(NOW(), INTERVAL 3 DAY)),
('Showroom Admin', 'Recorded sale: BMW 3 Series to Aarav Mehta', DATE_SUB(NOW(), INTERVAL 5 DAY)),
('Karishma Parmar', 'Hid a spam review on the BMW M8', DATE_SUB(NOW(), INTERVAL 6 DAY)),
('Showroom Admin', 'Updated price of Porsche Macan', DATE_SUB(NOW(), INTERVAL 8 DAY)),
('Ruhi Desai', 'Added new admin account for Karishma Parmar', DATE_SUB(NOW(), INTERVAL 12 DAY));

-- End of file: 3 admins, 14 customers, 27 cars, test drives, enquiries, sales, reviews, notifications.
