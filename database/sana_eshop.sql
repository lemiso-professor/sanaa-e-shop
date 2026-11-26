-- ============================================================================
-- Sana E-Shop database export  (MySQL 5.7+ / MariaDB 10.3+, InnoDB, utf8mb4)
-- Import with phpMyAdmin: select your (empty) database -> Import -> choose this file.
-- XAMPP: first create an empty database named sana_eshop in phpMyAdmin, select it, then import.
-- InfinityFree: select the database you created in the control panel, then import -
-- no editing of this file is needed.
--
-- DEFAULT LOGINS (CHANGE BEFORE DEPLOYING - see README.md):
--   Admin    admin@sanaaeshop.co.ke     / Admin@12345
--   Seller   wanjiku@sanaaeshop.co.ke   / Seller@12345   (also otieno@..., zawadi@...)
--   Pending  pending@sanaaeshop.co.ke   / Seller@12345   (application awaiting approval)
--   Customer customer@sanaaeshop.co.ke  / Customer@12345
-- ============================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
-- do not run directly on live production without backup
DROP TABLE IF EXISTS delivery_options, rider_applications, riders, notifications, settings, reviews, shipping_details, payments, order_items, seller_orders, orders,
  wishlists, cart_items, carts, product_images, products, categories, seller_shops, seller_applications,
  shipping_addresses, customer_profiles, users;
-- stores authentticattions and accounts status for sellers, customers and admins
CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  role ENUM('customer','seller','admin') NOT NULL DEFAULT 'customer',
  status ENUM('active','pending','rejected','suspended') NOT NULL DEFAULT 'active',
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(150) NOT NULL,
  phone VARCHAR(30) DEFAULT NULL,
  password_hash VARCHAR(255) NOT NULL,
  last_login DATETIME DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role_status (role, status)
) ENGINE=InnoDB;

