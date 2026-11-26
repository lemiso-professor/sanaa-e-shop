-- Sana E-Shop: courier delivery options + rider applications/riders.
-- Already-imported database? Import ONLY this file (phpMyAdmin -> your database -> Import). Safe to run twice.
-- (Needs MariaDB/MySQL 5.7+; InfinityFree uses MariaDB.)

CREATE TABLE IF NOT EXISTS delivery_options (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(80) NOT NULL,
  description VARCHAR(255) DEFAULT NULL,
  fee DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'charged per seller parcel',
  eta VARCHAR(60) DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_do_name (name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rider_applications (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  full_name VARCHAR(120) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  county VARCHAR(60) NOT NULL,
  town VARCHAR(80) NOT NULL,
  vehicle_type ENUM('motorbike','bicycle','car','van','on_foot') NOT NULL,
  plate VARCHAR(20) DEFAULT NULL,
  coverage VARCHAR(255) DEFAULT NULL COMMENT 'areas the rider serves',
  experience TEXT NOT NULL,
  motivation TEXT DEFAULT NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  admin_note VARCHAR(500) DEFAULT NULL,
  reviewed_by INT UNSIGNED DEFAULT NULL,
  reviewed_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rapp_user (user_id),
  KEY idx_rapp_status (status),
  CONSTRAINT fk_rapp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS riders (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  phone VARCHAR(30) NOT NULL,
  county VARCHAR(60) NOT NULL,
  town VARCHAR(80) NOT NULL,
  vehicle_type ENUM('motorbike','bicycle','car','van','on_foot') NOT NULL,
  plate VARCHAR(20) DEFAULT NULL,
  coverage VARCHAR(255) DEFAULT NULL,
  fee DECIMAL(10,2) NOT NULL DEFAULT 250 COMMENT 'charged per seller parcel',
  is_available TINYINT(1) NOT NULL DEFAULT 1,
  is_recommended TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'set by admin; riders with 5+ deliveries are also recommended automatically',
  status ENUM('active','suspended') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rider_user (user_id),
  KEY idx_rider_county (county, status),
  CONSTRAINT fk_rider_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

ALTER TABLE orders
  ADD COLUMN IF NOT EXISTS delivery_label VARCHAR(120) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS delivery_option_id INT UNSIGNED DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS rider_id INT UNSIGNED DEFAULT NULL,
  ADD INDEX IF NOT EXISTS idx_order_rider (rider_id);

-- Courier companies. Fees are example rates per seller parcel: the admin edits them under Admin -> Delivery options.
INSERT IGNORE INTO delivery_options (name, description, fee, eta, is_active, sort_order) VALUES
 ('DHL Express', 'International and nationwide express courier.', 1500, '2-4 days', 1, 1),
 ('G4S Courier', 'Secure nationwide courier and parcel service.', 700, '2-3 days', 1, 2),
 ('Wells Fargo Courier', 'Trusted Kenyan courier with nationwide reach.', 650, '2-3 days', 1, 3),
 ('Posta Kenya (EMS)', 'Post office express mail service, reaches every county.', 400, '3-6 days', 1, 4);

-- Two demo riders (login password for both: Rider@12345). Remove them before going live.
INSERT INTO users (role, status, full_name, email, phone, password_hash)
SELECT 'customer', 'active', 'Brian Kamau', 'rider1@sanaaeshop.co.ke', '+254711000111', '$2y$10$uZC1h1t3DdTwkjteMJaRmeQBsbTRppDz1c84V7x81xas0p3U27/fe'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'rider1@sanaaeshop.co.ke');
INSERT INTO users (role, status, full_name, email, phone, password_hash)
SELECT 'customer', 'active', 'Achieng Odhiambo', 'rider2@sanaaeshop.co.ke', '+254722000222', '$2y$10$uZC1h1t3DdTwkjteMJaRmeQBsbTRppDz1c84V7x81xas0p3U27/fe'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'rider2@sanaaeshop.co.ke');
INSERT IGNORE INTO riders (user_id, phone, county, town, vehicle_type, plate, coverage, fee, is_available, is_recommended, status)
SELECT id, '+254711000111', 'Nairobi', 'Westlands', 'motorbike', 'KMFA 123X', 'Nairobi CBD, Westlands, Kilimani, Lavington, Parklands', 250, 1, 1, 'active' FROM users WHERE email = 'rider1@sanaaeshop.co.ke';
INSERT IGNORE INTO riders (user_id, phone, county, town, vehicle_type, plate, coverage, fee, is_available, is_recommended, status)
SELECT id, '+254722000222', 'Mombasa', 'Nyali', 'bicycle', NULL, 'Nyali, Mombasa Island, Bamburi', 200, 1, 0, 'active' FROM users WHERE email = 'rider2@sanaaeshop.co.ke';
