CREATE DATABASE IF NOT EXISTS onway_assist; USE onway_assist;
CREATE TABLE users(id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80), email VARCHAR(80) UNIQUE, password VARCHAR(255), phone VARCHAR(15),
 role ENUM('user','mechanic','shop','admin') DEFAULT 'user', vehicle_type ENUM('Bike','Car','Both') DEFAULT 'Both',
 lat DOUBLE, lng DOUBLE, rating DECIMAL(2,1) DEFAULT 4.0, approved TINYINT DEFAULT 1);
CREATE TABLE brands(id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(50), type ENUM('Bike','Car'));
CREATE TABLE parts(id INT AUTO_INCREMENT PRIMARY KEY, brand_id INT, name VARCHAR(100), price DECIMAL(10,2), FOREIGN KEY(brand_id) REFERENCES brands(id));
CREATE TABLE requests(id INT AUTO_INCREMENT PRIMARY KEY, user_id INT, mechanic_id INT, issue VARCHAR(255), lat DOUBLE, lng DOUBLE,
 status ENUM('Pending','Accepted','On the Way','Completed','Rejected') DEFAULT 'Pending', created TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id), FOREIGN KEY(mechanic_id) REFERENCES users(id));
CREATE TABLE orders(id INT AUTO_INCREMENT PRIMARY KEY, user_id INT, shop_id INT, total DECIMAL(10,2), address VARCHAR(255), delivery_lat DOUBLE, delivery_lng DOUBLE,
 status ENUM('Pending','Accepted','On the Way','Completed','Rejected') DEFAULT 'Pending', created TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id), FOREIGN KEY(shop_id) REFERENCES users(id));
CREATE TABLE order_items(id INT AUTO_INCREMENT PRIMARY KEY, order_id INT, part_id INT, qty INT, price DECIMAL(10,2),
 FOREIGN KEY(order_id) REFERENCES orders(id), FOREIGN KEY(part_id) REFERENCES parts(id));

