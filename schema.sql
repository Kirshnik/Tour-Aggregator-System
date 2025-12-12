-- MySQL schema for Safari Tours
CREATE DATABASE IF NOT EXISTS safari_travel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE safari_travel;

-- Drop tables if re-running locally (dev convenience)
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS tours;
DROP TABLE IF EXISTS companies;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- Users (simple email/password auth with PHP sessions)
CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(150) NOT NULL,
  email VARCHAR(200) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  phone VARCHAR(50) DEFAULT NULL,
  is_admin TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Tour companies
CREATE TABLE companies (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(200) NOT NULL,
  contact_email VARCHAR(200) DEFAULT NULL,
  phone VARCHAR(50) DEFAULT NULL,
  rating DECIMAL(3,2) DEFAULT 0.0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Tours enriched to support Buupass-like search and comparison
CREATE TABLE tours (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  company_id INT UNSIGNED NOT NULL,
  title VARCHAR(200) NOT NULL,
  destination VARCHAR(200) NOT NULL,
  tour_type ENUM('group','personal') NOT NULL DEFAULT 'group',
  price_kes INT UNSIGNED NOT NULL,
  duration_days INT UNSIGNED NOT NULL,
  available_spots INT UNSIGNED NOT NULL DEFAULT 0,
  date_start DATE DEFAULT NULL,
  date_end DATE DEFAULT NULL,
  hero_image_url VARCHAR(500) DEFAULT NULL,
  description TEXT,
  rating DECIMAL(3,2) DEFAULT 0.0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_destination (destination),
  INDEX idx_company (company_id),
  INDEX idx_type (tour_type),
  INDEX idx_dates (date_start, date_end),
  CONSTRAINT fk_tours_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
);

-- Bookings
CREATE TABLE bookings (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  tour_id INT UNSIGNED NOT NULL,
  num_people INT UNSIGNED NOT NULL DEFAULT 1,
  total_amount_kes INT UNSIGNED NOT NULL,
  status ENUM('pending','paid','failed','cancelled') NOT NULL DEFAULT 'pending',
  approval_status ENUM('pending','approved','declined') NOT NULL DEFAULT 'pending',
  customer_phone VARCHAR(50) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_bookings_tour FOREIGN KEY (tour_id) REFERENCES tours(id) ON DELETE CASCADE
);

-- Payments (M-Pesa Daraja tracking)
CREATE TABLE payments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  provider VARCHAR(50) NOT NULL DEFAULT 'mpesa',
  amount_kes INT UNSIGNED NOT NULL,
  mpesa_checkout_request_id VARCHAR(100) DEFAULT NULL,
  mpesa_merchant_request_id VARCHAR(100) DEFAULT NULL,
  mpesa_receipt VARCHAR(100) DEFAULT NULL,
  result_code INT DEFAULT NULL,
  result_desc VARCHAR(255) DEFAULT NULL,
  status ENUM('pending','success','failed') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
);

-- Seed three companies
INSERT INTO companies (name, contact_email, phone, rating) VALUES
('African Adventures Co.', 'info@africanadventures.com', '+254700123456', 4.80),
('Safari Dreams Ltd.', 'bookings@safaridreams.co.ke',  '+254722987654', 4.90),
('Wild Kenya Safaris',  'tours@wildkenya.com',         '+254733456789', 4.70),
('Serengeti Specialists','hello@serengetispec.com',     '+255710111222', 4.65),
('Mara Bush Camps',      'info@marabushcamps.com',      '+254719222333', 4.85),
('East African Expeditions','team@eae.co.ke',           '+254728444555', 4.60);