CREATE TABLE customer_profiles (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  county VARCHAR(60) DEFAULT NULL,
  town VARCHAR(80) DEFAULT NULL,
  date_of_birth DATE DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_profile_user (user_id),
  CONSTRAINT fk_profile_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE shipping_addresses (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  label VARCHAR(40) NOT NULL DEFAULT 'Home',
  recipient VARCHAR(120) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  county VARCHAR(60) NOT NULL,
  town VARCHAR(80) NOT NULL,
  address VARCHAR(255) NOT NULL,
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_addr_user (user_id),
  CONSTRAINT fk_addr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE seller_applications (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(150) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  county VARCHAR(60) NOT NULL,
  creative_type ENUM('fashion','painting','wood_carving','beadwork','music','other') NOT NULL,
  brand_name VARCHAR(120) NOT NULL,
  description TEXT NOT NULL,
  motivation TEXT NOT NULL,
  portfolio TEXT DEFAULT NULL COMMENT 'JSON list of uploaded file names',
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  admin_note VARCHAR(500) DEFAULT NULL,
  reviewed_by INT UNSIGNED DEFAULT NULL,
  reviewed_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_app_user (user_id),
  KEY idx_app_status (status),
  CONSTRAINT fk_app_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_app_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE seller_shops (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  slug VARCHAR(140) NOT NULL,
  description TEXT DEFAULT NULL,
  logo VARCHAR(255) DEFAULT NULL,
  banner VARCHAR(255) DEFAULT NULL,
  location VARCHAR(120) DEFAULT NULL,
  phone VARCHAR(30) DEFAULT NULL,
  email VARCHAR(150) DEFAULT NULL,
  status ENUM('active','suspended') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_shop_user (user_id),
  UNIQUE KEY uq_shop_slug (slug),
  KEY idx_shop_status (status),
  CONSTRAINT fk_shop_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(120) NOT NULL,
  description VARCHAR(255) DEFAULT NULL,
  image VARCHAR(255) DEFAULT NULL COMMENT 'file name inside uploads/products',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cat_slug (slug),
  UNIQUE KEY uq_cat_name (name)
) ENGINE=InnoDB;

CREATE TABLE products (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  shop_id INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED DEFAULT NULL,
  name VARCHAR(160) NOT NULL,
  description TEXT NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  stock INT NOT NULL DEFAULT 0,
  is_available TINYINT(1) NOT NULL DEFAULT 1,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  rejection_reason VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_prod_shop (shop_id),
  KEY idx_prod_cat (category_id),
  KEY idx_prod_public (status, is_available),
  KEY idx_prod_featured (is_featured),
  KEY idx_prod_price (price),
  CONSTRAINT fk_prod_shop FOREIGN KEY (shop_id) REFERENCES seller_shops(id) ON DELETE CASCADE,
  CONSTRAINT fk_prod_cat FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE product_images (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id INT UNSIGNED NOT NULL,
  filename VARCHAR(255) NOT NULL,
  is_primary TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_img_product (product_id),
  CONSTRAINT fk_img_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE carts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cart_user (user_id),
  CONSTRAINT fk_cart_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cart_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cart_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cart_product (cart_id, product_id),
  KEY idx_ci_product (product_id),
  CONSTRAINT fk_ci_cart FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE CASCADE,
  CONSTRAINT fk_ci_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE wishlists (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_wish (user_id, product_id),
  KEY idx_wish_product (product_id),
  CONSTRAINT fk_wish_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_wish_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE orders (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_number VARCHAR(30) NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  customer_name VARCHAR(120) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  email VARCHAR(150) NOT NULL,
  county VARCHAR(60) NOT NULL,
  town VARCHAR(80) NOT NULL,
  address VARCHAR(255) NOT NULL,
  notes VARCHAR(500) DEFAULT NULL,
  payment_method ENUM('cod','mpesa') NOT NULL DEFAULT 'cod',
  payment_status ENUM('pending','confirmed','failed','cancelled') NOT NULL DEFAULT 'pending',
  subtotal DECIMAL(10,2) NOT NULL,
  shipping_total DECIMAL(10,2) NOT NULL DEFAULT 0,
  total DECIMAL(10,2) NOT NULL,
  status ENUM('pending','processing','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_order_number (order_number),
  KEY idx_order_user (user_id),
  KEY idx_order_status (status),
  KEY idx_order_created (created_at),
  CONSTRAINT fk_order_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE seller_orders (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id INT UNSIGNED NOT NULL,
  shop_id INT UNSIGNED NOT NULL,
  subtotal DECIMAL(10,2) NOT NULL,
  shipping_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
  total DECIMAL(10,2) NOT NULL,
  status ENUM('pending','accepted','rejected','processing','ready','dispatched','delivered','cancelled') NOT NULL DEFAULT 'pending',
  rejection_reason VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_so_order_shop (order_id, shop_id),
  KEY idx_so_shop_status (shop_id, status),
  CONSTRAINT fk_so_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_so_shop FOREIGN KEY (shop_id) REFERENCES seller_shops(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id INT UNSIGNED NOT NULL,
  seller_order_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED DEFAULT NULL,
  product_name VARCHAR(160) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  line_total DECIMAL(10,2) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_oi_order (order_id),
  KEY idx_oi_so (seller_order_id),
  KEY idx_oi_product (product_id),
  CONSTRAINT fk_oi_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_oi_so FOREIGN KEY (seller_order_id) REFERENCES seller_orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_oi_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE payments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id INT UNSIGNED NOT NULL,
  method ENUM('cod','mpesa') NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  reference VARCHAR(60) DEFAULT NULL COMMENT 'M-Pesa transaction code',
  status ENUM('pending','confirmed','failed','cancelled') NOT NULL DEFAULT 'pending',
  notes VARCHAR(255) DEFAULT NULL,
  recorded_by INT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_pay_order (order_id),
  KEY idx_pay_status (status),
  UNIQUE KEY uq_pay_reference (reference),
  CONSTRAINT fk_pay_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_pay_user FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE shipping_details (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  seller_order_id INT UNSIGNED NOT NULL,
  courier VARCHAR(120) DEFAULT NULL,
  tracking_number VARCHAR(80) DEFAULT NULL,
  tracking_url VARCHAR(255) DEFAULT NULL,
  notes VARCHAR(255) DEFAULT NULL,
  dispatched_at DATETIME DEFAULT NULL,
  delivered_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ship_so (seller_order_id),
  CONSTRAINT fk_ship_so FOREIGN KEY (seller_order_id) REFERENCES seller_orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reviews (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  comment VARCHAR(1000) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_review (product_id, user_id),
  KEY idx_review_user (user_id),
  CONSTRAINT fk_rev_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_rev_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notifications (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  message VARCHAR(500) NOT NULL,
  link VARCHAR(255) DEFAULT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_notif_user (user_id, is_read),
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE settings (
  setting_key VARCHAR(60) NOT NULL,
  setting_value TEXT DEFAULT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------------
-- SEED DATA
-- ---------------------------------------------------------------------------
INSERT INTO settings (setting_key, setting_value) VALUES
 ('shipping_fee', '300'), ('free_shipping_threshold', '5000'),
 ('mpesa_till', '123456'), ('mpesa_name', 'Sana E-Shop'),
 ('contact_email', 'hello@sanaaeshop.co.ke'), ('contact_phone', '+254 700 000 000'), ('contact_address', 'Nairobi, Kenya');

INSERT INTO users (id, role, status, full_name, email, phone, password_hash, created_at) VALUES
 (1, 'admin',    'active',  'Sana Administrator', 'admin@sanaaeshop.co.ke',    '+254700000000', '$2y$10$gf0Ah1jUg8zYFuUazc4U0eN/XIQ8ch5sTY9zXNfl4f1/u9vUXr70y',    NOW() - INTERVAL 40 DAY),
 (2, 'seller',   'active',  'Wanjiku Kamau',      'wanjiku@sanaaeshop.co.ke',  '+254711111111', '$2y$10$3B2YKRoGOcP0A4LRTbQELODntbVHqIp1HZI7z61MKcnq1SS.zXkLy',   NOW() - INTERVAL 30 DAY),
 (3, 'seller',   'active',  'Otieno Ouma',        'otieno@sanaaeshop.co.ke',   '+254722222222', '$2y$10$3B2YKRoGOcP0A4LRTbQELODntbVHqIp1HZI7z61MKcnq1SS.zXkLy',   NOW() - INTERVAL 28 DAY),
 (4, 'seller',   'active',  'Zawadi Mwangi',      'zawadi@sanaaeshop.co.ke',   '+254733333333', '$2y$10$3B2YKRoGOcP0A4LRTbQELODntbVHqIp1HZI7z61MKcnq1SS.zXkLy',   NOW() - INTERVAL 25 DAY),
 (5, 'customer', 'active',  'Amani Njoroge',      'customer@sanaaeshop.co.ke', '+254744444444', '$2y$10$IMAC5glO7oMJeUlwi.E8eODTEXs0MqtHdTHBndwpWxPPhT19e8K2i', NOW() - INTERVAL 20 DAY),
 (6, 'seller',   'pending', 'Baraka Mutua',       'pending@sanaaeshop.co.ke',  '+254755555555', '$2y$10$3B2YKRoGOcP0A4LRTbQELODntbVHqIp1HZI7z61MKcnq1SS.zXkLy',   NOW() - INTERVAL 1 DAY);

INSERT INTO customer_profiles (user_id, county, town) VALUES (5, 'Nairobi', 'Westlands');
INSERT INTO shipping_addresses (user_id, label, recipient, phone, county, town, address, is_default) VALUES
 (5, 'Home', 'Amani Njoroge', '+254744444444', 'Nairobi', 'Westlands', 'Apt 4B, Rhapta Road', 1);

INSERT INTO categories (id, name, slug, description, image) VALUES
 (1, 'Fashion and Clothing',     'fashion-and-clothing',     'Kitenge, Ankara and contemporary Kenyan designs.', 'demo-fashion.svg'),
 (2, 'Paintings and Artwork',    'paintings-and-artwork',    'Original canvases and prints from Kenyan painters.', 'demo-painting.svg'),
 (3, 'Wood Carvings',            'wood-carvings',            'Hand-carved sculptures in ebony, olive and mahogany.', 'demo-carving.svg'),
 (4, 'Beadwork and Jewellery',   'beadwork-and-jewellery',   'Maasai beadwork, necklaces, bracelets and earrings.', 'demo-beadwork.svg'),
 (5, 'Music and Digital Art',    'music-and-digital-art',    'Albums, beats and digital illustrations.', 'demo-music.svg'),
 (6, 'Handmade Crafts',          'handmade-crafts',          'Baskets, ceramics and home decor.', 'demo-crafts.svg'),
 (7, 'Other Creative Products',  'other-creative-products',  'Everything else our creators dream up.', 'demo-other.svg');

INSERT INTO seller_applications (user_id, full_name, email, phone, county, creative_type, brand_name, description, motivation, portfolio, status, reviewed_by, reviewed_at, created_at) VALUES
 (2, 'Wanjiku Kamau', 'wanjiku@sanaaeshop.co.ke', '+254711111111', 'Kajiado', 'beadwork', 'Mama Wanjiku Beads', 'Traditional Maasai-inspired beadwork made by a cooperative of 12 women.', 'To reach customers outside Kajiado.', '[]', 'approved', 1, NOW() - INTERVAL 29 DAY, NOW() - INTERVAL 30 DAY),
 (3, 'Otieno Ouma', 'otieno@sanaaeshop.co.ke', '+254722222222', 'Kisumu', 'wood_carving', 'Otieno Studio', 'Wood carvings and acrylic paintings inspired by Lake Victoria.', 'I want a steady online storefront for my studio.', '[]', 'approved', 1, NOW() - INTERVAL 27 DAY, NOW() - INTERVAL 28 DAY),
 (4, 'Zawadi Mwangi', 'zawadi@sanaaeshop.co.ke', '+254733333333', 'Nairobi', 'fashion', 'Zawadi Threads', 'Contemporary Kitenge fashion, made to order in Nairobi.', 'To grow my label across East Africa.', '[]', 'approved', 1, NOW() - INTERVAL 24 DAY, NOW() - INTERVAL 25 DAY),
 (6, 'Baraka Mutua', 'pending@sanaaeshop.co.ke', '+254755555555', 'Machakos', 'painting', 'Baraka Canvas', 'Landscape and wildlife acrylic painter based in Machakos.', 'I would like to sell my originals to a wider audience.', '[]', 'pending', NULL, NULL, NOW() - INTERVAL 1 DAY);

INSERT INTO seller_shops (id, user_id, name, slug, description, location, phone, email, status) VALUES
 (1, 2, 'Mama Wanjiku Beads', 'mama-wanjiku-beads', 'A cooperative of 12 Maasai women creating collars, bracelets and earrings, one bead at a time.', 'Kajiado', '+254711111111', 'wanjiku@sanaaeshop.co.ke', 'active'),
 (2, 3, 'Otieno Studio',      'otieno-studio',      'Hand-carved wood sculptures and acrylic paintings inspired by Lake Victoria and the Kenyan savannah.', 'Kisumu', '+254722222222', 'otieno@sanaaeshop.co.ke', 'active'),
 (3, 4, 'Zawadi Threads',     'zawadi-threads',     'Contemporary Kitenge fashion designed and stitched in Nairobi. Bold prints, modern cuts.', 'Nairobi', '+254733333333', 'zawadi@sanaaeshop.co.ke', 'active');

INSERT INTO products (id, shop_id, category_id, name, description, price, stock, is_available, is_featured, status, created_at) VALUES
 (1, 1, 4, 'Maasai Beaded Collar Necklace', 'A statement collar necklace hand-strung with glass beads in terracotta, forest green and ivory. Each piece takes about three days to complete. Adjustable leather tie closure.', 3500, 12, 1, 1, 'approved', NOW() - INTERVAL 20 DAY),
 (2, 1, 4, 'Beaded Drop Earrings', 'Lightweight beaded drop earrings with gold-tone hooks. Perfect for everyday wear or special occasions.', 1200, 25, 1, 0, 'approved', NOW() - INTERVAL 18 DAY),
 (3, 1, 6, 'Sisal Woven Basket (Kiondo)', 'A sturdy hand-woven sisal kiondo with leather handles, dyed with natural pigments. Ideal for shopping or home storage.', 2800, 8, 1, 1, 'approved', NOW() - INTERVAL 15 DAY),
 (4, 2, 3, 'Carved Giraffe Pair - Mahogany', 'A pair of hand-carved mahogany giraffes, polished with natural wax. Height 30cm and 24cm.', 6500, 5, 1, 1, 'approved', NOW() - INTERVAL 14 DAY),
 (5, 2, 2, 'Savannah Sunset - Acrylic on Canvas', 'Original acrylic painting of an acacia tree at sunset. 60 x 80 cm on stretched canvas, ready to hang.', 18000, 1, 1, 1, 'approved', NOW() - INTERVAL 12 DAY),
 (6, 2, 3, 'Ebony Mask Wall Art', 'A hand-carved ebony wall mask inspired by East African ceremonial designs. Includes hanging hook.', 9500, 3, 1, 0, 'approved', NOW() - INTERVAL 10 DAY),
 (7, 3, 1, 'Kitenge Wrap Dress', 'A flattering wrap dress cut from 100% cotton Kitenge fabric, available in sizes S-XL. Made to order within 5 days.', 4800, 15, 1, 1, 'approved', NOW() - INTERVAL 9 DAY),
 (8, 3, 1, 'Ankara Print Bomber Jacket', 'A modern bomber jacket featuring bold Ankara print panels and a fully lined interior.', 7200, 6, 1, 0, 'approved', NOW() - INTERVAL 7 DAY),
 (9, 3, 1, 'Kitenge Tote Bag', 'A roomy lined tote with an inner zip pocket, sewn from leftover Kitenge offcuts to reduce waste.', 1800, 20, 1, 0, 'approved', NOW() - INTERVAL 5 DAY),
 (10, 2, 5, 'Afro-Fusion Beats - Digital Album', 'Ten original instrumental tracks recorded in Kisumu. Download link sent by email after confirmation.', 800, 100, 1, 0, 'approved', NOW() - INTERVAL 4 DAY),
 (11, 1, 4, 'Beaded Bracelet Set (3 pieces)', 'Set of three stackable beaded bracelets in complementary colours.', 1500, 30, 1, 0, 'approved', NOW() - INTERVAL 3 DAY),
 (12, 3, 7, 'Hand-painted Gift Box', 'A hand-painted keepsake box for jewellery or letters. Pending moderation.', 1100, 10, 1, 0, 'pending', NOW() - INTERVAL 1 DAY);

INSERT INTO product_images (product_id, filename, is_primary) VALUES
 (1,'demo-beadwork.svg',1),(2,'demo-jewellery.svg',1),(3,'demo-crafts.svg',1),(4,'demo-carving.svg',1),(5,'demo-painting.svg',1),
 (6,'demo-carving.svg',1),(7,'demo-fashion.svg',1),(8,'demo-fashion.svg',1),(9,'demo-fashion.svg',1),(10,'demo-music.svg',1),
 (11,'demo-beadwork.svg',1),(12,'demo-other.svg',1);

-- One delivered demo order (so the customer can review) and one fresh pending order.
INSERT INTO orders (id, order_number, user_id, customer_name, phone, email, county, town, address, payment_method, payment_status, subtotal, shipping_total, total, status, created_at) VALUES
 (1, 'SE240101DEMO01', 5, 'Amani Njoroge', '+254744444444', 'customer@sanaaeshop.co.ke', 'Nairobi', 'Westlands', 'Apt 4B, Rhapta Road', 'mpesa', 'confirmed', 6000, 600, 6600, 'delivered', NOW() - INTERVAL 10 DAY),
 (2, 'SE240102DEMO02', 5, 'Amani Njoroge', '+254744444444', 'customer@sanaaeshop.co.ke', 'Nairobi', 'Westlands', 'Apt 4B, Rhapta Road', 'cod', 'pending', 1800, 300, 2100, 'pending', NOW() - INTERVAL 1 DAY);
INSERT INTO seller_orders (id, order_id, shop_id, subtotal, shipping_fee, total, status) VALUES
 (1, 1, 1, 1200, 300, 1500, 'delivered'), (2, 1, 3, 4800, 300, 5100, 'delivered'), (3, 2, 3, 1800, 300, 2100, 'pending');
INSERT INTO order_items (order_id, seller_order_id, product_id, product_name, price, quantity, line_total) VALUES
 (1, 1, 2, 'Beaded Drop Earrings', 1200, 1, 1200), (1, 2, 7, 'Kitenge Wrap Dress', 4800, 1, 4800), (2, 3, 9, 'Kitenge Tote Bag', 1800, 1, 1800);
INSERT INTO payments (order_id, method, amount, reference, status, notes, recorded_by) VALUES
 (1, 'mpesa', 6600, 'QWE1A2B3CD', 'confirmed', 'Demo payment', 1), (2, 'cod', 2100, NULL, 'pending', NULL, NULL);
INSERT INTO shipping_details (seller_order_id, courier, tracking_number, dispatched_at, delivered_at) VALUES
 (1, 'Easy Coach Parcel', 'EC-88421', NOW() - INTERVAL 8 DAY, NOW() - INTERVAL 6 DAY), (2, 'Wells Fargo Courier', 'WF-20931', NOW() - INTERVAL 8 DAY, NOW() - INTERVAL 7 DAY);
INSERT INTO reviews (product_id, user_id, rating, comment) VALUES
 (7, 5, 5, 'Beautifully stitched and the print is even better in person. Fits perfectly.'),
 (2, 5, 4, 'Lovely, lightweight earrings. Arrived well packaged.');

INSERT INTO notifications (user_id, title, message, link) VALUES
 (1, 'New seller application', 'Baraka Canvas applied to become a seller.', 'admin/applications.php'),
 (1, 'Product awaiting approval', 'Hand-painted Gift Box needs moderation.', 'admin/products.php?status=pending'),
 (4, 'New order received', 'Order SE240102DEMO02 has items from your shop.', 'seller/orders.php');

-- ---------------------------------------------------------------------------
-- EXTRA DEMO PRODUCTS (3 per category)
-- ---------------------------------------------------------------------------
INSERT IGNORE INTO products (id, shop_id, category_id, name, description, price, stock, is_available, is_featured, status, created_at) VALUES
 (13, 2, 2, 'Mount Kenya at Dawn - Acrylic on Canvas', 'First light over Mount Kenya, painted in warm ochres and deep forest greens. Framed-ready canvas, 60 x 80 cm, signed on the back.', 8500, 3, 1, 1, 'approved', NOW() - INTERVAL 9 DAY),
 (14, 2, 2, 'Kitenge Rhythm - Abstract Canvas', 'A bold abstract inspired by kitenge cloth patterns. Acrylic on stretched canvas, 50 x 70 cm. Ready to hang.', 6200, 4, 1, 0, 'approved', NOW() - INTERVAL 8 DAY),
 (15, 2, 3, 'Olive Wood Salad Servers (Pair)', 'A pair of hand-carved olive wood salad servers, sanded smooth and finished with food-safe oil. No two pairs are the same.', 1600, 20, 1, 0, 'approved', NOW() - INTERVAL 7 DAY),
 (16, 2, 5, 'Nairobi Nights - Lo-fi Beat Pack', 'Twelve original lo-fi and Afro-fusion beats, delivered as a download link by email after payment is confirmed.', 900, 99, 1, 0, 'approved', NOW() - INTERVAL 6 DAY),
 (17, 3, 5, 'Mama Africa - Digital Illustration Print', 'A geometric portrait illustration. Sold as a high-resolution file for printing up to A2, delivered after payment is confirmed.', 1300, 99, 1, 1, 'approved', NOW() - INTERVAL 5 DAY),
 (18, 1, 6, 'Calabash Serving Bowl', 'A dried calabash hand-polished and decorated with burnt patterns. Beautiful as a fruit bowl or centrepiece, about 30 cm wide.', 1900, 10, 1, 0, 'approved', NOW() - INTERVAL 5 DAY),
 (19, 1, 6, 'Terracotta Decor Pot', 'A hand-thrown terracotta pot with a painted geometric band. Suitable for indoor plants, about 25 cm tall.', 2300, 7, 1, 0, 'approved', NOW() - INTERVAL 4 DAY),
 (20, 3, 7, 'Soapstone Keyring Set (3)', 'Three hand-carved Kisii soapstone keyrings in assorted colours. Small, light and a lovely gift.', 750, 40, 1, 0, 'approved', NOW() - INTERVAL 3 DAY),
 (21, 3, 7, 'Recycled Paper Notebook', 'A handmade A5 notebook with a cloth-bound cover and recycled paper pages. 120 pages, lined.', 650, 35, 1, 0, 'approved', NOW() - INTERVAL 2 DAY),
 (22, 1, 7, 'Hand-poured Soy Candle', 'A hand-poured soy wax candle in a terracotta-glazed jar, lightly scented with Kenyan coffee and vanilla. Burns for about 40 hours.', 900, 30, 1, 0, 'approved', NOW() - INTERVAL 1 DAY);

INSERT INTO product_images (product_id, filename, is_primary)
SELECT v.pid, v.fn, 1 FROM (
 SELECT 13 AS pid, 'demo-sunrise.svg' AS fn UNION ALL SELECT 14, 'demo-abstract.svg' UNION ALL SELECT 15, 'demo-spoons.svg'
 UNION ALL SELECT 16, 'demo-beatcover.svg' UNION ALL SELECT 17, 'demo-portrait.svg' UNION ALL SELECT 18, 'demo-calabash.svg'
 UNION ALL SELECT 19, 'demo-pot.svg' UNION ALL SELECT 20, 'demo-keyrings.svg' UNION ALL SELECT 21, 'demo-notebook.svg' UNION ALL SELECT 22, 'demo-candle.svg'
) v WHERE EXISTS (SELECT 1 FROM products p WHERE p.id = v.pid)
  AND NOT EXISTS (SELECT 1 FROM product_images i WHERE i.product_id = v.pid);

-- Real photographs (free Unsplash licence) for demo products
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1743540039517-4616029166fb?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 1 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1615854430736-c9fae5a95083?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 2 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1593278684776-62f6e2dc7604?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 3 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1719169396171-65edece1112c?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 6 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1601653233006-5c9fd30eab12?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 7 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1768212565424-efa3a3852b81?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 9 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1766560360281-d3c264734a1f?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 11 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1565874167200-8c2ce07bd214?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 15 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1620293106076-ad27d651efe3?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 19 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1603905179139-db12ab535ca9?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 22 AND is_primary = 1;

-- Real photographs for the remaining 12 demo products
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1646983830167-e34652b43bef?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 4 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1784944628555-c62ea5df7157?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 5 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1605947919292-7b62afb5e0b8?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 8 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1483412033650-1015ddeb83d1?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 10 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1707944145479-12755f0434d8?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 12 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1646159755791-54e741749028?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 13 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1544733422-251e532ca221?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 14 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1598488035139-bdbb2231ce04?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 16 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1741805190372-26d5e8130aae?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 17 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1651589822716-2bb531112b8a?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 18 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1680487020685-df7e25e2c57a?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 20 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1603188389888-7b80bd0a7e3e?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 21 AND is_primary = 1;

-- ---------------------------------------------------------------------------
-- DELIVERY OPTIONS + RIDERS (couriers, rider applications, demo riders)
-- ---------------------------------------------------------------------------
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