-- Logins: admin@onway.com/admin123 | all other demo accounts: demo123
INSERT INTO users(name,email,password,phone,role,vehicle_type,lat,lng,rating,approved) VALUES
('Admin','admin@onway.com','$2b$10$.6bTMv.UCK3hBxFtCX2kSexH/5s2EfR2cL8Ob05h9Ey7sbmpIy8Ua','9000000000','admin','Both',0,0,0,1),
('Demo User','user@onway.com','$2b$10$VaN8IoqbZjsD1Ot1eUn4w.aJU8mYx8zdTCHdTolmBaJVixQ14TXtm','9811111111','user','Both',22.3676011,70.7970918,0,1),
('Ramesh Auto Garage','mech1@onway.com','$2b$10$VaN8IoqbZjsD1Ot1eUn4w.aJU8mYx8zdTCHdTolmBaJVixQ14TXtm','9825012345','mechanic','Both',22.3075,70.7985,4.6,1),
('Patel Bike Care','mech2@onway.com','$2b$10$VaN8IoqbZjsD1Ot1eUn4w.aJU8mYx8zdTCHdTolmBaJVixQ14TXtm','9825023456','mechanic','Bike',22.2990,70.8100,4.4,1),
('Shree Car Clinic','mech3@onway.com','$2b$10$VaN8IoqbZjsD1Ot1eUn4w.aJU8mYx8zdTCHdTolmBaJVixQ14TXtm','9825034567','mechanic','Car',22.3120,70.8150,4.8,1),
('Jay Mechanic Works','mech4@onway.com','$2b$10$VaN8IoqbZjsD1Ot1eUn4w.aJU8mYx8zdTCHdTolmBaJVixQ14TXtm','9825045678','mechanic','Both',22.2950,70.7900,4.2,1),
('Ahmedabad Road Rescue','mech5@onway.com','$2b$10$VaN8IoqbZjsD1Ot1eUn4w.aJU8mYx8zdTCHdTolmBaJVixQ14TXtm','9825056789','mechanic','Both',23.0225,72.5714,4.5,1),
('Unverified Garage','mech6@onway.com','$2b$10$VaN8IoqbZjsD1Ot1eUn4w.aJU8mYx8zdTCHdTolmBaJVixQ14TXtm','9825067890','mechanic','Car',22.3050,70.8000,3.9,0),
('Rajkot Auto Parts','shop1@onway.com','$2b$10$VaN8IoqbZjsD1Ot1eUn4w.aJU8mYx8zdTCHdTolmBaJVixQ14TXtm','9898011111','shop','Both',22.3010,70.8050,4.5,1),
('Gujarat Spares Hub','shop2@onway.com','$2b$10$VaN8IoqbZjsD1Ot1eUn4w.aJU8mYx8zdTCHdTolmBaJVixQ14TXtm','9898022222','shop','Both',22.3100,70.7950,4.3,1),
('Speedway Bike Parts','shop3@onway.com','$2b$10$VaN8IoqbZjsD1Ot1eUn4w.aJU8mYx8zdTCHdTolmBaJVixQ14TXtm','9898033333','shop','Bike',22.2900,70.8200,4.1,1);
-- Rajkot / Marwadi University sample locations
INSERT INTO users(name,email,password,phone,role,vehicle_type,lat,lng,rating,approved) VALUES
('Marwadi Campus Auto Care','campus-m1@onway.com','$2b$10$VaN8IoqbZjsD1Ot1eUn4w.aJU8mYx8zdTCHdTolmBaJVixQ14TXtm','9825101001','mechanic','Both',22.3684,70.7968,4.7,1),
('University Road Bike Repair','campus-m2@onway.com','$2b$10$VaN8IoqbZjsD1Ot1eUn4w.aJU8mYx8zdTCHdTolmBaJVixQ14TXtm','9825101002','mechanic','Bike',22.3665,70.7985,4.5,1),
('Rajkot Highway Car Service','campus-m3@onway.com','$2b$10$VaN8IoqbZjsD1Ot1eUn4w.aJU8mYx8zdTCHdTolmBaJVixQ14TXtm','9825101003','mechanic','Car',22.3701,70.7952,4.6,1),
('Marwadi Auto Parts','campus-s1@onway.com','$2b$10$VaN8IoqbZjsD1Ot1eUn4w.aJU8mYx8zdTCHdTolmBaJVixQ14TXtm','9898101001','shop','Both',22.3690,70.7980,4.6,1),
('University Road Spares','campus-s2@onway.com','$2b$10$VaN8IoqbZjsD1Ot1eUn4w.aJU8mYx8zdTCHdTolmBaJVixQ14TXtm','9898101002','shop','Bike',22.3658,70.7962,4.4,1);

INSERT INTO brands(name,type) VALUES('Maruti Suzuki','Car'),('Hyundai','Car'),('Tata','Car'),('Mahindra','Car'),
('Hero','Bike'),('Honda','Bike'),('Bajaj','Bike'),('Royal Enfield','Bike'),('TVS','Bike');
INSERT INTO parts(brand_id,name,price) VALUES
(1,'Swift Brake Pads (Front)',1450),(1,'Alto Clutch Plate',1850),(1,'Baleno Air Filter',420),
(2,'i20 Oil Filter',350),(2,'Creta Wiper Blade Set',690),(2,'Verna Spark Plug (4 pcs)',980),
(3,'Nexon Headlight Bulb',560),(3,'Tiago Battery 35Ah',4200),(3,'Harrier Brake Disc',3100),
(4,'Thar Fan Belt',780),(4,'Scorpio Fuel Filter',640),(4,'XUV500 Shock Absorber',2900),
(5,'Splendor Chain Sprocket Kit',720),(5,'Passion Pro Clutch Cable',180),(5,'HF Deluxe Spark Plug',120),
(6,'Activa Air Filter',210),(6,'Shine Brake Shoe',340),(6,'Unicorn Engine Oil 1L',480),
(7,'Pulsar 150 Chain Set',950),(7,'Platina Headlight',390),(7,'Pulsar Disc Pad',520),
(8,'Classic 350 Clutch Plate',1250),(8,'Bullet Silencer',3400),(8,'Himalayan Air Filter',650),
(9,'Apache Tyre (Rear)',2250),(9,'Jupiter Battery',1350),(9,'Star City Brake Lever',160);

