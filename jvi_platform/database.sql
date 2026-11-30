-- =============================================================
--  Joint Ventures Investment - Customer & Agent Management Platform
--  Final Project (continuation of Assignment 1 "auth_portal")
--  Import this file once in phpMyAdmin (Import tab).
--  It creates the database, all tables and some sample data.
-- =============================================================
CREATE DATABASE IF NOT EXISTS jvi_platform
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE jvi_platform;

-- Members (extended from Assignment 1's users table)
CREATE TABLE IF NOT EXISTS users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  full_name     VARCHAR(100) NOT NULL,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  email         VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          VARCHAR(20)  NOT NULL DEFAULT 'member',   -- member | mentor | admin
  skill_level   VARCHAR(20)  NOT NULL DEFAULT 'beginner', -- beginner | intermediate | advanced
  interests     VARCHAR(255) NOT NULL DEFAULT '',         -- comma-separated topic list
  bio           TEXT NULL,
  location      VARCHAR(100) NULL,
  avatar        VARCHAR(255) NULL,                        -- file name inside uploads/avatars
  is_active     TINYINT      NOT NULL DEFAULT 1,
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  last_login    DATETIME NULL
);

-- Every successful login (used for engagement reports)
CREATE TABLE IF NOT EXISTS login_log (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  user_id      INT NOT NULL,
  logged_in_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Product demos, workshops, training sessions and customer events
CREATE TABLE IF NOT EXISTS events (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(150) NOT NULL,
  description TEXT NOT NULL,
  type        VARCHAR(20)  NOT NULL DEFAULT 'event',      -- event | workshop | training
  topic       VARCHAR(50)  NOT NULL DEFAULT '',
  location    VARCHAR(150) NOT NULL,
  starts_at   DATETIME NOT NULL,
  ends_at     DATETIME NOT NULL,
  capacity    INT NOT NULL DEFAULT 30,
  created_by  INT NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS event_registrations (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  event_id      INT NOT NULL,
  user_id       INT NOT NULL,
  status        VARCHAR(20) NOT NULL DEFAULT 'registered', -- registered | attended | cancelled
  registered_at DATETIME NOT NULL,
  UNIQUE (event_id, user_id),
  FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE
);

-- Library of product manuals, guides and training materials
CREATE TABLE IF NOT EXISTS resources (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(150) NOT NULL,
  summary     VARCHAR(255) NOT NULL,
  body        TEXT NULL,
  type        VARCHAR(20)  NOT NULL DEFAULT 'tutorial',   -- tutorial | video | document | link
  topic       VARCHAR(50)  NOT NULL,
  level       VARCHAR(20)  NOT NULL DEFAULT 'beginner',
  url         VARCHAR(255) NULL,
  created_by  INT NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Training progress: one row per member per resource
CREATE TABLE IF NOT EXISTS resource_progress (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT NOT NULL,
  resource_id INT NOT NULL,
  status      VARCHAR(20) NOT NULL DEFAULT 'in_progress', -- in_progress | completed
  updated_at  DATETIME NOT NULL,
  UNIQUE (user_id, resource_id),
  FOREIGN KEY (user_id)     REFERENCES users(id)     ON DELETE CASCADE,
  FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE CASCADE
);

-- Discussion board
CREATE TABLE IF NOT EXISTS forum_threads (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NOT NULL,
  title      VARCHAR(150) NOT NULL,
  body       TEXT NOT NULL,
  topic      VARCHAR(50) NOT NULL DEFAULT 'General',
  is_pinned  TINYINT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS forum_posts (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  thread_id  INT NOT NULL,
  user_id    INT NOT NULL,
  body       TEXT NOT NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (thread_id) REFERENCES forum_threads(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)   REFERENCES users(id)         ON DELETE CASCADE
);

-- Mentorship connections between senior staff (electricians/agents) and new members
CREATE TABLE IF NOT EXISTS mentorships (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  mentor_id  INT NOT NULL,
  mentee_id  INT NOT NULL,
  message    TEXT NULL,
  status     VARCHAR(20) NOT NULL DEFAULT 'pending',      -- pending | accepted | declined | ended
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (mentor_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (mentee_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Products sold by Joint Ventures Investment (price in New Leones)
CREATE TABLE IF NOT EXISTS products (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(150) NOT NULL,
  category    VARCHAR(50)  NOT NULL,
  description TEXT NOT NULL,
  price       DECIMAL(12,2) NOT NULL DEFAULT 0,
  stock       INT NOT NULL DEFAULT 0,
  image       VARCHAR(255) NULL,                          -- file name inside uploads/products
  is_featured TINYINT NOT NULL DEFAULT 0,
  created_by  INT NULL,
  created_at  DATETIME NOT NULL,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Customer orders; each order has its own chat with the sales team
CREATE TABLE IF NOT EXISTS orders (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  user_id        INT NOT NULL,
  product_id     INT NULL,
  product_name   VARCHAR(150) NOT NULL,                   -- kept even if the product is later deleted
  quantity       INT NOT NULL DEFAULT 1,
  unit_price     DECIMAL(12,2) NOT NULL,
  total          DECIMAL(12,2) NOT NULL,
  delivery       VARCHAR(20) NOT NULL DEFAULT 'pickup',   -- pickup | delivery
  address        VARCHAR(255) NULL,
  phone          VARCHAR(30)  NOT NULL,
  payment_method VARCHAR(30)  NOT NULL,                   -- cash | orange_money | afrimoney | bank_transfer
  status         VARCHAR(20)  NOT NULL DEFAULT 'pending',  -- pending | confirmed | paid | ready | completed | cancelled
  stock_taken    TINYINT NOT NULL DEFAULT 0,              -- 1 once stock has been reduced for this order
  created_at     DATETIME NOT NULL,
  updated_at     DATETIME NOT NULL,
  FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS order_messages (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  order_id   INT NOT NULL,
  user_id    INT NOT NULL,
  body       TEXT NOT NULL,
  is_read    TINYINT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE
);

-- In-app payments for orders
CREATE TABLE IF NOT EXISTS payments (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  order_id   INT NOT NULL,
  user_id    INT NOT NULL,
  amount     DECIMAL(12,2) NOT NULL,
  method     VARCHAR(30)  NOT NULL,                       -- orange_money | afrimoney | card
  account    VARCHAR(30)  NOT NULL,                       -- masked phone or card number, e.g. ****3456
  reference  VARCHAR(40)  NOT NULL UNIQUE,
  status     VARCHAR(20)  NOT NULL DEFAULT 'successful',  -- successful | failed
  created_at DATETIME NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE
);

-- =============================================================
--  Sample data
--  Admin login:   admin  / Admin@123
--  Member logins: aminata, fatmata, mariama, isatu, kadiatu / Member@123
-- =============================================================
INSERT INTO users (id, full_name, username, email, password_hash, role, skill_level, interests, bio, location, created_at, last_login) VALUES
(1, 'Platform Admin',   'admin',   'admin@jvi-sl.com',          '$2y$10$SEwcdf5qobqgjnzraD5R9uU6jCvgMeXf35WG8zzSOofLyCaK5aJmy', 'admin',  'advanced',     'Money Transfer,Solar & Inverters,Customer Service', 'Runs the Joint Ventures Investment platform.', 'Freetown', '2026-09-01 09:00:00', NULL),
(2, 'Aminata Kamara',   'aminata', 'aminata@example.com',       '$2y$10$LQMucoag09iswyB27sV9oevmweoVIOZOaN1K4uEjyVKsOGrzZnOmi', 'mentor', 'advanced',     'Solar & Inverters,Wiring & Installation,Electrical Safety', 'Senior electrician with 10 years of solar and house-wiring experience. Happy to guide new technicians.', 'Freetown', '2026-09-03 10:00:00', NULL),
(3, 'Fatmata Sesay',    'fatmata', 'fatmata@example.com',       '$2y$10$LQMucoag09iswyB27sV9oevmweoVIOZOaN1K4uEjyVKsOGrzZnOmi', 'mentor', 'advanced',     'Money Transfer,Mobile Money,Customer Service', 'Branch supervisor for money transfers in Bo. I train new agents on compliance and customer care.', 'Bo', '2026-09-05 11:00:00', NULL),
(4, 'Mariama Bangura',  'mariama', 'mariama@example.com',       '$2y$10$LQMucoag09iswyB27sV9oevmweoVIOZOaN1K4uEjyVKsOGrzZnOmi', 'member', 'beginner',     'Solar & Inverters,Wiring & Installation,Electrical Safety', 'Apprentice electrician learning solar installation for homes and small shops.', 'Freetown', '2026-10-02 14:00:00', NULL),
(5, 'Isatu Conteh',     'isatu',   'isatu@example.com',         '$2y$10$LQMucoag09iswyB27sV9oevmweoVIOZOaN1K4uEjyVKsOGrzZnOmi', 'member', 'intermediate', 'Money Transfer,Mobile Money,Customer Service', 'New money transfer agent at our Makeni outlet.', 'Makeni', '2026-10-10 09:30:00', NULL),
(6, 'Kadiatu Koroma',   'kadiatu', 'kadiatu@example.com',       '$2y$10$LQMucoag09iswyB27sV9oevmweoVIOZOaN1K4uEjyVKsOGrzZnOmi', 'member', 'beginner',     'Generators,Appliances,Customer Service', 'Shop owner in Kenema buying generators and appliances for resale.', 'Kenema', '2026-11-01 16:00:00', NULL);

INSERT INTO login_log (user_id, logged_in_at) VALUES
(2,'2026-10-04 09:00:00'),(2,'2026-10-20 09:00:00'),(2,'2026-11-12 09:00:00'),
(3,'2026-10-06 10:00:00'),(3,'2026-11-15 10:00:00'),
(4,'2026-10-03 18:00:00'),(4,'2026-10-18 18:00:00'),(4,'2026-11-05 18:00:00'),(4,'2026-11-20 18:00:00'),
(5,'2026-10-11 12:00:00'),(5,'2026-11-09 12:00:00'),
(6,'2026-11-02 17:00:00'),(6,'2026-11-21 17:00:00');

INSERT INTO events (id, title, description, type, topic, location, starts_at, ends_at, capacity, created_by) VALUES
(1, 'Home Solar Kit Demo Day', 'See our solar panels, inverters and batteries in action. Learn how to size a system for your home or shop and get installation quotes on the day.', 'workshop', 'Solar & Inverters', 'JVI Showroom, Freetown', '2026-12-12 09:00:00', '2026-12-12 17:00:00', 40, 1),
(2, 'Safe House Wiring Training (Week 1)', 'Three evenings of hands-on practice: reading wiring diagrams, choosing cable sizes, fitting sockets and breakers safely.', 'training', 'Wiring & Installation', 'JVI Training Room, Freetown', '2026-12-03 18:00:00', '2026-12-05 20:00:00', 25, 1),
(3, 'Customer Open Day & Product Launch', 'Meet our team, see new appliances and generators, and enjoy special prices and money transfer promotions.', 'event', 'Appliances', 'JVI Showroom, Freetown', '2027-01-16 10:00:00', '2027-01-16 16:00:00', 80, 1),
(4, 'Money Transfer Agent Compliance Training', 'Customer ID checks, record keeping, fraud warning signs and anti-money-laundering rules for all transfer agents.', 'training', 'Money Transfer', 'Online (Google Meet)', '2027-01-23 10:00:00', '2027-01-23 13:00:00', 50, 1),
(5, 'Generator Care & Maintenance Workshop', 'Servicing, fuel safety, changeover switches and common faults for petrol and diesel generators.', 'workshop', 'Generators', 'JVI Outlet, Bo', '2027-02-06 10:00:00', '2027-02-06 15:00:00', 30, 1),
(6, 'Electrical Safety Basics', 'Weekly session for new staff and apprentices: PPE, isolation, earthing and first aid for electric shock.', 'training', 'Electrical Safety', 'JVI Training Room, Freetown', '2026-10-17 15:00:00', '2026-10-17 17:00:00', 25, 1),
(7, 'Mobile Money & Customer Service Clinic', 'Supervisors review real transfer cases and help agents serve customers faster and more accurately.', 'event', 'Customer Service', 'Online (Zoom)', '2026-11-07 14:00:00', '2026-11-07 16:00:00', 40, 1);

INSERT INTO event_registrations (event_id, user_id, status, registered_at) VALUES
(6,4,'attended','2026-10-05 10:00:00'),(6,5,'attended','2026-10-12 10:00:00'),(6,2,'attended','2026-10-05 10:00:00'),
(7,4,'attended','2026-11-01 10:00:00'),(7,6,'attended','2026-11-02 10:00:00'),(7,5,'registered','2026-11-03 10:00:00'),
(1,4,'registered','2026-11-20 10:00:00'),(1,6,'registered','2026-11-21 10:00:00'),(1,2,'registered','2026-11-12 10:00:00'),
(2,4,'registered','2026-11-20 10:00:00'),(2,6,'registered','2026-11-21 10:00:00'),
(4,5,'registered','2026-11-09 10:00:00');

INSERT INTO resources (id, title, summary, body, type, topic, level, url, created_by) VALUES
(1, 'Sizing a Home Solar System', 'Work out how many panels, batteries and what inverter size a home needs.', 'List every appliance and its watts, add up daily use in watt-hours, then choose panels and batteries with a safety margin. Worked examples for a one-room shop and a family home.', 'tutorial', 'Solar & Inverters', 'beginner', NULL, 1),
(2, 'Electrical Safety on Every Job', 'PPE, isolating the supply and testing before you touch.', 'Always switch off and lock the supply, test that the circuit is dead, wear insulated gloves and boots, and never work alone on live equipment.', 'document', 'Electrical Safety', 'beginner', NULL, 1),
(3, 'House Wiring Step by Step', 'Plan circuits, choose cable sizes and fit sockets, switches and breakers.', 'Draw the floor plan, mark every light and socket, group them into circuits, then pick cable sizes and breaker ratings for each circuit.', 'tutorial', 'Wiring & Installation', 'beginner', NULL, 1),
(4, 'Inverter and Battery Troubleshooting', 'Find and fix the most common inverter and battery faults.', 'Check battery voltage and terminals first, then overload and low-battery alarms. A fault table explains each warning light.', 'document', 'Solar & Inverters', 'intermediate', NULL, 1),
(5, 'Sending a Money Transfer: Agent Guide', 'Every step from checking ID to giving the customer a receipt.', 'Verify the sender''s ID, confirm the receiver''s details, count cash twice, enter the transfer, and give the customer the reference number and receipt.', 'tutorial', 'Money Transfer', 'beginner', NULL, 1),
(6, 'Mobile Money Cash-In and Cash-Out', 'Short video on handling mobile money safely at the counter.', 'Covers float management, confirming SMS messages before paying out, and spotting fake confirmation messages.', 'video', 'Mobile Money', 'beginner', NULL, 1),
(7, 'Generator Servicing Checklist', 'Oil, filters, spark plugs and safe fuel storage.', 'Follow the 50-hour and 200-hour service checklists and keep a log for every customer generator you service.', 'document', 'Generators', 'intermediate', NULL, 1),
(8, 'Great Customer Service at the Counter', 'Greet, listen, explain prices clearly and follow up.', 'Use the customer''s name, explain fees and exchange rates before the transfer, and handle complaints calmly with the 4-step method.', 'document', 'Customer Service', 'beginner', NULL, 1),
(9, 'Fraud and Anti-Money-Laundering Basics', 'Warning signs every agent must know and how to report them.', 'Learn the red flags (split transfers, fake IDs, pressure to rush), when to refuse a transaction, and how to report to your supervisor.', 'tutorial', 'Money Transfer', 'intermediate', NULL, 1);

INSERT INTO resource_progress (user_id, resource_id, status, updated_at) VALUES
(4,2,'completed','2026-10-20 18:00:00'),(4,3,'completed','2026-11-06 18:00:00'),(4,1,'in_progress','2026-11-20 18:00:00'),
(5,5,'completed','2026-10-25 12:00:00'),(5,6,'completed','2026-11-09 12:00:00'),(5,9,'in_progress','2026-11-10 12:00:00'),
(6,7,'in_progress','2026-11-21 17:00:00');

INSERT INTO forum_threads (id, user_id, title, body, topic, is_pinned, created_at) VALUES
(1, 1, 'Welcome! Introduce yourself here', 'Tell us your name, where you are in Sierra Leone and which products or services you use or work with.', 'General', 1, '2026-09-02 09:00:00'),
(2, 4, 'Inverter beeping and switching off at night', 'I installed a 1.5 kVA inverter for a customer. It runs fine in the day but beeps and shuts down around 9pm. What should I check?', 'Solar & Inverters', 0, '2026-11-18 19:00:00'),
(3, 6, 'Which generator size for a small shop?', 'I run fridges, lights and a phone-charging point in my shop. What generator size should I buy?', 'Generators', 0, '2026-11-21 17:30:00');

INSERT INTO forum_posts (thread_id, user_id, body, created_at) VALUES
(1, 4, 'Hi, I am Mariama from Freetown, an apprentice electrician learning solar installs.', '2026-10-03 18:10:00'),
(1, 5, 'Isatu from Makeni here. I am a new money transfer agent.', '2026-10-11 12:10:00'),
(2, 2, 'That sounds like low battery cut-off. Check the battery voltage at night and make sure the batteries are big enough for the load. Also check the terminals are tight.', '2026-11-18 20:00:00'),
(2, 4, 'That was it, thank you Aminata! One terminal was loose and the battery bank was too small.', '2026-11-18 20:30:00'),
(3, 2, 'Add up the watts of everything you run at the same time and add about 30% for start-up. For two fridges and lights, a 3.5 kVA generator is usually enough.', '2026-11-21 18:00:00');

INSERT INTO mentorships (mentor_id, mentee_id, message, status, created_at, updated_at) VALUES
(2, 4, 'I would love help moving from the safety course to my first full solar installation.', 'accepted', '2026-10-21 10:00:00', '2026-10-22 09:00:00'),
(3, 5, 'Can you help me learn the compliance checks for international transfers?', 'pending', '2026-11-21 18:00:00', '2026-11-21 18:00:00');

INSERT INTO products (id, name, category, description, price, stock, image, is_featured, created_by, created_at) VALUES
(1,  '300W Monocrystalline Solar Panel', 'Solar & Inverters', 'High-efficiency 300 watt panel for homes, shops and offices. Tempered glass, aluminium frame and 25-year output warranty. Two to four panels power lights, fans, TV and phone charging.', 3500.00, 24, NULL, 1, 1, '2026-09-10 09:00:00'),
(2,  '1.5 kVA Pure Sine Wave Inverter', 'Solar & Inverters', 'Quiet inverter with built-in solar charge controller. Safe for TVs, laptops and fridges. Automatic switch-over when EDSA power goes off.', 6800.00, 10, NULL, 1, 1, '2026-09-10 09:00:00'),
(3,  '200Ah Deep-Cycle Solar Battery', 'Solar & Inverters', 'Maintenance-free gel battery designed for daily charging and discharging. Pairs with our 1.5 kVA and 3 kVA inverters.', 7500.00, 6, NULL, 0, 1, '2026-09-10 09:00:00'),
(4,  '3.5 kVA Petrol Generator', 'Generators', 'Reliable generator for a home or small shop. Electric start, fuel gauge, 15-litre tank and up to 10 hours running time.', 9500.00, 5, NULL, 1, 1, '2026-09-12 09:00:00'),
(5,  '7 kVA Diesel Generator (Silent)', 'Generators', 'Sound-proof diesel generator for businesses, clinics and churches. Low fuel use and long service intervals.', 22000.00, 0, NULL, 0, 1, '2026-09-12 09:00:00'),
(6,  'Chest Freezer 200 L', 'Home Appliances', 'Energy-saving chest freezer that keeps food frozen for hours after power cuts. Ideal for cold-drink and fish sellers.', 8200.00, 4, NULL, 1, 1, '2026-09-15 09:00:00'),
(7,  'Rechargeable Standing Fan 16"', 'Home Appliances', 'Runs up to 8 hours on battery with built-in LED light. Charge from mains or solar.', 1350.00, 15, NULL, 0, 1, '2026-09-15 09:00:00'),
(8,  'Double Electric Hot Plate', 'Home Appliances', 'Two cooking plates with separate temperature controls. Easy to clean and suitable for small kitchens.', 650.00, 3, NULL, 0, 1, '2026-09-15 09:00:00'),
(9,  '2.5 mm² Copper Cable (100 m roll)', 'Wiring & Cables', 'Pure copper single-core cable for socket circuits. Meets electrical safety standards.', 1900.00, 30, NULL, 0, 1, '2026-09-18 09:00:00'),
(10, '13A Double Wall Socket', 'Wiring & Cables', 'Switched double socket with safety shutters. White, flush-mounted.', 85.00, 120, NULL, 0, 1, '2026-09-18 09:00:00'),
(11, '8-Way Distribution Board with Breakers', 'Wiring & Cables', 'Consumer unit with main switch and eight circuit breakers to protect every circuit in the house.', 1100.00, 9, NULL, 0, 1, '2026-09-18 09:00:00'),
(12, '9W LED Bulbs (pack of 4)', 'Lighting', 'Bright, low-energy bulbs that last up to 15,000 hours. Ideal for solar systems.', 120.00, 200, NULL, 0, 1, '2026-09-20 09:00:00'),
(13, '100W Solar Street Light', 'Lighting', 'All-in-one solar light with motion sensor. Lights compounds, streets and car parks all night with no electricity bill.', 2400.00, 7, NULL, 1, 1, '2026-09-20 09:00:00');

INSERT INTO orders (id, user_id, product_id, product_name, quantity, unit_price, total, delivery, address, phone, payment_method, status, stock_taken, created_at, updated_at) VALUES
(1, 6, 4, '3.5 kVA Petrol Generator', 1, 9500.00, 9500.00, 'delivery', '12 Hangha Road, Kenema', '076 123 456', 'orange_money', 'confirmed', 1, '2026-11-22 10:00:00', '2026-11-22 11:30:00'),
(2, 4, 12, '9W LED Bulbs (pack of 4)', 3, 120.00, 360.00, 'pickup', NULL, '077 654 321', 'cash', 'pending', 0, '2026-11-25 16:00:00', '2026-11-25 16:00:00');

INSERT INTO order_messages (order_id, user_id, body, is_read, created_at) VALUES
(1, 6, 'Hello, I would like the 3.5 kVA generator delivered to my shop in Kenema. Can you deliver this week?', 1, '2026-11-22 10:00:00'),
(1, 1, 'Thank you Kadiatu! Your order is confirmed. Please send Le 9,500 by Orange Money to 076 000 111 and reply with the transaction ID. Delivery is on Thursday.', 1, '2026-11-22 11:30:00'),
(1, 6, 'Payment sent. Transaction ID: OM2611220045.', 0, '2026-11-22 12:05:00'),
(2, 4, 'Hi, I will pick up the bulbs from the Freetown showroom on Saturday.', 0, '2026-11-25 16:00:00');