-- Seed tours (KSH pricing)
INSERT INTO tours (company_id, title, destination, tour_type, price_kes, duration_days, available_spots, date_start, date_end, hero_image_url, description, rating) VALUES
-- African Adventures Co. (1)
(1, 'Maasai Mara Great Migration', 'Maasai Mara, Kenya', 'group', 169000, 5, 12, NULL, NULL, 'src/assets/safari-elephants.jpg', 'Great Migration with expert guides and luxury tented camps.', 4.80),
(1, 'Amboseli Elephant Trails', 'Amboseli, Kenya', 'group', 125000, 4, 10, NULL, NULL, 'src/assets/safari-elephants.jpg', 'Elephants and Kilimanjaro views.', 4.60),
(1, 'Samburu Special Five', 'Samburu, Kenya', 'personal', 210000, 4, 6, NULL, NULL, 'src/assets/safari-hero.jpg', 'Unique Samburu Five species.', 4.70),
(1, 'Tsavo East Discovery', 'Tsavo, Kenya', 'group', 149000, 6, 8, NULL, NULL, 'src/assets/safari-hero.jpg', 'Red elephants and diverse landscapes.', 4.55),
(1, 'Lake Nakuru Flamingos', 'Nakuru, Kenya', 'group', 98000, 3, 14, NULL, NULL, 'src/assets/safari-lions.jpg', 'Flamingos and rhinos in Nakuru.', 4.50),
-- Safari Dreams Ltd. (2)
(2, 'Serengeti Big Five Experience', 'Serengeti, Tanzania', 'personal', 324000, 7, 4, NULL, NULL, 'src/assets/safari-lions.jpg', 'Private safari through Serengeti with exclusive lodges.', 4.90),
(2, 'Ngorongoro Crater Adventure', 'Ngorongoro, Tanzania', 'group', 150000, 3, 12, NULL, NULL, 'src/assets/safari-lions.jpg', 'Explore the volcanic caldera.', 4.65),
(2, 'Tarangire Baobab Safari', 'Tarangire, Tanzania', 'group', 130000, 3, 10, NULL, NULL, 'src/assets/safari-elephants.jpg', 'Baobabs and elephant herds.', 4.55),
(2, 'Lake Manyara Tree Lions', 'Manyara, Tanzania', 'personal', 185000, 2, 6, NULL, NULL, 'src/assets/safari-hero.jpg', 'Tree-climbing lions and birds.', 4.60),
(2, 'Ruaha Wild South', 'Ruaha, Tanzania', 'group', 220000, 5, 8, NULL, NULL, 'src/assets/safari-lions.jpg', 'Remote southern circuit.', 4.50),
-- Wild Kenya Safaris (3)
(3, 'Amboseli Elephant Paradise', 'Amboseli, Kenya', 'group', 117000, 4, 10, NULL, NULL, 'src/assets/safari-elephants.jpg', 'Up close with elephant herds.', 4.70),
(3, 'Maasai Mara Budget Safari', 'Maasai Mara, Kenya', 'group', 99000, 3, 16, NULL, NULL, 'src/assets/safari-hero.jpg', 'Affordable Mara adventure.', 4.40),
(3, 'Tsavo West Springs', 'Tsavo, Kenya', 'group', 135000, 4, 9, NULL, NULL, 'src/assets/safari-hero.jpg', 'Mzima Springs and lava flows.', 4.45),
(3, 'Aberdare Highlands', 'Aberdare, Kenya', 'personal', 160000, 3, 5, NULL, NULL, 'src/assets/safari-lions.jpg', 'Mist forests and waterfalls.', 4.35),
(3, 'Meru Big Cat Country', 'Meru, Kenya', 'group', 140000, 4, 7, NULL, NULL, 'src/assets/safari-elephants.jpg', 'Historic Elsa''s Kopje region.', 4.42),
-- Serengeti Specialists (4)
(4, 'Classic Serengeti Safari', 'Serengeti, Tanzania', 'group', 182000, 5, 12, NULL, NULL, 'src/assets/safari-lions.jpg', 'Follow the Great Migration.', 4.60),
(4, 'Northern Serengeti Crossings', 'Serengeti, Tanzania', 'personal', 350000, 6, 4, NULL, NULL, 'src/assets/safari-hero.jpg', 'Mara River crossings focus.', 4.75),
(4, 'Central Serengeti Plains', 'Serengeti, Tanzania', 'group', 165000, 4, 10, NULL, NULL, 'src/assets/safari-elephants.jpg', 'Endless savanna and cats.', 4.55),
(4, 'Ndutu Calving Season', 'Ndutu, Tanzania', 'group', 195000, 5, 9, NULL, NULL, 'src/assets/safari-hero.jpg', 'Wildebeest calves and predators.', 4.70),
(4, 'Serengeti Balloon Dawn', 'Serengeti, Tanzania', 'personal', 280000, 2, 6, NULL, NULL, 'src/assets/safari-lions.jpg', 'Balloon ride and game drives.', 4.65),
-- Mara Bush Camps (5)
(5, 'Luxury Mara Experience', 'Maasai Mara, Kenya', 'personal', 234000, 4, 6, NULL, NULL, 'src/assets/safari-lions.jpg', 'Private conservancies access.', 4.90),
(5, 'Mara Night Drives', 'Maasai Mara, Kenya', 'personal', 260000, 3, 4, NULL, NULL, 'src/assets/safari-hero.jpg', 'Exclusive night game drives.', 4.85),
(5, 'Mara Conservancy Trails', 'Maasai Mara, Kenya', 'group', 175000, 4, 10, NULL, NULL, 'src/assets/safari-elephants.jpg', 'Low-traffic conservancies.', 4.78),
(5, 'Mara Family Safari', 'Maasai Mara, Kenya', 'group', 149000, 4, 12, NULL, NULL, 'src/assets/safari-hero.jpg', 'Family-friendly experiences.', 4.72),
(5, 'Mara Sunrise Photographers', 'Maasai Mara, Kenya', 'personal', 270000, 3, 5, NULL, NULL, 'src/assets/safari-lions.jpg', 'Photo-focused guidance.', 4.80),
-- East African Expeditions (6)
(6, 'Samburu Northern Wonders', 'Samburu, Kenya', 'personal', 156000, 4, 6, NULL, NULL, 'src/assets/safari-elephants.jpg', 'Unique northern species.', 4.50),
(6, 'Laikipia Conservancy Trails', 'Laikipia, Kenya', 'group', 168000, 4, 8, NULL, NULL, 'src/assets/safari-hero.jpg', 'Rhinos and arid landscapes.', 4.55),
(6, 'Mount Kenya Foothills', 'Mount Kenya, Kenya', 'group', 120000, 3, 10, NULL, NULL, 'src/assets/safari-lions.jpg', 'Forest and alpine moorland.', 4.40),
(6, 'Ol Pejeta Big Five', 'Nanyuki, Kenya', 'group', 172000, 3, 10, NULL, NULL, 'src/assets/safari-hero.jpg', 'Famous rhino sanctuary.', 4.62),
(6, 'Samburu Cultural Encounter', 'Samburu, Kenya', 'personal', 140000, 2, 6, NULL, NULL, 'src/assets/safari-elephants.jpg', 'Cultural immersion and dances.', 4.48);