-- Expanded Indian vehicle catalog. The inserts are safe to run again.
INSERT INTO brands(name,type)
SELECT v.name,v.type FROM (
 SELECT 'Honda Activa 6G' AS name,'Bike' AS type UNION ALL
 SELECT 'TVS Jupiter 125','Bike' UNION ALL
 SELECT 'Suzuki Access 125','Bike' UNION ALL
 SELECT 'Yamaha R15 V4','Bike'
) v
WHERE NOT EXISTS (SELECT 1 FROM brands b WHERE b.name=v.name AND b.type=v.type);

INSERT INTO parts(brand_id,name,price)
SELECT b.id,v.part_name,v.price
FROM (
 SELECT 'Maruti Suzuki' AS vehicle,'Swift Tubeless Tyre (185/65 R15)' AS part_name,5200 AS price UNION ALL
 SELECT 'Maruti Suzuki','Swift Front Brake Pad Set',1450 UNION ALL
 SELECT 'Maruti Suzuki','Swift Clutch Kit',4800 UNION ALL
 SELECT 'Maruti Suzuki','Swift Engine Oil 5W-30 (3.5L)',2100 UNION ALL
 SELECT 'Maruti Suzuki','Swift Oil Filter',350 UNION ALL
 SELECT 'Maruti Suzuki','Swift Engine Coolant (1L)',420 UNION ALL
 SELECT 'Maruti Suzuki','Swift Air Filter',480 UNION ALL
 SELECT 'Maruti Suzuki','Swift Spark Plug Set',900 UNION ALL
 SELECT 'Maruti Suzuki','Swift Headlight Bulb H4',350 UNION ALL
 SELECT 'Maruti Suzuki','Swift Front Indicator Lamp',650 UNION ALL
 SELECT 'Maruti Suzuki','Swift Radiator Hose',780 UNION ALL
 SELECT 'Hyundai','i20 Tubeless Tyre (195/55 R16)',6200 UNION ALL
 SELECT 'Hyundai','i20 Front Brake Pad Set',1750 UNION ALL
 SELECT 'Hyundai','i20 Clutch Kit',5900 UNION ALL
 SELECT 'Hyundai','i20 Engine Oil 5W-30 (3.5L)',2350 UNION ALL
 SELECT 'Hyundai','i20 Oil Filter',390 UNION ALL
 SELECT 'Hyundai','i20 Engine Coolant (1L)',450 UNION ALL
 SELECT 'Hyundai','i20 Air Filter',520 UNION ALL
 SELECT 'Hyundai','i20 Spark Plug Set',1100 UNION ALL
 SELECT 'Hyundai','i20 Headlight Bulb H7',480 UNION ALL
 SELECT 'Hyundai','i20 Indicator Lamp',720 UNION ALL
 SELECT 'Hyundai','i20 Radiator Hose',850 UNION ALL
 SELECT 'Tata','Nexon Tubeless Tyre (215/60 R16)',7200 UNION ALL
 SELECT 'Tata','Nexon Front Brake Pad Set',2100 UNION ALL
 SELECT 'Tata','Nexon Clutch Plate Kit',6400 UNION ALL
 SELECT 'Tata','Nexon Engine Oil 5W-30 (4L)',2800 UNION ALL
 SELECT 'Tata','Nexon Oil Filter',420 UNION ALL
 SELECT 'Tata','Nexon Engine Coolant (1L)',480 UNION ALL
 SELECT 'Tata','Nexon Air Filter',620 UNION ALL
 SELECT 'Tata','Nexon Spark Plug Set',1250 UNION ALL
 SELECT 'Tata','Nexon Headlight Bulb H7',560 UNION ALL
 SELECT 'Tata','Nexon Front Indicator Lamp',800 UNION ALL
 SELECT 'Tata','Nexon Radiator Hose',950 UNION ALL
 SELECT 'Mahindra','Thar Tubeless Tyre (255/65 R18)',11500 UNION ALL
 SELECT 'Mahindra','Thar Front Brake Pad Set',2800 UNION ALL
 SELECT 'Mahindra','Thar Clutch Kit',8500 UNION ALL
 SELECT 'Mahindra','Thar Engine Oil 5W-30 (6L)',4200 UNION ALL
 SELECT 'Mahindra','Thar Oil Filter',560 UNION ALL
 SELECT 'Mahindra','Thar Engine Coolant (1L)',520 UNION ALL
 SELECT 'Mahindra','Thar Air Filter',780 UNION ALL
 SELECT 'Mahindra','Thar Fuel Filter',950 UNION ALL
 SELECT 'Mahindra','Thar Headlight Bulb H4',620 UNION ALL
 SELECT 'Mahindra','Thar Front Indicator Lamp',900 UNION ALL
 SELECT 'Mahindra','Thar Radiator Hose',1250 UNION ALL
 SELECT 'Hero','Splendor Plus Front Tyre with Tube',1500 UNION ALL
 SELECT 'Hero','Splendor Plus Rear Tyre with Tube',1900 UNION ALL
 SELECT 'Hero','Splendor Plus Brake Shoe Set',380 UNION ALL
 SELECT 'Hero','Splendor Plus Clutch Plate Set',650 UNION ALL
 SELECT 'Hero','Splendor Plus Engine Oil 10W-30 (1L)',480 UNION ALL
 SELECT 'Hero','Splendor Plus Chain Sprocket Kit',850 UNION ALL
 SELECT 'Hero','Splendor Plus Air Filter',180 UNION ALL
 SELECT 'Hero','Splendor Plus Spark Plug',120 UNION ALL
 SELECT 'Hero','Splendor Plus Headlight Bulb',220 UNION ALL
 SELECT 'Hero','Splendor Plus Indicator Set',320 UNION ALL
 SELECT 'Hero','Splendor Plus Piston and Ring Kit',1250 UNION ALL
 SELECT 'Honda','Shine Tubeless Tyre (Front)',1650 UNION ALL
 SELECT 'Honda','Shine Rear Tyre with Tube',2100 UNION ALL
 SELECT 'Honda','Shine Brake Shoe Set',420 UNION ALL
 SELECT 'Honda','Shine Clutch Plate Set',780 UNION ALL
 SELECT 'Honda','Shine Engine Oil 10W-30 (1L)',520 UNION ALL
 SELECT 'Honda','Shine Chain Sprocket Kit',980 UNION ALL
 SELECT 'Honda','Shine Air Filter',220 UNION ALL
 SELECT 'Honda','Shine Spark Plug',150 UNION ALL
 SELECT 'Honda','Shine Headlight Bulb',260 UNION ALL
 SELECT 'Honda','Shine Indicator Set',380 UNION ALL
 SELECT 'Bajaj','Pulsar N160 Tubeless Tyre',2450 UNION ALL
 SELECT 'Bajaj','Pulsar Front Disc Brake Pad Set',520 UNION ALL
 SELECT 'Bajaj','Pulsar Clutch Plate Set',980 UNION ALL
 SELECT 'Bajaj','Pulsar Engine Oil 20W-50 (1L)',540 UNION ALL
 SELECT 'Bajaj','Pulsar Chain Sprocket Kit',1250 UNION ALL
 SELECT 'Bajaj','Pulsar Air Filter',260 UNION ALL
 SELECT 'Bajaj','Pulsar Spark Plug',180 UNION ALL
 SELECT 'Bajaj','Pulsar Headlight Bulb',320 UNION ALL
 SELECT 'Bajaj','Pulsar Indicator Set',450 UNION ALL
 SELECT 'Bajaj','Pulsar Clutch Cable',210 UNION ALL
 SELECT 'Royal Enfield','Classic 350 Tubeless Tyre',3800 UNION ALL
 SELECT 'Royal Enfield','Classic 350 Front Brake Pad Set',780 UNION ALL
 SELECT 'Royal Enfield','Classic 350 Clutch Cable',320 UNION ALL
 SELECT 'Royal Enfield','Classic 350 Engine Oil 15W-50 (2.5L)',1850 UNION ALL
 SELECT 'Royal Enfield','Classic 350 Air Filter',380 UNION ALL
 SELECT 'Royal Enfield','Classic 350 Spark Plug',220 UNION ALL
 SELECT 'Royal Enfield','Classic 350 Headlight Bulb',450 UNION ALL
 SELECT 'Royal Enfield','Classic 350 Indicator Set',680 UNION ALL
 SELECT 'Royal Enfield','Classic 350 Inner Tube',650 UNION ALL
 SELECT 'Royal Enfield','Classic 350 Engine Gasket Set',950 UNION ALL
 SELECT 'TVS','Apache RTR Tubeless Tyre',2300 UNION ALL
 SELECT 'TVS','Apache RTR Front Disc Brake Pad Set',520 UNION ALL
 SELECT 'TVS','Apache RTR Clutch Plate Set',920 UNION ALL
 SELECT 'TVS','Apache RTR Engine Oil 10W-30 (1L)',520 UNION ALL
 SELECT 'TVS','Apache RTR Chain Sprocket Kit',1150 UNION ALL
 SELECT 'TVS','Apache RTR Air Filter',240 UNION ALL
 SELECT 'TVS','Apache RTR Spark Plug',170 UNION ALL
 SELECT 'TVS','Apache RTR Headlight Bulb',300 UNION ALL
 SELECT 'TVS','Apache RTR Indicator Set',420 UNION ALL
 SELECT 'TVS','Apache RTR Clutch Cable',230 UNION ALL
 SELECT 'Honda Activa 6G','Activa 6G Tubeless Tyre',1450 UNION ALL
 SELECT 'Honda Activa 6G','Activa 6G Brake Shoe Set',380 UNION ALL
 SELECT 'Honda Activa 6G','Activa 6G Engine Oil 10W-30 (0.8L)',390 UNION ALL
 SELECT 'Honda Activa 6G','Activa 6G CVT Drive Belt',780 UNION ALL
 SELECT 'Honda Activa 6G','Activa 6G Air Filter',180 UNION ALL
 SELECT 'Honda Activa 6G','Activa 6G Spark Plug',130 UNION ALL
 SELECT 'Honda Activa 6G','Activa 6G Headlight Bulb',240 UNION ALL
 SELECT 'Honda Activa 6G','Activa 6G Indicator Lamp',180 UNION ALL
 SELECT 'Honda Activa 6G','Activa 6G Battery',1250 UNION ALL
 SELECT 'Honda Activa 6G','Activa 6G Clutch Shoe Assembly',850 UNION ALL
 SELECT 'Honda Activa 6G','Activa 6G Transmission Oil',180 UNION ALL
 SELECT 'TVS Jupiter 125','Jupiter 125 Tubeless Tyre',1550 UNION ALL
 SELECT 'TVS Jupiter 125','Jupiter 125 Brake Shoe Set',400 UNION ALL
 SELECT 'TVS Jupiter 125','Jupiter 125 Engine Oil 10W-30 (0.8L)',400 UNION ALL
 SELECT 'TVS Jupiter 125','Jupiter 125 CVT Drive Belt',820 UNION ALL
 SELECT 'TVS Jupiter 125','Jupiter 125 Air Filter',190 UNION ALL
 SELECT 'TVS Jupiter 125','Jupiter 125 Spark Plug',140 UNION ALL
 SELECT 'TVS Jupiter 125','Jupiter 125 Headlight Bulb',260 UNION ALL
 SELECT 'TVS Jupiter 125','Jupiter 125 Indicator Lamp',190 UNION ALL
 SELECT 'TVS Jupiter 125','Jupiter 125 Battery',1350 UNION ALL
 SELECT 'TVS Jupiter 125','Jupiter 125 Clutch Shoe Assembly',900 UNION ALL
 SELECT 'Suzuki Access 125','Access 125 Tubeless Tyre',1550 UNION ALL
 SELECT 'Suzuki Access 125','Access 125 Brake Shoe Set',420 UNION ALL
 SELECT 'Suzuki Access 125','Access 125 Engine Oil 10W-30 (0.8L)',410 UNION ALL
 SELECT 'Suzuki Access 125','Access 125 CVT Drive Belt',850 UNION ALL
 SELECT 'Suzuki Access 125','Access 125 Air Filter',200 UNION ALL
 SELECT 'Suzuki Access 125','Access 125 Spark Plug',150 UNION ALL
 SELECT 'Suzuki Access 125','Access 125 Headlight Bulb',280 UNION ALL
 SELECT 'Suzuki Access 125','Access 125 Indicator Lamp',200 UNION ALL
 SELECT 'Suzuki Access 125','Access 125 Battery',1400 UNION ALL
 SELECT 'Suzuki Access 125','Access 125 Clutch Shoe Assembly',920 UNION ALL
 SELECT 'Yamaha R15 V4','R15 V4 Tubeless Tyre',3200 UNION ALL
 SELECT 'Yamaha R15 V4','R15 V4 Front Disc Brake Pad Set',650 UNION ALL
 SELECT 'Yamaha R15 V4','R15 V4 Engine Oil 10W-40 (1L)',650 UNION ALL
 SELECT 'Yamaha R15 V4','R15 V4 Radiator Coolant (1L)',350 UNION ALL
 SELECT 'Yamaha R15 V4','R15 V4 Radiator Hose',480 UNION ALL
 SELECT 'Yamaha R15 V4','R15 V4 Coolant Reservoir Cap',220 UNION ALL
 SELECT 'Yamaha R15 V4','R15 V4 Air Filter',320 UNION ALL
 SELECT 'Yamaha R15 V4','R15 V4 Spark Plug',280 UNION ALL
 SELECT 'Yamaha R15 V4','R15 V4 Headlight Bulb',520 UNION ALL
 SELECT 'Yamaha R15 V4','R15 V4 Indicator Set',680
) v
JOIN brands b ON b.name=v.vehicle
LEFT JOIN parts existing ON existing.brand_id=b.id AND existing.name=v.part_name
WHERE existing.id IS NULL;


