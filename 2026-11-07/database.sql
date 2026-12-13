CREATE DATABASE forma_shop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE forma_shop;

CREATE TABLE users (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('customer','admin') NOT NULL DEFAULT 'customer'
) ENGINE=InnoDB;

CREATE TABLE categories (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL UNIQUE,
 description TEXT NOT NULL,
 image VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE products (
 id INT AUTO_INCREMENT PRIMARY KEY,
 category_id INT NOT NULL,
 name VARCHAR(100) NOT NULL,
 description TEXT NOT NULL,
 image VARCHAR(255) NOT NULL,
 price DECIMAL(10,2) NOT NULL CHECK(price>0),
 stock INT UNSIGNED NOT NULL,
 FOREIGN KEY(category_id) REFERENCES categories(id)
) ENGINE=InnoDB;

CREATE TABLE orders (
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 recipient VARCHAR(100) NOT NULL,
 phone VARCHAR(25) NOT NULL,
 address VARCHAR(500) NOT NULL,
 total DECIMAL(14,2) NOT NULL,
 payment_method ENUM('COD') NOT NULL DEFAULT 'COD',
 payment_status ENUM('Unpaid','Paid') NOT NULL DEFAULT 'Unpaid',
 status ENUM('Pending','Processing','Shipped','Delivered') NOT NULL DEFAULT 'Pending',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE order_items (
 id INT AUTO_INCREMENT PRIMARY KEY,
 order_id INT NOT NULL,
 product_id INT,
 product_name VARCHAR(100) NOT NULL,
 unit_price DECIMAL(10,2) NOT NULL,
 quantity INT NOT NULL CHECK(quantity>0),
 FOREIGN KEY(order_id) REFERENCES orders(id),
 FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO categories(name,description,image) VALUES
('Chairs','Dining chairs and lounge seating','assets/6.jpg'),
('Lighting','Task lights and hanging shades','assets/7.jpg'),
('Sofas','Upholstered seating for shared spaces','assets/4.jpg'),
('Decor','Finishing touches for shelves and tables','assets/8.jpg');

INSERT INTO products(category_id,name,description,image,price,stock) VALUES
(1,'Linen dining chair','A curved back and padded seat in soft oatmeal upholstery.','assets/6.jpg',85,12),
(2,'Dome pendant','A warm metal shade that directs light down onto your dining table. Sold individually.','assets/7.jpg',64,10),
(3,'Clay sofa','A deep two-seat sofa in burnt orange fabric with solid wood feet.','assets/4.jpg',420,4),
(4,'Bud vase set','Two slim white ceramic vases for single stems.','assets/8.jpg',24,16),
(1,'Marigold armchair','A high back, tapered legs and mustard upholstery for a reading corner.','assets/2.jpg',160,5),
(2,'Studio task lamp','Adjust the black metal shade to focus light on your desk.','assets/3.jpg',45,7),
(3,'Harbor sofa','A buttoned back and grey upholstery with room for three.','assets/9.jpg',495,3),
(1,'Pearl accent chair','An ivory tufted chair with a rounded back.','assets/1.jpg',125,6),
(2,'Porcelain pendant','A white pendant with a wide shade for a kitchen counter.','assets/11.jpg',52,9);
