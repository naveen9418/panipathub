CREATE DATABASE IF NOT EXISTS panipathub_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE panipathub_db;
CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(190) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  phone VARCHAR(20),
  password_hash VARCHAR(255) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE admin_users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(190) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('owner','manager','staff') NOT NULL DEFAULT 'staff',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE password_resets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  used_at DATETIME,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  identifier VARCHAR(190) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  KEY(identifier,ip,created_at),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE user_addresses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  name VARCHAR(190) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  address VARCHAR(500) NOT NULL,
  city VARCHAR(100) NOT NULL,
  state VARCHAR(100) NOT NULL,
  pincode CHAR(6) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  parent_id INT UNSIGNED NULL, FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE RESTRICT,
  name VARCHAR(190) NOT NULL,
  slug VARCHAR(190) NOT NULL UNIQUE,
  image_path VARCHAR(255),
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  seo_title VARCHAR(190),
  seo_description VARCHAR(320),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE brands (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(190) NOT NULL,
  slug VARCHAR(190) NOT NULL UNIQUE,
  logo_path VARCHAR(255),
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NOT NULL, FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
  brand_id INT UNSIGNED NULL, FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE SET NULL,
  name VARCHAR(190) NOT NULL,
  slug VARCHAR(190) NOT NULL UNIQUE,
  sku VARCHAR(80) NOT NULL UNIQUE,
  short_description VARCHAR(500),
  description TEXT,
  mrp DECIMAL(12,2) NOT NULL DEFAULT 0,
  selling_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  gst_rate DECIMAL(5,2) NOT NULL DEFAULT 18,
  hsn_code VARCHAR(10),
  item_condition ENUM('new','refurbished','used') NOT NULL DEFAULT 'new',
  warranty VARCHAR(190),
  status ENUM('draft','active','archived') NOT NULL DEFAULT 'draft',
  is_bestseller TINYINT(1) NOT NULL DEFAULT 0,
  seo_title VARCHAR(190),
  seo_description VARCHAR(320),
  keywords VARCHAR(500),
  KEY(status,created_at),
  KEY(selling_price),
  FULLTEXT(name,keywords),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE product_images (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL, FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  path VARCHAR(255) NOT NULL,
  alt_text VARCHAR(190),
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE product_attributes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL, FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  name VARCHAR(190) NOT NULL,
  value VARCHAR(500) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE inventory (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL, FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  quantity INT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE(product_id),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE carts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  session_token CHAR(64) UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE cart_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cart_id INT UNSIGNED NOT NULL, FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE CASCADE,
  product_id INT UNSIGNED NOT NULL, FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  quantity INT UNSIGNED NOT NULL DEFAULT 1,
  UNIQUE(cart_id,product_id),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE wishlists (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE(user_id),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE wishlist_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  wishlist_id INT UNSIGNED NOT NULL, FOREIGN KEY (wishlist_id) REFERENCES wishlists(id) ON DELETE CASCADE,
  product_id INT UNSIGNED NOT NULL, FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  UNIQUE(wishlist_id,product_id),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE coupons (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL UNIQUE,
  type ENUM('flat','percent') NOT NULL,
  value DECIMAL(12,2) NOT NULL DEFAULT 0,
  min_order DECIMAL(12,2) NOT NULL DEFAULT 0,
  usage_limit INT UNSIGNED,
  starts_at DATETIME,
  ends_at DATETIME,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE shipping_methods (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(190) NOT NULL,
  charge DECIMAL(12,2) NOT NULL DEFAULT 0,
  free_above DECIMAL(12,2) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
  order_number VARCHAR(30) NOT NULL UNIQUE,
  status ENUM('pending','confirmed','packed','shipped','delivered','cancelled','returned') NOT NULL DEFAULT 'pending',
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount DECIMAL(12,2) NOT NULL DEFAULT 0,
  gst_total DECIMAL(12,2) NOT NULL DEFAULT 0,
  shipping DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  billing_address TEXT NOT NULL,
  shipping_address TEXT NOT NULL,
  shipping_method_id INT UNSIGNED NULL, FOREIGN KEY (shipping_method_id) REFERENCES shipping_methods(id) ON DELETE SET NULL,
  tracking_number VARCHAR(100),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE order_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL, FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  product_id INT UNSIGNED NULL, FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
  product_name VARCHAR(190) NOT NULL,
  sku VARCHAR(80) NOT NULL,
  unit_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  gst_rate DECIMAL(5,2) NOT NULL,
  hsn_code VARCHAR(10),
  quantity INT UNSIGNED NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL, FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE RESTRICT,
  gateway_order_id VARCHAR(100) NOT NULL UNIQUE,
  gateway_payment_id VARCHAR(100) UNIQUE,
  amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  status ENUM('created','paid','failed','refunded') NOT NULL DEFAULT 'created',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE coupon_usage (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  coupon_id INT UNSIGNED NOT NULL, FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE CASCADE,
  user_id INT UNSIGNED NOT NULL, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  order_id INT UNSIGNED NOT NULL, FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  UNIQUE(coupon_id,order_id),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE product_reviews (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL, FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  user_id INT UNSIGNED NOT NULL, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  rating TINYINT UNSIGNED NOT NULL CHECK (rating BETWEEN 1 AND 5),
  body TEXT,
  is_approved TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE(product_id,user_id),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE product_questions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL, FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  user_id INT UNSIGNED NOT NULL, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  question TEXT NOT NULL,
  answer TEXT,
  is_approved TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE banners (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(190) NOT NULL,
  placement VARCHAR(40) NOT NULL,
  image_path VARCHAR(255),
  mobile_image_path VARCHAR(255),
  link VARCHAR(255),
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE homepage_sections (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  section_key VARCHAR(60) NOT NULL UNIQUE,
  title VARCHAR(190) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE site_settings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(100) NOT NULL UNIQUE,
  setting_value TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE activity_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id INT UNSIGNED NULL, FOREIGN KEY (admin_id) REFERENCES admin_users(id) ON DELETE SET NULL,
  action VARCHAR(190) NOT NULL,
  ip VARCHAR(45),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
INSERT INTO categories (parent_id,name,slug,image_path,sort_order) VALUES (NULL,'Laptops','laptops','assets/images/categories/laptops.webp',0);
INSERT INTO categories (parent_id,name,slug,image_path,sort_order) VALUES (NULL,'Desktop Computers','desktop-computers','assets/images/categories/desktop-computers.webp',1);
INSERT INTO categories (parent_id,name,slug,image_path,sort_order) VALUES (NULL,'Refurbished Computers','refurbished-computers','assets/images/categories/refurbished-computers.webp',2);
INSERT INTO categories (parent_id,name,slug,image_path,sort_order) VALUES (NULL,'Computer Components','computer-components','assets/images/categories/computer-components.webp',3);
INSERT INTO categories (parent_id,name,slug,image_path,sort_order) VALUES (NULL,'Monitors','monitors','assets/images/categories/monitors.webp',4);
INSERT INTO categories (parent_id,name,slug,image_path,sort_order) VALUES (NULL,'Printers','printers','assets/images/categories/printers.webp',5);
INSERT INTO categories (parent_id,name,slug,image_path,sort_order) VALUES (NULL,'Networking Products','networking-products','assets/images/categories/networking-products.webp',6);
INSERT INTO categories (parent_id,name,slug,image_path,sort_order) VALUES (NULL,'Computer Accessories','computer-accessories','assets/images/categories/computer-accessories.webp',7);
INSERT INTO categories (parent_id,name,slug,image_path,sort_order) VALUES (NULL,'CCTV Cameras','cctv-cameras','assets/images/categories/cctv-cameras.webp',8);
INSERT INTO categories (parent_id,name,slug,image_path,sort_order) VALUES (NULL,'UPS and Power Backup','ups-power-backup','assets/images/categories/ups-power-backup.webp',9);
INSERT INTO categories (parent_id,name,slug,image_path,sort_order) VALUES (NULL,'Servers and Storage','servers-storage','assets/images/categories/servers-storage.webp',10);
INSERT INTO categories (parent_id,name,slug,image_path,sort_order) VALUES (NULL,'Software and Licences','software-licences','assets/images/categories/software-licences.webp',11);
SET @p=(SELECT id FROM categories WHERE slug='computer-components');
INSERT INTO categories (parent_id,name,slug,image_path,sort_order) VALUES (@p,'Processors','processors','assets/images/categories/processors.webp',0);
INSERT INTO categories (parent_id,name,slug,image_path,sort_order) VALUES (@p,'Motherboards','motherboards','assets/images/categories/motherboards.webp',1);
INSERT INTO categories (parent_id,name,slug,image_path,sort_order) VALUES (@p,'RAM','ram','assets/images/categories/ram.webp',2);
INSERT INTO categories (parent_id,name,slug,image_path,sort_order) VALUES (@p,'Graphics Cards','graphics-cards','assets/images/categories/graphics-cards.webp',3);
INSERT INTO categories (parent_id,name,slug,image_path,sort_order) VALUES (@p,'SSD and HDD','ssd-hdd','assets/images/categories/ssd-hdd.webp',4);
SET @p=(SELECT id FROM categories WHERE slug='networking-products');
INSERT INTO categories (parent_id,name,slug,image_path,sort_order) VALUES (@p,'Routers and Switches','routers-switches','assets/images/categories/routers-switches.webp',0);
INSERT INTO categories (parent_id,name,slug,image_path,sort_order) VALUES (@p,'Wi-Fi Adapters','wi-fi-adapters','assets/images/categories/wi-fi-adapters.webp',1);
INSERT INTO categories (parent_id,name,slug,image_path,sort_order) VALUES (@p,'Cables and Connectors','cables-connectors','assets/images/categories/cables-connectors.webp',2);
SET @p=(SELECT id FROM categories WHERE slug='computer-accessories');
INSERT INTO categories (parent_id,name,slug,image_path,sort_order) VALUES (@p,'Keyboards and Mouse','keyboards-mouse','assets/images/categories/keyboards-mouse.webp',0);
SET @p=(SELECT id FROM categories WHERE slug='cctv-cameras');
INSERT INTO categories (parent_id,name,slug,image_path,sort_order) VALUES (@p,'DVR and NVR','dvr-nvr','assets/images/categories/dvr-nvr.webp',0);