-- OnWay Assist feature upgrade: invoices, reviews, notifications and password reset
CREATE TABLE IF NOT EXISTS invoices (
 id INT AUTO_INCREMENT PRIMARY KEY,
 request_id INT NOT NULL UNIQUE,
 user_id INT NOT NULL,
 mechanic_id INT NOT NULL,
 service_charge DECIMAL(10,2) NOT NULL DEFAULT 0,
 parts_charge DECIMAL(10,2) NOT NULL DEFAULT 0,
 tax DECIMAL(10,2) NOT NULL DEFAULT 0,
 total DECIMAL(10,2) NOT NULL DEFAULT 0,
 notes VARCHAR(500) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE CASCADE,
 FOREIGN KEY (user_id) REFERENCES users(id),
 FOREIGN KEY (mechanic_id) REFERENCES users(id)
);
CREATE TABLE IF NOT EXISTS reviews (
 id INT AUTO_INCREMENT PRIMARY KEY,
 request_id INT NOT NULL UNIQUE,
 user_id INT NOT NULL,
 mechanic_id INT NOT NULL,
 rating TINYINT NOT NULL,
 comment VARCHAR(500) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT chk_review_rating CHECK (rating BETWEEN 1 AND 5),
 FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE CASCADE,
 FOREIGN KEY (user_id) REFERENCES users(id),
 FOREIGN KEY (mechanic_id) REFERENCES users(id)
);
CREATE TABLE IF NOT EXISTS notifications (
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 title VARCHAR(120) NOT NULL,
 message VARCHAR(500) NOT NULL,
 link VARCHAR(255) NULL,
 is_read TINYINT(1) NOT NULL DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX idx_notifications_user_read (user_id,is_read,created_at)
);
CREATE TABLE IF NOT EXISTS password_resets (
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 token_hash CHAR(64) NOT NULL UNIQUE,
 expires_at DATETIME NOT NULL,
 used_at DATETIME NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
