-- =====================================================================
-- UBRA - Unified Buildings and Resources Administration
-- Relational database for the DBMS project (MySQL 8.0+ / MariaDB 10.4+)
--
-- Builds the database `ubra_dbms`: 20 normalised tables, sample data,
-- 7 views, 8 stored procedures and 10 triggers.
-- Run with:  mysql -u root < ubra_dbms.sql
-- =====================================================================

DROP DATABASE IF EXISTS ubra_dbms;
CREATE DATABASE ubra_dbms CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE ubra_dbms;
SET NAMES utf8mb4;

-- =====================================================================
-- 1. TABLES
-- =====================================================================

-- ---------- Independent (parent) tables ----------
CREATE TABLE roles (
  role_id      TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  role_name    VARCHAR(30)  NOT NULL,
  description  VARCHAR(150) NOT NULL,
  PRIMARY KEY (role_id),
  UNIQUE KEY uq_roles_name (role_name)
) ENGINE=InnoDB COMMENT='System access roles (what a user may open)';

CREATE TABLE departments (
  department_id    SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  department_code  VARCHAR(10)  NOT NULL,
  department_name  VARCHAR(100) NOT NULL,
  PRIMARY KEY (department_id),
  UNIQUE KEY uq_departments_code (department_code),
  UNIQUE KEY uq_departments_name (department_name)
) ENGINE=InnoDB COMMENT='University offices that personnel belong to';

CREATE TABLE personnel_categories (
  category_id    TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_name  VARCHAR(40) NOT NULL,
  PRIMARY KEY (category_id),
  UNIQUE KEY uq_personnel_categories_name (category_name)
) ENGINE=InnoDB COMMENT='Work groups used by Personnel Management (Drivers, Janitors, ...)';

CREATE TABLE buildings (
  building_id    SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  building_code  VARCHAR(10)  NOT NULL,
  building_name  VARCHAR(100) NOT NULL,
  floor_count    TINYINT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (building_id),
  UNIQUE KEY uq_buildings_code (building_code),
  UNIQUE KEY uq_buildings_name (building_name),
  CONSTRAINT ck_buildings_floors CHECK (floor_count BETWEEN 1 AND 20)
) ENGINE=InnoDB COMMENT='Campus buildings';

CREATE TABLE tool_categories (
  tool_category_id  TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_name     VARCHAR(40) NOT NULL,
  is_consumable     BOOLEAN NOT NULL DEFAULT FALSE COMMENT 'TRUE = used up, not returned',
  PRIMARY KEY (tool_category_id),
  UNIQUE KEY uq_tool_categories_name (category_name)
) ENGINE=InnoDB COMMENT='Equipment Management categories';

CREATE TABLE vehicles (
  vehicle_id        SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  plate_no          VARCHAR(15) NOT NULL,
  model             VARCHAR(60) NOT NULL,
  vehicle_type      ENUM('Bus','Van','SUV','Pickup','Motorcycle') NOT NULL,
  seating_capacity  TINYINT UNSIGNED NOT NULL COMMENT 'Seats including the driver',
  gps_device_id     VARCHAR(30) NULL COMMENT 'Traccar tracker identifier',
  status            ENUM('Available','In Use','Maintenance') NOT NULL DEFAULT 'Available',
  PRIMARY KEY (vehicle_id),
  UNIQUE KEY uq_vehicles_plate (plate_no),
  UNIQUE KEY uq_vehicles_gps (gps_device_id),
  CONSTRAINT ck_vehicles_capacity CHECK (seating_capacity BETWEEN 1 AND 60)
) ENGINE=InnoDB COMMENT='University fleet';

CREATE TABLE inspection_items (
  item_id     TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  item_name   VARCHAR(80) NOT NULL,
  item_group  ENUM('Fire Safety','Electrical','Exits','Structural') NOT NULL,
  PRIMARY KEY (item_id),
  UNIQUE KEY uq_inspection_items_name (item_name)
) ENGINE=InnoDB COMMENT='Checklist items used in monthly safety inspections';

-- ---------- Dependent (child) tables ----------
CREATE TABLE personnel (
  personnel_id     SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  employee_no      CHAR(6)     NOT NULL COMMENT 'FU employee ID',
  first_name       VARCHAR(40) NOT NULL,
  middle_name      VARCHAR(40) NULL,
  last_name        VARCHAR(40) NOT NULL,
  email            VARCHAR(100) NULL,
  contact_no       VARCHAR(15) NULL,
  department_id    SMALLINT UNSIGNED NOT NULL,
  category_id      TINYINT UNSIGNED  NOT NULL,
  position_title   VARCHAR(60) NOT NULL,
  employment_type  ENUM('Regular','Job Order') NOT NULL DEFAULT 'Regular',
  status           ENUM('Active','On Leave','Inactive') NOT NULL DEFAULT 'Active',
  hired_on         DATE NOT NULL,
  PRIMARY KEY (personnel_id),
  UNIQUE KEY uq_personnel_employee_no (employee_no),
  UNIQUE KEY uq_personnel_email (email),
  KEY ix_personnel_department (department_id),
  KEY ix_personnel_category (category_id),
  CONSTRAINT fk_personnel_department FOREIGN KEY (department_id) REFERENCES departments (department_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_personnel_category   FOREIGN KEY (category_id)   REFERENCES personnel_categories (category_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT ck_personnel_employee_no CHECK (employee_no REGEXP '^[0-9]{6}$')
) ENGINE=InnoDB COMMENT='University staff managed by UBRA';

CREATE TABLE users (
  user_id        SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  personnel_id   SMALLINT UNSIGNED NOT NULL,
  role_id        TINYINT UNSIGNED  NOT NULL,
  username       VARCHAR(30)  NOT NULL,
  password_hash  CHAR(60)     NOT NULL COMMENT 'bcrypt hash, never plain text',
  is_active      BOOLEAN      NOT NULL DEFAULT TRUE,
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_login_at  DATETIME     NULL,
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_personnel (personnel_id),
  KEY ix_users_role (role_id),
  CONSTRAINT fk_users_personnel FOREIGN KEY (personnel_id) REFERENCES personnel (personnel_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_users_role      FOREIGN KEY (role_id)      REFERENCES roles (role_id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB COMMENT='Accounts that can sign in to UBRA (one per person)';

CREATE TABLE tools (
  tool_id           SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  asset_code        VARCHAR(12) NOT NULL COMMENT 'printed on the QR tag',
  tool_name         VARCHAR(80) NOT NULL,
  tool_category_id  TINYINT UNSIGNED  NOT NULL,
  building_id       SMALLINT UNSIGNED NOT NULL COMMENT 'where it is stored',
  custodian_id      SMALLINT UNSIGNED NULL,
  unit              VARCHAR(15) NOT NULL DEFAULT 'pc',
  quantity_on_hand  SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  condition_status  ENUM('Excellent','Good','Fair','Poor') NOT NULL DEFAULT 'Good',
  availability      ENUM('Available','Borrowed','Maintenance','Disposal') NOT NULL DEFAULT 'Available',
  acquired_on       DATE NOT NULL,
  PRIMARY KEY (tool_id),
  UNIQUE KEY uq_tools_asset_code (asset_code),
  KEY ix_tools_category (tool_category_id),
  KEY ix_tools_building (building_id),
  KEY ix_tools_custodian (custodian_id),
  CONSTRAINT fk_tools_category  FOREIGN KEY (tool_category_id) REFERENCES tool_categories (tool_category_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_tools_building  FOREIGN KEY (building_id)      REFERENCES buildings (building_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_tools_custodian FOREIGN KEY (custodian_id)     REFERENCES personnel (personnel_id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB COMMENT='Equipment that can be borrowed by scanning its QR tag';

CREATE TABLE borrow_transactions (
  borrow_id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  borrower_id   SMALLINT UNSIGNED NOT NULL,
  issued_by     SMALLINT UNSIGNED NOT NULL COMMENT 'user who scanned it out',
  borrowed_at   DATETIME NOT NULL,
  due_at        DATETIME NOT NULL,
  returned_at   DATETIME NULL COMMENT 'NULL while still out',
  PRIMARY KEY (borrow_id),
  KEY ix_borrow_borrower (borrower_id),
  KEY ix_borrow_issued_by (issued_by),
  KEY ix_borrow_dates (borrowed_at, due_at),
  CONSTRAINT fk_borrow_borrower  FOREIGN KEY (borrower_id) REFERENCES personnel (personnel_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_borrow_issued_by FOREIGN KEY (issued_by)   REFERENCES users (user_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT ck_borrow_due      CHECK (due_at > borrowed_at),
  CONSTRAINT ck_borrow_returned CHECK (returned_at IS NULL OR returned_at >= borrowed_at)
) ENGINE=InnoDB COMMENT='One borrowing slip; its tools are listed in borrow_items';

CREATE TABLE trip_tickets (
  trip_id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  trip_no       VARCHAR(20) NOT NULL,
  vehicle_id    SMALLINT UNSIGNED NOT NULL,
  driver_id     SMALLINT UNSIGNED NOT NULL,
  requested_by  SMALLINT UNSIGNED NOT NULL,
  destination   VARCHAR(100) NOT NULL,
  purpose       VARCHAR(150) NOT NULL,
  departure_at  DATETIME NOT NULL,
  return_at     DATETIME NOT NULL,
  status        ENUM('Submitted','Approved','In Transit','Completed','Cancelled') NOT NULL DEFAULT 'Submitted',
  PRIMARY KEY (trip_id),
  UNIQUE KEY uq_trip_tickets_no (trip_no),
  KEY ix_trip_vehicle (vehicle_id),
  KEY ix_trip_driver (driver_id),
  KEY ix_trip_requested_by (requested_by),
  CONSTRAINT fk_trip_vehicle      FOREIGN KEY (vehicle_id)   REFERENCES vehicles (vehicle_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_trip_driver       FOREIGN KEY (driver_id)    REFERENCES personnel (personnel_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_trip_requested_by FOREIGN KEY (requested_by) REFERENCES personnel (personnel_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT ck_trip_times CHECK (return_at > departure_at)
) ENGINE=InnoDB COMMENT='Driver trip tickets';

CREATE TABLE work_orders (
  work_order_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  wo_no          VARCHAR(12) NOT NULL,
  building_id    SMALLINT UNSIGNED NOT NULL,
  reported_by    SMALLINT UNSIGNED NOT NULL,
  title          VARCHAR(100) NOT NULL,
  priority       ENUM('Low','Medium','High','Urgent') NOT NULL DEFAULT 'Medium',
  status         ENUM('Pending','In Progress','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  reported_at    DATETIME NOT NULL,
  completed_at   DATETIME NULL,
  PRIMARY KEY (work_order_id),
  UNIQUE KEY uq_work_orders_no (wo_no),
  KEY ix_wo_building (building_id),
  KEY ix_wo_reported_by (reported_by),
  CONSTRAINT fk_wo_building    FOREIGN KEY (building_id) REFERENCES buildings (building_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_wo_reported_by FOREIGN KEY (reported_by) REFERENCES personnel (personnel_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT ck_wo_completed CHECK (completed_at IS NULL OR completed_at >= reported_at)
) ENGINE=InnoDB COMMENT='Facilities repair requests';

CREATE TABLE safety_inspections (
  inspection_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  building_id    SMALLINT UNSIGNED NOT NULL,
  inspector_id   SMALLINT UNSIGNED NOT NULL,
  inspected_on   DATE NOT NULL,
  remarks        VARCHAR(200) NULL,
  PRIMARY KEY (inspection_id),
  UNIQUE KEY uq_inspection_building_day (building_id, inspected_on),
  KEY ix_inspection_inspector (inspector_id),
  CONSTRAINT fk_inspection_building  FOREIGN KEY (building_id)  REFERENCES buildings (building_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_inspection_inspector FOREIGN KEY (inspector_id) REFERENCES personnel (personnel_id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB COMMENT='Monthly building safety inspections';

CREATE TABLE waste_logs (
  waste_log_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  building_id   SMALLINT UNSIGNED NOT NULL,
  log_date      DATE NOT NULL,
  bio_kg        DECIMAL(6,2) NOT NULL DEFAULT 0,
  non_bio_kg    DECIMAL(6,2) NOT NULL DEFAULT 0,
  hazardous_kg  DECIMAL(6,2) NOT NULL DEFAULT 0,
  logged_by     SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (waste_log_id),
  UNIQUE KEY uq_waste_building_day (building_id, log_date),
  KEY ix_waste_logged_by (logged_by),
  CONSTRAINT fk_waste_building  FOREIGN KEY (building_id) REFERENCES buildings (building_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_waste_logged_by FOREIGN KEY (logged_by)   REFERENCES personnel (personnel_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT ck_waste_weights CHECK (bio_kg >= 0 AND non_bio_kg >= 0 AND hazardous_kg >= 0)
) ENGINE=InnoDB COMMENT='Waste Watch daily weigh-ins (one per building per day)';

-- ---------- Associative (many-to-many) tables ----------
CREATE TABLE borrow_items (
  borrow_id            INT UNSIGNED NOT NULL,
  tool_id              SMALLINT UNSIGNED NOT NULL,
  quantity             SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  returned_quantity    SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  condition_on_return  ENUM('Excellent','Good','Fair','Poor') NULL,
  PRIMARY KEY (borrow_id, tool_id),
  KEY ix_borrow_items_tool (tool_id),
  CONSTRAINT fk_borrow_items_borrow FOREIGN KEY (borrow_id) REFERENCES borrow_transactions (borrow_id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_borrow_items_tool   FOREIGN KEY (tool_id)   REFERENCES tools (tool_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT ck_borrow_items_qty    CHECK (quantity > 0 AND returned_quantity <= quantity)
) ENGINE=InnoDB COMMENT='Borrowing slip <-> tool (M:N)';

CREATE TABLE trip_passengers (
  trip_id       INT UNSIGNED NOT NULL,
  personnel_id  SMALLINT UNSIGNED NOT NULL,
  seat_no       TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (trip_id, personnel_id),
  UNIQUE KEY uq_trip_passengers_seat (trip_id, seat_no),
  KEY ix_trip_passengers_personnel (personnel_id),
  CONSTRAINT fk_trip_passengers_trip      FOREIGN KEY (trip_id)      REFERENCES trip_tickets (trip_id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_trip_passengers_personnel FOREIGN KEY (personnel_id) REFERENCES personnel (personnel_id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB COMMENT='Trip ticket <-> passenger (M:N)';

CREATE TABLE work_order_assignments (
  work_order_id  INT UNSIGNED NOT NULL,
  personnel_id   SMALLINT UNSIGNED NOT NULL,
  task_role      ENUM('Lead','Helper') NOT NULL DEFAULT 'Helper',
  assigned_at    DATETIME NOT NULL,
  hours_worked   DECIMAL(5,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (work_order_id, personnel_id),
  KEY ix_wo_assignments_personnel (personnel_id),
  CONSTRAINT fk_wo_assignments_wo        FOREIGN KEY (work_order_id) REFERENCES work_orders (work_order_id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_wo_assignments_personnel FOREIGN KEY (personnel_id)  REFERENCES personnel (personnel_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT ck_wo_assignments_hours     CHECK (hours_worked BETWEEN 0 AND 200)
) ENGINE=InnoDB COMMENT='Work order <-> assigned worker (M:N)';

CREATE TABLE inspection_results (
  inspection_id  INT UNSIGNED NOT NULL,
  item_id        TINYINT UNSIGNED NOT NULL,
  result         ENUM('Pass','Fail','N/A') NOT NULL,
  remarks        VARCHAR(150) NULL,
  PRIMARY KEY (inspection_id, item_id),
  KEY ix_inspection_results_item (item_id),
  CONSTRAINT fk_inspection_results_inspection FOREIGN KEY (inspection_id) REFERENCES safety_inspections (inspection_id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_inspection_results_item       FOREIGN KEY (item_id)       REFERENCES inspection_items (item_id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB COMMENT='Safety inspection <-> checklist item (M:N)';

-- ---------- Audit trail (written only by triggers) ----------
CREATE TABLE audit_log (
  audit_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  table_name  VARCHAR(40) NOT NULL,
  record_id   INT UNSIGNED NOT NULL,
  action      ENUM('INSERT','UPDATE','DELETE') NOT NULL,
  details     VARCHAR(255) NOT NULL,
  changed_by  VARCHAR(80) NOT NULL,
  changed_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (audit_id),
  KEY ix_audit_table_record (table_name, record_id)
) ENGINE=InnoDB COMMENT='Change history written by triggers';

-- =====================================================================
-- 2. SAMPLE DATA
-- =====================================================================

-- roles: 8 records
INSERT INTO roles (role_name, description) VALUES
  ('Administrator', 'Full access to every module'),
  ('Facilities', 'Facilities Monitoring, repairs, aircon and building checks'),
  ('Janitorial', 'Waste Watch and janitorial personnel'),
  ('Security', 'Safety and security, keys, vehicles and GPS'),
  ('Assets', 'Vehicles, motor pool and trip tickets'),
  ('Sports', 'Sports equipment and its borrowing'),
  ('Tools', 'Equipment Management and borrowing'),
  ('Personnel & Tools', 'Power tools and maintenance personnel');

-- departments: 8 records
INSERT INTO departments (department_code, department_name) VALUES
  ('BGM', 'Buildings & Grounds Maintenance'),
  ('SSE', 'Safety, Security & Environment'),
  ('JAN', 'Janitorial & Landscaping'),
  ('MPL', 'Motor Pool'),
  ('PRM', 'Property & Resource Management'),
  ('ICT', 'Information & Communications Technology'),
  ('AUX', 'Auxiliary Services'),
  ('ADM', 'Office of Administration');

-- personnel_categories: 7 records
INSERT INTO personnel_categories (category_name) VALUES
  ('Driver'),
  ('Janitor'),
  ('Carpenter'),
  ('Maintenance'),
  ('Construction Worker'),
  ('Security Guard'),
  ('Administrative Staff');

-- buildings: 10 records
INSERT INTO buildings (building_code, building_name, floor_count) VALUES
  ('ADM', 'Administration Building', 3),
  ('LIB', 'University Library', 4),
  ('NUR', 'College of Nursing', 4),
  ('LAW', 'College of Law', 3),
  ('GYM', 'Gymnasium', 2),
  ('SCI', 'Science Laboratory Building', 3),
  ('CCS', 'Computer Center', 3),
  ('GUE', 'Guest House', 2),
  ('HRM', 'HRM Kitchen', 1),
  ('MPG', 'Motor Pool Garage', 1);

-- tool_categories: 5 records
INSERT INTO tool_categories (category_name, is_consumable) VALUES
  ('Power Tools', 0),
  ('Hand Tools', 0),
  ('Sports Equipment', 0),
  ('IT Equipment', 0),
  ('Supplies & Materials', 1);

-- vehicles: 8 records
INSERT INTO vehicles (plate_no, model, vehicle_type, seating_capacity, gps_device_id, status) VALUES
  ('ABC 1234', 'Toyota Coaster', 'Bus', 29, NULL, 'Available'),
  ('NFU 5678', 'Toyota Hiace Commuter', 'Van', 15, NULL, 'Available'),
  ('90HJI87', 'Mitsubishi L300', 'Van', 12, '9170290244', 'In Use'),
  ('FUA 2201', 'Toyota Innova', 'SUV', 7, NULL, 'Available'),
  ('FUA 3310', 'Isuzu D-Max', 'Pickup', 5, NULL, 'Available'),
  ('FUA 4402', 'Mitsubishi Strada', 'Pickup', 5, NULL, 'Maintenance'),
  ('466 FUM', 'Honda Click 125', 'Motorcycle', 2, NULL, 'Available'),
  ('4567 FUM', 'Yamaha Mio Gear', 'Motorcycle', 2, NULL, 'Available');

-- inspection_items: 10 records
INSERT INTO inspection_items (item_name, item_group) VALUES
  ('Fire extinguishers charged and tagged', 'Fire Safety'),
  ('Smoke detectors working', 'Fire Safety'),
  ('Fire alarm audible on every floor', 'Fire Safety'),
  ('Exit signs lit', 'Exits'),
  ('Exit routes clear of obstruction', 'Exits'),
  ('Emergency lights working', 'Exits'),
  ('Electrical panels closed and labelled', 'Electrical'),
  ('No exposed or frayed wiring', 'Electrical'),
  ('Stairs and railings secure', 'Structural'),
  ('No ceiling leaks or cracks', 'Structural');

-- personnel: 30 records
INSERT INTO personnel (employee_no, first_name, middle_name, last_name, email, contact_no, department_id, category_id, position_title, employment_type, status, hired_on) VALUES
  ('210100', 'Juan', 'Abella', 'Santos', 'juan.santos@ubra.example.edu', '09556241030', 4, 1, 'University Driver', 'Regular', 'Active', '2008-01-01'),
  ('210141', 'Maria', 'Bacus', 'Reyes', 'maria.reyes@ubra.example.edu', '09268715239', 4, 1, 'University Driver', 'Regular', 'Active', '2015-06-04'),
  ('210174', 'Jose', 'Cabrera', 'Cruz', 'jose.cruz@ubra.example.edu', '09523887986', 4, 1, 'University Driver', 'Regular', 'Active', '2022-11-07'),
  ('210215', 'Ana', 'Diaz', 'Bautista', 'ana.bautista@ubra.example.edu', '09872320654', 4, 1, 'University Driver', 'Regular', 'Active', '2012-04-10'),
  ('210250', 'Pedro', NULL, 'Ocampo', 'pedro.ocampo@ubra.example.edu', '09308660907', 4, 1, 'University Driver', 'Regular', 'Active', '2019-09-13'),
  ('210285', 'Rosa', 'Estrada', 'Garcia', NULL, '09184229549', 3, 2, 'Janitor', 'Regular', 'Active', '2009-02-16'),
  ('210329', 'Ramon', 'Fuentes', 'Mendoza', 'ramon.mendoza@ubra.example.edu', '09256001020', 3, 2, 'Janitor', 'Regular', 'Active', '2016-07-19'),
  ('210359', 'Liza', NULL, 'Torres', 'liza.torres@ubra.example.edu', '09356863682', 3, 2, 'Janitor', 'Regular', 'Active', '2023-12-22'),
  ('210402', 'Carlo', 'Gomez', 'Villanueva', 'carlo.villanueva@ubra.example.edu', '09668874173', 3, 2, 'Janitor', 'Regular', 'On Leave', '2013-05-25'),
  ('210441', 'Grace', 'Herrera', 'Ramos', 'grace.ramos@ubra.example.edu', '09194336422', 3, 2, 'Janitor', 'Regular', 'Active', '2020-10-01'),
  ('210476', 'Mark', 'Abella', 'Aquino', 'mark.aquino@ubra.example.edu', '09759653981', 1, 3, 'Carpenter', 'Regular', 'Active', '2010-03-04'),
  ('210507', 'Joy', 'Bacus', 'Castillo', NULL, '09760995897', 1, 3, 'Carpenter', 'Regular', 'Active', '2017-08-07'),
  ('210553', 'Ronald', 'Cabrera', 'Flores', 'ronald.flores@ubra.example.edu', '09765619158', 1, 3, 'Carpenter', 'Regular', 'Active', '2024-01-10'),
  ('210581', 'Cherry', 'Diaz', 'Dizon', 'cherry.dizon@ubra.example.edu', '09359435949', 1, 3, 'Carpenter', 'Job Order', 'Active', '2014-06-13'),
  ('210627', 'Edgar', NULL, 'Navarro', 'edgar.navarro@ubra.example.edu', '09573111946', 1, 4, 'Electrician', 'Regular', 'Active', '2021-11-16'),
  ('210655', 'Lorna', 'Estrada', 'Salazar', 'lorna.salazar@ubra.example.edu', '09355356113', 1, 4, 'Plumber', 'Regular', 'Active', '2011-04-19'),
  ('210699', 'Dennis', 'Fuentes', 'Pascual', 'dennis.pascual@ubra.example.edu', '09856299049', 1, 4, 'Aircon Technician', 'Regular', 'Active', '2018-09-22'),
  ('210735', 'Marites', NULL, 'Domingo', NULL, '09160982957', 1, 4, 'Welder', 'Regular', 'Active', '2008-02-25'),
  ('210766', 'Ariel', 'Gomez', 'Fernandez', 'ariel.fernandez@ubra.example.edu', '09706223490', 1, 4, 'Mechanic', 'Regular', 'Active', '2015-07-01'),
  ('210809', 'Jocelyn', 'Herrera', 'Lim', 'jocelyn.lim@ubra.example.edu', '09638618575', 1, 5, 'Mason', 'Job Order', 'Active', '2022-12-04'),
  ('210840', 'Rey', 'Abella', 'Tan', 'rey.tan@ubra.example.edu', '09627517851', 1, 5, 'Laborer', 'Job Order', 'Active', '2012-05-07'),
  ('210885', 'Melba', 'Bacus', 'Gonzales', 'melba.gonzales@ubra.example.edu', '09412730520', 1, 5, 'Mason', 'Job Order', 'Inactive', '2019-10-10'),
  ('210923', 'Noel', 'Cabrera', 'Rivera', 'noel.rivera@ubra.example.edu', '09117918913', 2, 6, 'Security Guard', 'Regular', 'Active', '2009-03-13'),
  ('210960', 'Rowena', 'Diaz', 'Morales', NULL, '09333946730', 2, 6, 'Security Guard', 'Regular', 'Active', '2016-08-16'),
  ('210997', 'Arnel', NULL, 'Panganiban', 'arnel.panganiban@ubra.example.edu', '09144667215', 2, 6, 'Security Guard', 'Regular', 'Active', '2023-01-19'),
  ('211030', 'Gina', 'Estrada', 'Alcantara', 'gina.alcantara@ubra.example.edu', '09609134460', 2, 6, 'Security Guard', 'Regular', 'Active', '2013-06-22'),
  ('211068', 'Jun', 'Fuentes', 'Soriano', 'jun.soriano@ubra.example.edu', '09336450479', 8, 7, 'Administrative Officer', 'Regular', 'Active', '2020-11-25'),
  ('211108', 'Elena', NULL, 'Manalo', 'elena.manalo@ubra.example.edu', '09742606797', 6, 7, 'Systems Administrator', 'Regular', 'Active', '2010-04-01'),
  ('211136', 'Romeo', 'Gomez', 'Velasco', 'romeo.velasco@ubra.example.edu', '09125423158', 7, 7, 'Sports Coordinator', 'Regular', 'Active', '2017-09-04'),
  ('211181', 'Nida', 'Herrera', 'Valdez', NULL, '09966474175', 5, 7, 'Property Officer', 'Regular', 'Active', '2024-02-07');

-- users: 20 records
INSERT INTO users (personnel_id, role_id, username, password_hash, is_active, created_at, last_login_at) VALUES
  (27, 1, 'jsoriano', '$2y$10$k9Xr2Lq8Vw3Zt6Pn1Hs4Jd7Fb0Mc5Gy8Ue2Ri6To9Wa3Qx1Ep4Ny', 1, '2026-01-07 14:30:00', '2026-01-31 14:30:00'),
  (28, 1, 'emanalo', '$2y$10$k9Xr2Lq8Vw3Zt6Pn1Hs4Jd7Fb0Mc5Gy8Ue2Ri6To9Wa3Qx1Ep4Ny', 1, '2026-01-25 09:30:00', '2026-03-16 09:30:00'),
  (29, 6, 'rvelasco', '$2y$10$k9Xr2Lq8Vw3Zt6Pn1Hs4Jd7Fb0Mc5Gy8Ue2Ri6To9Wa3Qx1Ep4Ny', 1, '2026-02-08 12:30:00', '2026-02-28 12:30:00'),
  (30, 5, 'nvaldez', '$2y$10$k9Xr2Lq8Vw3Zt6Pn1Hs4Jd7Fb0Mc5Gy8Ue2Ri6To9Wa3Qx1Ep4Ny', 1, '2026-02-22 08:30:00', '2026-04-09 08:30:00'),
  (1, 5, 'jsantos', '$2y$10$k9Xr2Lq8Vw3Zt6Pn1Hs4Jd7Fb0Mc5Gy8Ue2Ri6To9Wa3Qx1Ep4Ny', 1, '2026-03-07 12:30:00', '2026-04-25 12:30:00'),
  (2, 5, 'mreyes', '$2y$10$k9Xr2Lq8Vw3Zt6Pn1Hs4Jd7Fb0Mc5Gy8Ue2Ri6To9Wa3Qx1Ep4Ny', 1, '2026-03-24 10:30:00', '2026-04-09 10:30:00'),
  (23, 4, 'nrivera', '$2y$10$k9Xr2Lq8Vw3Zt6Pn1Hs4Jd7Fb0Mc5Gy8Ue2Ri6To9Wa3Qx1Ep4Ny', 1, '2026-04-06 16:30:00', '2026-05-07 16:30:00'),
  (24, 4, 'rmorales', '$2y$10$k9Xr2Lq8Vw3Zt6Pn1Hs4Jd7Fb0Mc5Gy8Ue2Ri6To9Wa3Qx1Ep4Ny', 1, '2026-04-26 13:30:00', '2026-05-30 13:30:00'),
  (25, 4, 'apanganiban', '$2y$10$k9Xr2Lq8Vw3Zt6Pn1Hs4Jd7Fb0Mc5Gy8Ue2Ri6To9Wa3Qx1Ep4Ny', 1, '2026-05-07 14:30:00', '2026-05-23 14:30:00'),
  (26, 4, 'galcantara', '$2y$10$k9Xr2Lq8Vw3Zt6Pn1Hs4Jd7Fb0Mc5Gy8Ue2Ri6To9Wa3Qx1Ep4Ny', 1, '2026-05-24 11:30:00', '2026-06-08 11:30:00'),
  (6, 3, 'rgarcia', '$2y$10$k9Xr2Lq8Vw3Zt6Pn1Hs4Jd7Fb0Mc5Gy8Ue2Ri6To9Wa3Qx1Ep4Ny', 1, '2026-06-07 09:30:00', '2026-07-06 09:30:00'),
  (7, 3, 'rmendoza', '$2y$10$k9Xr2Lq8Vw3Zt6Pn1Hs4Jd7Fb0Mc5Gy8Ue2Ri6To9Wa3Qx1Ep4Ny', 1, '2026-06-26 12:30:00', '2026-07-12 12:30:00'),
  (8, 3, 'ltorres', '$2y$10$k9Xr2Lq8Vw3Zt6Pn1Hs4Jd7Fb0Mc5Gy8Ue2Ri6To9Wa3Qx1Ep4Ny', 1, '2026-07-10 08:30:00', '2026-09-08 08:30:00'),
  (15, 2, 'enavarro', '$2y$10$k9Xr2Lq8Vw3Zt6Pn1Hs4Jd7Fb0Mc5Gy8Ue2Ri6To9Wa3Qx1Ep4Ny', 1, '2026-07-21 13:30:00', '2026-09-02 13:30:00'),
  (11, 2, 'maquino', '$2y$10$k9Xr2Lq8Vw3Zt6Pn1Hs4Jd7Fb0Mc5Gy8Ue2Ri6To9Wa3Qx1Ep4Ny', 1, '2026-08-05 11:30:00', '2026-09-09 11:30:00'),
  (16, 7, 'lsalazar', '$2y$10$k9Xr2Lq8Vw3Zt6Pn1Hs4Jd7Fb0Mc5Gy8Ue2Ri6To9Wa3Qx1Ep4Ny', 1, '2026-08-19 15:30:00', '2026-09-11 15:30:00'),
  (12, 7, 'jcastillo', '$2y$10$k9Xr2Lq8Vw3Zt6Pn1Hs4Jd7Fb0Mc5Gy8Ue2Ri6To9Wa3Qx1Ep4Ny', 1, '2026-09-07 13:30:00', '2026-09-21 13:30:00'),
  (17, 7, 'dpascual', '$2y$10$k9Xr2Lq8Vw3Zt6Pn1Hs4Jd7Fb0Mc5Gy8Ue2Ri6To9Wa3Qx1Ep4Ny', 1, '2026-09-20 08:30:00', NULL),
  (13, 8, 'rflores', '$2y$10$k9Xr2Lq8Vw3Zt6Pn1Hs4Jd7Fb0Mc5Gy8Ue2Ri6To9Wa3Qx1Ep4Ny', 1, '2026-10-05 15:30:00', '2026-11-10 15:30:00'),
  (20, 8, 'jlim', '$2y$10$k9Xr2Lq8Vw3Zt6Pn1Hs4Jd7Fb0Mc5Gy8Ue2Ri6To9Wa3Qx1Ep4Ny', 0, '2026-10-21 16:30:00', '2026-11-13 16:30:00');

-- tools: 30 records
INSERT INTO tools (asset_code, tool_name, tool_category_id, building_id, custodian_id, unit, quantity_on_hand, condition_status, availability, acquired_on) VALUES
  ('PT-001', 'Cordless Drill (Makita DF333)', 1, 3, NULL, 'pc', 1, 'Good', 'Available', '2023-01-05'),
  ('PT-002', 'Angle Grinder 4 in', 1, 10, 28, 'pc', 1, 'Good', 'Available', '2024-02-06'),
  ('PT-003', 'Circular Saw 7 in', 1, 10, 27, 'pc', 1, 'Fair', 'Available', '2025-03-07'),
  ('PT-004', 'Rotary Hammer', 1, 5, 28, 'pc', 1, 'Fair', 'Maintenance', '2023-04-08'),
  ('PT-005', 'Jigsaw', 1, 10, NULL, 'pc', 1, 'Good', 'Available', '2024-05-09'),
  ('PT-006', 'Impact Driver', 1, 10, 19, 'pc', 0, 'Fair', 'Borrowed', '2025-06-10'),
  ('HT-001', 'Pipe Wrench Set', 2, 3, NULL, 'set', 1, 'Fair', 'Available', '2023-03-05'),
  ('HT-002', 'Claw Hammer', 2, 10, 13, 'pc', 1, 'Fair', 'Available', '2024-04-06'),
  ('HT-003', 'Measuring Tape 50 m', 2, 10, 16, 'pc', 0, 'Good', 'Borrowed', '2025-05-07'),
  ('HT-004', 'Socket Wrench Set', 2, 1, 29, 'set', 1, 'Good', 'Available', '2023-06-08'),
  ('HT-005', 'Aluminum Ladder 12 ft', 2, 10, NULL, 'pc', 1, 'Fair', 'Available', '2024-07-09'),
  ('HT-006', 'Caulking Gun', 2, 10, 19, 'pc', 1, 'Poor', 'Disposal', '2025-08-10'),
  ('SE-001', 'Basketball (Molten GG7)', 3, 10, NULL, 'pc', 1, 'Good', 'Available', '2023-05-05'),
  ('SE-002', 'Volleyball (Mikasa V200W)', 3, 5, 19, 'pc', 1, 'Good', 'Available', '2024-06-06'),
  ('SE-003', 'Badminton Racket Set', 3, 5, 27, 'set', 1, 'Good', 'Available', '2025-07-07'),
  ('SE-004', 'Table Tennis Set', 3, 5, 29, 'set', 1, 'Good', 'Available', '2023-08-08'),
  ('SE-005', 'Football Size 5', 3, 5, NULL, 'pc', 1, 'Fair', 'Available', '2024-09-09'),
  ('SE-006', 'Tournament Chess Set', 3, 5, 19, 'set', 1, 'Good', 'Available', '2025-10-10'),
  ('IT-001', 'Laptop (Lenovo ThinkPad E14)', 4, 7, NULL, 'pc', 1, 'Good', 'Available', '2023-07-05'),
  ('IT-002', 'Projector (Epson EB-X51)', 4, 7, 15, 'pc', 1, 'Excellent', 'Available', '2024-08-06'),
  ('IT-003', 'Portable PA System', 4, 7, 30, 'set', 0, 'Good', 'Borrowed', '2025-09-07'),
  ('IT-004', 'HDMI Cable 10 m', 4, 3, 13, 'pc', 0, 'Good', 'Borrowed', '2023-10-08'),
  ('IT-005', 'Extension Reel 25 m', 4, 7, NULL, 'pc', 1, 'Fair', 'Available', '2024-11-09'),
  ('IT-006', 'Digital Camera', 4, 7, 17, 'pc', 0, 'Good', 'Borrowed', '2025-12-10'),
  ('SM-001', 'Electrical Tape', 5, 5, NULL, 'roll', 26, 'Good', 'Available', '2023-09-05'),
  ('SM-002', 'Disinfectant Spray', 5, 1, 11, 'can', 29, 'Fair', 'Available', '2024-10-06'),
  ('SM-003', 'Cable Zip Ties', 5, 1, 12, 'pack', 29, 'Fair', 'Available', '2025-11-07'),
  ('SM-004', 'Paint Brush 2 in', 5, 3, 15, 'pc', 39, 'Good', 'Available', '2023-12-08'),
  ('SM-005', 'Welding Rods', 5, 1, NULL, 'box', 32, 'Good', 'Available', '2024-01-09'),
  ('SM-006', 'Isopropyl Alcohol 1 L', 5, 1, 19, 'bottle', 15, 'Fair', 'Available', '2025-02-10');

-- borrow_transactions: 25 records
INSERT INTO borrow_transactions (borrower_id, issued_by, borrowed_at, due_at, returned_at) VALUES
  (16, 18, '2026-08-03 12:00:00', '2026-08-04 12:00:00', '2026-08-05 12:00:00'),
  (14, 16, '2026-08-07 08:00:00', '2026-08-10 08:00:00', '2026-08-10 00:00:00'),
  (17, 16, '2026-08-13 12:00:00', '2026-08-14 12:00:00', '2026-08-14 05:00:00'),
  (21, 16, '2026-08-17 08:00:00', '2026-08-18 08:00:00', '2026-08-18 06:00:00'),
  (1, 17, '2026-08-21 08:00:00', '2026-08-26 08:00:00', '2026-08-26 03:00:00'),
  (21, 16, '2026-08-25 13:00:00', '2026-08-30 13:00:00', '2026-08-31 13:00:00'),
  (3, 16, '2026-08-27 09:00:00', '2026-09-01 09:00:00', '2026-08-31 17:00:00'),
  (6, 17, '2026-09-02 13:00:00', '2026-09-04 13:00:00', '2026-09-04 12:00:00'),
  (20, 16, '2026-09-06 12:00:00', '2026-09-11 12:00:00', '2026-09-11 04:00:00'),
  (27, 18, '2026-09-08 08:00:00', '2026-09-11 08:00:00', '2026-09-11 02:00:00'),
  (29, 17, '2026-09-13 12:00:00', '2026-09-14 12:00:00', '2026-09-15 12:00:00'),
  (12, 17, '2026-09-18 10:00:00', '2026-09-21 10:00:00', '2026-09-20 21:00:00'),
  (4, 17, '2026-09-21 12:00:00', '2026-09-22 12:00:00', '2026-09-22 11:00:00'),
  (30, 17, '2026-09-24 10:00:00', '2026-10-01 10:00:00', '2026-09-30 23:00:00'),
  (23, 16, '2026-09-28 10:00:00', '2026-09-30 10:00:00', '2026-09-29 17:00:00'),
  (27, 16, '2026-10-02 08:00:00', '2026-10-07 08:00:00', '2026-10-08 08:00:00'),
  (24, 17, '2026-10-06 10:00:00', '2026-10-07 10:00:00', '2026-10-06 20:00:00'),
  (8, 17, '2026-10-11 12:00:00', '2026-10-13 12:00:00', '2026-10-13 01:00:00'),
  (2, 17, '2026-10-15 12:00:00', '2026-10-17 12:00:00', '2026-10-16 19:00:00'),
  (28, 17, '2026-10-19 09:00:00', '2026-10-22 09:00:00', '2026-10-22 02:00:00'),
  (19, 18, '2026-10-23 13:00:00', '2026-10-30 13:00:00', '2026-10-31 13:00:00'),
  (28, 16, '2026-11-16 10:00:00', '2026-11-20 10:00:00', NULL),
  (24, 16, '2026-11-19 11:00:00', '2026-11-23 11:00:00', NULL),
  (12, 18, '2026-11-22 12:00:00', '2026-12-04 17:00:00', NULL),
  (8, 17, '2026-11-25 13:00:00', '2026-12-04 17:00:00', NULL);

-- borrow_items: 57 records
INSERT INTO borrow_items (borrow_id, tool_id, quantity, returned_quantity, condition_on_return) VALUES
  (1, 18, 1, 1, 'Excellent'),
  (1, 23, 1, 1, 'Fair'),
  (1, 16, 1, 1, 'Excellent'),
  (1, 21, 1, 1, 'Good'),
  (1, 6, 1, 1, 'Fair'),
  (2, 8, 1, 1, 'Fair'),
  (2, 19, 1, 1, 'Good'),
  (2, 1, 1, 1, 'Good'),
  (2, 9, 1, 1, 'Fair'),
  (2, 20, 1, 1, 'Fair'),
  (3, 15, 1, 1, 'Fair'),
  (3, 20, 1, 1, 'Excellent'),
  (3, 10, 1, 1, 'Excellent'),
  (4, 29, 5, 0, NULL),
  (5, 13, 1, 1, 'Fair'),
  (5, 2, 1, 1, 'Good'),
  (6, 9, 1, 1, 'Fair'),
  (6, 16, 1, 1, 'Good'),
  (7, 25, 5, 0, NULL),
  (8, 11, 1, 1, 'Excellent'),
  (8, 5, 1, 1, 'Fair'),
  (8, 14, 1, 1, 'Excellent'),
  (9, 10, 1, 1, 'Excellent'),
  (9, 17, 1, 1, 'Good'),
  (10, 8, 1, 1, 'Good'),
  (10, 29, 4, 0, NULL),
  (11, 2, 1, 1, 'Good'),
  (11, 23, 1, 1, 'Good'),
  (11, 18, 1, 1, 'Fair'),
  (12, 1, 1, 1, 'Excellent'),
  (12, 15, 1, 1, 'Fair'),
  (13, 23, 1, 1, 'Good'),
  (13, 29, 3, 0, NULL),
  (14, 7, 1, 1, 'Good'),
  (14, 6, 1, 1, 'Fair'),
  (15, 14, 1, 1, 'Excellent'),
  (15, 21, 1, 1, 'Good'),
  (16, 1, 1, 1, 'Good'),
  (16, 30, 5, 0, NULL),
  (17, 7, 1, 1, 'Good'),
  (17, 8, 1, 1, 'Excellent'),
  (18, 14, 1, 1, 'Good'),
  (18, 22, 1, 1, 'Excellent'),
  (18, 10, 1, 1, 'Good'),
  (19, 7, 1, 1, 'Good'),
  (19, 25, 2, 0, NULL),
  (20, 13, 1, 1, 'Good'),
  (20, 6, 1, 1, 'Good'),
  (21, 2, 1, 1, 'Excellent'),
  (21, 18, 1, 1, 'Good'),
  (22, 6, 1, 0, NULL),
  (22, 26, 4, 0, NULL),
  (23, 22, 1, 0, NULL),
  (24, 24, 1, 0, NULL),
  (24, 21, 1, 0, NULL),
  (25, 9, 1, 0, NULL),
  (25, 27, 5, 0, NULL);

-- trip_tickets: 25 records
INSERT INTO trip_tickets (trip_no, vehicle_id, driver_id, requested_by, destination, purpose, departure_at, return_at, status) VALUES
  ('TR-2026-0001', 1, 1, 18, 'Twin Lakes, Valencia', 'Educational field trip (Grade 11 Science)', '2026-09-12 06:30:00', '2026-09-12 11:30:00', 'Completed'),
  ('TR-2026-0002', 3, 1, 15, 'Dumaguete City Hall', 'Deliver permit documents', '2026-08-13 09:00:00', '2026-08-13 12:00:00', 'Completed'),
  ('TR-2026-0003', 2, 3, 25, 'Sibulan Airport', 'Guest pick-up', '2026-08-18 08:00:00', '2026-08-18 11:00:00', 'Completed'),
  ('TR-2026-0004', 7, 1, 27, 'Bais City', 'Community extension program', '2026-08-23 07:00:00', '2026-08-23 10:00:00', 'Completed'),
  ('TR-2026-0005', 2, 1, 26, 'Valencia Supply Depot', 'Pick up construction supplies', '2026-08-28 09:00:00', '2026-08-28 17:00:00', 'Completed'),
  ('TR-2026-0006', 3, 2, 16, 'Silliman University', 'Inter-school meeting', '2026-09-02 08:00:00', '2026-09-02 18:00:00', 'Cancelled'),
  ('TR-2026-0007', 1, 2, 26, 'Tanjay City', 'Sports meet transport', '2026-09-07 11:00:00', '2026-09-07 19:00:00', 'Completed'),
  ('TR-2026-0008', 7, 5, 27, 'Bacong Town Plaza', 'Outreach activity', '2026-09-12 08:00:00', '2026-09-12 13:00:00', 'Completed'),
  ('TR-2026-0009', 4, 3, 30, 'Zamboanguita', 'Marine biology fieldwork', '2026-09-17 10:00:00', '2026-09-17 20:00:00', 'Completed'),
  ('TR-2026-0010', 2, 1, 17, 'Dauin Marine Park', 'Field trip', '2026-09-22 10:00:00', '2026-09-22 15:00:00', 'Completed'),
  ('TR-2026-0011', 3, 3, 16, 'Provincial Capitol', 'Submit reports', '2026-09-27 10:00:00', '2026-09-27 15:00:00', 'Completed'),
  ('TR-2026-0012', 2, 3, 19, 'Amlan Hydro Plant', 'Engineering plant visit', '2026-10-02 10:00:00', '2026-10-02 15:00:00', 'Completed'),
  ('TR-2026-0013', 4, 1, 30, 'Sibulan Campus', 'Inter-campus meeting', '2026-10-07 07:00:00', '2026-10-07 10:00:00', 'Completed'),
  ('TR-2026-0014', 8, 2, 19, 'Dumaguete Port', 'Shipment pick-up', '2026-10-12 11:00:00', '2026-10-12 21:00:00', 'Completed'),
  ('TR-2026-0015', 1, 2, 18, 'Valencia Forest Camp', 'Leadership seminar', '2026-10-17 07:00:00', '2026-10-17 17:00:00', 'Completed'),
  ('TR-2026-0016', 2, 4, 23, 'Twin Lakes, Valencia', 'Educational field trip (Grade 11 Science)', '2026-10-22 11:00:00', '2026-10-22 16:00:00', 'Completed'),
  ('TR-2026-0017', 4, 4, 27, 'Dumaguete City Hall', 'Deliver permit documents', '2026-10-27 07:00:00', '2026-10-27 12:00:00', 'Completed'),
  ('TR-2026-0018', 4, 2, 15, 'Sibulan Airport', 'Guest pick-up', '2026-11-01 08:00:00', '2026-11-01 16:00:00', 'Cancelled'),
  ('TR-2026-0019', 8, 4, 18, 'Bais City', 'Community extension program', '2026-11-06 07:00:00', '2026-11-06 10:00:00', 'Completed'),
  ('TR-2026-0020', 7, 3, 23, 'Valencia Supply Depot', 'Pick up construction supplies', '2026-11-11 07:00:00', '2026-11-11 17:00:00', 'Completed'),
  ('TR-2026-0021', 4, 5, 24, 'Silliman University', 'Inter-school meeting', '2026-11-16 09:00:00', '2026-11-16 19:00:00', 'Completed'),
  ('TR-2026-0022', 3, 2, 17, 'Tanjay City', 'Sports meet transport', '2026-11-29 07:30:00', '2026-11-29 12:30:00', 'In Transit'),
  ('TR-2026-0023', 7, 3, 23, 'Bacong Town Plaza', 'Outreach activity', '2026-11-26 09:00:00', '2026-11-26 14:00:00', 'Completed'),
  ('TR-2026-0024', 5, 5, 18, 'Zamboanguita', 'Marine biology fieldwork', '2026-12-01 08:00:00', '2026-12-01 18:00:00', 'Approved'),
  ('TR-2026-0025', 4, 5, 24, 'Dauin Marine Park', 'Field trip', '2026-12-06 10:00:00', '2026-12-06 15:00:00', 'Submitted');

-- trip_passengers: 50 records
INSERT INTO trip_passengers (trip_id, personnel_id, seat_no) VALUES
  (1, 29, 1),
  (1, 27, 2),
  (1, 6, 3),
  (1, 28, 4),
  (1, 26, 5),
  (1, 20, 6),
  (1, 17, 7),
  (1, 7, 8),
  (1, 12, 9),
  (1, 30, 10),
  (1, 10, 11),
  (1, 13, 12),
  (1, 19, 13),
  (1, 21, 14),
  (1, 15, 15),
  (2, 30, 1),
  (2, 17, 2),
  (2, 26, 3),
  (4, 26, 1),
  (5, 13, 1),
  (5, 25, 2),
  (6, 24, 1),
  (6, 25, 2),
  (7, 7, 1),
  (9, 20, 1),
  (9, 21, 2),
  (10, 15, 1),
  (10, 18, 2),
  (11, 21, 1),
  (11, 27, 2),
  (11, 18, 3),
  (11, 19, 4),
  (13, 21, 1),
  (13, 20, 2),
  (13, 13, 3),
  (13, 14, 4),
  (14, 30, 1),
  (15, 6, 1),
  (17, 30, 1),
  (17, 18, 2),
  (17, 8, 3),
  (17, 21, 4),
  (18, 15, 1),
  (19, 25, 1),
  (22, 25, 1),
  (23, 6, 1),
  (24, 17, 1),
  (24, 12, 2),
  (25, 21, 1),
  (25, 10, 2);

-- work_orders: 25 records
INSERT INTO work_orders (wo_no, building_id, reported_by, title, priority, status, reported_at, completed_at) VALUES
  ('WO-0001', 3, 29, 'Renovate comfort rooms, phase 1', 'Urgent', 'Completed', '2026-08-05 12:00:00', '2026-08-14 15:00:00'),
  ('WO-0002', 3, 25, 'Renovate comfort rooms, phase 2', 'Medium', 'Completed', '2026-08-09 10:00:00', '2026-08-16 12:00:00'),
  ('WO-0003', 1, 28, 'Renovate comfort rooms, phase 3', 'Low', 'Completed', '2026-08-13 11:00:00', '2026-08-16 13:00:00'),
  ('WO-0004', 5, 23, 'Repaint corridor walls', 'High', 'Pending', '2026-11-13 09:00:00', NULL),
  ('WO-0005', 3, 7, 'Replace broken window latch', 'Medium', 'Completed', '2026-08-21 13:00:00', '2026-08-27 15:00:00'),
  ('WO-0006', 7, 27, 'Service split-type aircon', 'High', 'In Progress', '2026-11-15 09:00:00', NULL),
  ('WO-0007', 4, 27, 'Repair door lock', 'Medium', 'In Progress', '2026-11-16 09:00:00', NULL),
  ('WO-0008', 2, 27, 'Rewire faculty-room outlets', 'Low', 'Completed', '2026-09-02 12:00:00', '2026-09-08 14:00:00'),
  ('WO-0009', 2, 23, 'Fix water heater', 'High', 'Completed', '2026-09-06 08:00:00', '2026-09-14 13:00:00'),
  ('WO-0010', 4, 30, 'Replace damaged floor tiles', 'Urgent', 'Cancelled', '2026-09-10 15:00:00', NULL),
  ('WO-0011', 8, 7, 'Install shelving', 'Medium', 'Pending', '2026-11-20 09:00:00', NULL),
  ('WO-0012', 1, 8, 'Repair gate hinge', 'Medium', 'In Progress', '2026-11-21 09:00:00', NULL),
  ('WO-0013', 10, 29, 'Clean and fix gutter', 'Low', 'Pending', '2026-11-22 09:00:00', NULL),
  ('WO-0014', 4, 8, 'Fix flickering lights', 'Low', 'Completed', '2026-09-26 12:00:00', '2026-10-02 16:00:00'),
  ('WO-0015', 7, 30, 'Replace water pump seal', 'Medium', 'Completed', '2026-09-30 11:00:00', '2026-10-09 14:00:00'),
  ('WO-0016', 4, 23, 'Repair leaking roof', 'Medium', 'Completed', '2026-10-04 15:00:00', '2026-10-11 21:00:00'),
  ('WO-0017', 8, 23, 'Replace busted ceiling lights', 'Low', 'Completed', '2026-10-08 15:00:00', '2026-10-10 21:00:00'),
  ('WO-0018', 3, 7, 'Fix clogged comfort-room sink', 'Medium', 'Completed', '2026-10-12 14:00:00', '2026-10-21 15:00:00'),
  ('WO-0019', 4, 7, 'Repaint corridor walls', 'Urgent', 'Completed', '2026-10-16 12:00:00', '2026-10-23 15:00:00'),
  ('WO-0020', 3, 27, 'Replace broken window latch', 'Low', 'In Progress', '2026-10-20 14:00:00', NULL),
  ('WO-0021', 5, 24, 'Service split-type aircon', 'Low', 'Cancelled', '2026-10-24 09:00:00', NULL),
  ('WO-0022', 6, 24, 'Repair door lock', 'High', 'In Progress', '2026-10-28 12:00:00', NULL),
  ('WO-0023', 1, 29, 'Rewire faculty-room outlets', 'Medium', 'Completed', '2026-11-01 14:00:00', '2026-11-08 20:00:00'),
  ('WO-0024', 1, 6, 'Fix water heater', 'Low', 'Completed', '2026-11-05 15:00:00', '2026-11-12 20:00:00'),
  ('WO-0025', 10, 8, 'Replace damaged floor tiles', 'High', 'Completed', '2026-11-09 10:00:00', '2026-11-18 16:00:00');

-- work_order_assignments: 62 records
INSERT INTO work_order_assignments (work_order_id, personnel_id, task_role, assigned_at, hours_worked) VALUES
  (1, 11, 'Lead', '2026-08-05 14:00:00', 4.75),
  (1, 7, 'Helper', '2026-08-05 14:00:00', 8.4),
  (1, 19, 'Helper', '2026-08-05 14:00:00', 14.43),
  (1, 16, 'Helper', '2026-08-05 14:00:00', 23.28),
  (1, 14, 'Helper', '2026-08-05 14:00:00', 8.31),
  (1, 12, 'Helper', '2026-08-05 14:00:00', 7.39),
  (1, 18, 'Helper', '2026-08-05 14:00:00', 7.88),
  (2, 16, 'Lead', '2026-08-09 12:00:00', 5.02),
  (2, 11, 'Helper', '2026-08-09 12:00:00', 8.24),
  (2, 15, 'Helper', '2026-08-09 12:00:00', 22.78),
  (2, 6, 'Helper', '2026-08-09 12:00:00', 9.23),
  (2, 17, 'Helper', '2026-08-09 12:00:00', 20.16),
  (2, 20, 'Helper', '2026-08-09 12:00:00', 20.53),
  (2, 8, 'Helper', '2026-08-09 12:00:00', 10.89),
  (3, 13, 'Lead', '2026-08-13 13:00:00', 12.41),
  (3, 14, 'Helper', '2026-08-13 13:00:00', 16.63),
  (3, 18, 'Helper', '2026-08-13 13:00:00', 5.02),
  (3, 21, 'Helper', '2026-08-13 13:00:00', 7.61),
  (3, 15, 'Helper', '2026-08-13 13:00:00', 8.81),
  (3, 19, 'Helper', '2026-08-13 13:00:00', 8.94),
  (4, 14, 'Lead', '2026-11-13 11:00:00', 0),
  (4, 18, 'Helper', '2026-11-13 11:00:00', 0),
  (5, 7, 'Lead', '2026-08-21 15:00:00', 1.02),
  (5, 13, 'Helper', '2026-08-21 15:00:00', 1.53),
  (6, 16, 'Lead', '2026-11-15 11:00:00', 5.39),
  (7, 20, 'Lead', '2026-11-16 11:00:00', 2.76),
  (8, 13, 'Lead', '2026-09-02 14:00:00', 1.49),
  (9, 20, 'Lead', '2026-09-06 10:00:00', 8.7),
  (9, 17, 'Helper', '2026-09-06 10:00:00', 7.22),
  (10, 11, 'Lead', '2026-09-10 17:00:00', 0),
  (10, 13, 'Helper', '2026-09-10 17:00:00', 0),
  (10, 21, 'Helper', '2026-09-10 17:00:00', 0),
  (11, 21, 'Lead', '2026-11-20 11:00:00', 0),
  (12, 11, 'Lead', '2026-11-21 11:00:00', 3.89),
  (12, 19, 'Helper', '2026-11-21 11:00:00', 5.24),
  (12, 20, 'Helper', '2026-11-21 11:00:00', 2.27),
  (13, 8, 'Lead', '2026-11-22 11:00:00', 0),
  (14, 15, 'Lead', '2026-09-26 14:00:00', 3.52),
  (14, 7, 'Helper', '2026-09-26 14:00:00', 7.59),
  (15, 16, 'Lead', '2026-09-30 13:00:00', 1.45),
  (15, 12, 'Helper', '2026-09-30 13:00:00', 5.45),
  (15, 20, 'Helper', '2026-09-30 13:00:00', 1.74),
  (16, 19, 'Lead', '2026-10-04 17:00:00', 7.55),
  (16, 18, 'Helper', '2026-10-04 17:00:00', 4.27),
  (16, 7, 'Helper', '2026-10-04 17:00:00', 3.66),
  (17, 15, 'Lead', '2026-10-08 17:00:00', 7.88),
  (17, 16, 'Helper', '2026-10-08 17:00:00', 7.6),
  (18, 19, 'Lead', '2026-10-12 16:00:00', 5.8),
  (19, 13, 'Lead', '2026-10-16 14:00:00', 4.22),
  (19, 11, 'Helper', '2026-10-16 14:00:00', 7.62),
  (19, 7, 'Helper', '2026-10-16 14:00:00', 1.68),
  (20, 20, 'Lead', '2026-10-20 16:00:00', 7.93),
  (20, 18, 'Helper', '2026-10-20 16:00:00', 8.96),
  (21, 15, 'Lead', '2026-10-24 11:00:00', 0),
  (22, 19, 'Lead', '2026-10-28 14:00:00', 7.02),
  (23, 14, 'Lead', '2026-11-01 16:00:00', 8.51),
  (23, 6, 'Helper', '2026-11-01 16:00:00', 1.07),
  (23, 13, 'Helper', '2026-11-01 16:00:00', 8.16),
  (24, 15, 'Lead', '2026-11-05 17:00:00', 8.26),
  (24, 7, 'Helper', '2026-11-05 17:00:00', 7.41),
  (25, 12, 'Lead', '2026-11-09 12:00:00', 6.92),
  (25, 14, 'Helper', '2026-11-09 12:00:00', 6.02);

-- safety_inspections: 25 records
INSERT INTO safety_inspections (building_id, inspector_id, inspected_on, remarks) VALUES
  (1, 26, '2026-09-09', 'Routine monthly check'),
  (2, 26, '2026-09-10', 'Follow-up on last month''s findings'),
  (3, 23, '2026-09-11', 'Follow-up on last month''s findings'),
  (4, 24, '2026-09-12', 'Follow-up on last month''s findings'),
  (5, 25, '2026-09-13', NULL),
  (6, 26, '2026-09-14', 'Routine monthly check'),
  (7, 23, '2026-09-15', NULL),
  (8, 26, '2026-09-16', 'Routine monthly check'),
  (9, 25, '2026-09-17', NULL),
  (10, 25, '2026-09-18', 'Follow-up on last month''s findings'),
  (1, 26, '2026-10-07', NULL),
  (2, 24, '2026-10-08', NULL),
  (3, 25, '2026-10-09', 'Follow-up on last month''s findings'),
  (4, 25, '2026-10-10', 'Routine monthly check'),
  (5, 25, '2026-10-11', NULL),
  (6, 23, '2026-10-12', NULL),
  (7, 25, '2026-10-13', NULL),
  (8, 23, '2026-10-14', 'Follow-up on last month''s findings'),
  (9, 24, '2026-10-15', 'Follow-up on last month''s findings'),
  (10, 24, '2026-10-16', NULL),
  (1, 25, '2026-11-04', 'Follow-up on last month''s findings'),
  (3, 24, '2026-11-06', 'Follow-up on last month''s findings'),
  (5, 26, '2026-11-08', NULL),
  (6, 24, '2026-11-09', 'Routine monthly check'),
  (9, 23, '2026-11-12', NULL);

-- inspection_results: 60 records
INSERT INTO inspection_results (inspection_id, item_id, result, remarks) VALUES
  (1, 6, 'Pass', NULL),
  (1, 4, 'Fail', 'Needs replacement or repair'),
  (1, 8, 'Pass', NULL),
  (1, 9, 'Pass', NULL),
  (1, 5, 'Pass', NULL),
  (2, 6, 'Pass', NULL),
  (2, 8, 'Pass', NULL),
  (2, 9, 'Pass', NULL),
  (2, 7, 'Pass', NULL),
  (2, 10, 'Pass', NULL),
  (3, 6, 'Pass', NULL),
  (3, 4, 'Pass', NULL),
  (3, 8, 'Pass', NULL),
  (3, 7, 'Pass', NULL),
  (4, 5, 'Fail', 'Needs replacement or repair'),
  (4, 1, 'Fail', 'Needs replacement or repair'),
  (4, 2, 'Fail', 'Needs replacement or repair'),
  (4, 3, 'Pass', NULL),
  (5, 5, 'Pass', NULL),
  (5, 7, 'Pass', NULL),
  (6, 5, 'Pass', NULL),
  (6, 8, 'Pass', NULL),
  (7, 5, 'Fail', 'Needs replacement or repair'),
  (7, 2, 'Pass', NULL),
  (8, 2, 'Pass', NULL),
  (8, 8, 'Pass', NULL),
  (9, 3, 'Pass', NULL),
  (9, 6, 'Fail', 'Needs replacement or repair'),
  (10, 9, 'Pass', NULL),
  (10, 6, 'Pass', NULL),
  (11, 1, 'Pass', NULL),
  (11, 9, 'Pass', NULL),
  (12, 6, 'Pass', NULL),
  (12, 10, 'Pass', NULL),
  (13, 10, 'Pass', NULL),
  (13, 7, 'Pass', NULL),
  (14, 8, 'Pass', NULL),
  (14, 5, 'Pass', NULL),
  (15, 3, 'Pass', NULL),
  (15, 6, 'Pass', NULL),
  (16, 1, 'Fail', 'Needs replacement or repair'),
  (16, 9, 'Pass', NULL),
  (17, 7, 'Pass', NULL),
  (17, 2, 'Pass', NULL),
  (18, 3, 'Pass', NULL),
  (18, 7, 'Pass', NULL),
  (19, 9, 'Fail', 'Needs replacement or repair'),
  (19, 6, 'Pass', NULL),
  (20, 7, 'Pass', NULL),
  (20, 3, 'Pass', NULL),
  (21, 9, 'Pass', NULL),
  (21, 1, 'Fail', 'Needs replacement or repair'),
  (22, 8, 'Fail', 'Needs replacement or repair'),
  (22, 6, 'Pass', NULL),
  (23, 4, 'Pass', NULL),
  (23, 9, 'Pass', NULL),
  (24, 1, 'Pass', NULL),
  (24, 2, 'Pass', NULL),
  (25, 4, 'Pass', NULL),
  (25, 3, 'Fail', 'Needs replacement or repair');

-- waste_logs: 30 records
INSERT INTO waste_logs (building_id, log_date, bio_kg, non_bio_kg, hazardous_kg, logged_by) VALUES
  (1, '2026-11-24', 19.47, 5.36, 0, 8),
  (2, '2026-11-24', 5.98, 14.19, 1.2, 8),
  (3, '2026-11-24', 14.35, 17.26, 2.4, 8),
  (4, '2026-11-24', 20.3, 15.32, 2.4, 6),
  (5, '2026-11-24', 21.88, 6.34, 0.5, 7),
  (6, '2026-11-24', 9.12, 5.79, 4.57, 10),
  (7, '2026-11-24', 20.61, 3.79, 2.4, 10),
  (8, '2026-11-24', 19.73, 3.14, 1.2, 7),
  (9, '2026-11-24', 21.93, 4.1, 0, 10),
  (10, '2026-11-24', 8.96, 14.17, 0.5, 7),
  (1, '2026-11-25', 21.72, 17.47, 0, 7),
  (2, '2026-11-25', 7.62, 6.96, 1.2, 8),
  (3, '2026-11-25', 10.69, 4.54, 1.2, 10),
  (4, '2026-11-25', 18.22, 13.85, 2.4, 8),
  (5, '2026-11-25', 15.92, 12.93, 2.4, 7),
  (6, '2026-11-25', 14.01, 6.06, 2.88, 7),
  (7, '2026-11-25', 7.1, 10.56, 1.2, 10),
  (8, '2026-11-25', 23.61, 2.73, 2.4, 8),
  (9, '2026-11-25', 22.72, 13.64, 0.5, 10),
  (10, '2026-11-25', 11.66, 16.99, 0, 6),
  (1, '2026-11-26', 20.85, 11.92, 0, 6),
  (2, '2026-11-26', 22.14, 17.93, 0.5, 6),
  (3, '2026-11-26', 7.13, 14.72, 2.4, 10),
  (4, '2026-11-26', 21.81, 8.83, 2.4, 10),
  (5, '2026-11-26', 16.51, 14.32, 0.5, 8),
  (6, '2026-11-26', 22.81, 12.85, 3.72, 8),
  (7, '2026-11-26', 23.28, 16.43, 2.4, 7),
  (8, '2026-11-26', 12.69, 15.25, 2.4, 6),
  (9, '2026-11-26', 20.89, 11.83, 1.2, 6),
  (10, '2026-11-26', 12.21, 6.42, 0, 8);

-- =====================================================================
-- 3. VIEWS  (each joins 3-5 tables and filters or groups the rows)
-- =====================================================================

-- V1. Who is on duty: active personnel with their department, work group and system account (5 tables)
CREATE OR REPLACE VIEW vw_active_personnel_directory AS
SELECT p.employee_no,
       CONCAT_WS(' ', p.first_name, p.middle_name, p.last_name) AS full_name,
       c.category_name                       AS work_group,
       p.position_title,
       d.department_name                     AS department,
       p.employment_type,
       COALESCE(r.role_name, '(no account)') AS system_role,
       u.username
FROM personnel p
JOIN departments d           ON d.department_id = p.department_id
JOIN personnel_categories c  ON c.category_id   = p.category_id
LEFT JOIN users u            ON u.personnel_id  = p.personnel_id AND u.is_active = TRUE
LEFT JOIN roles r            ON r.role_id       = u.role_id
WHERE p.status = 'Active';

-- V2. Equipment that is still out, and how late it is (5 tables)
CREATE OR REPLACE VIEW vw_open_borrowings AS
SELECT bt.borrow_id,
       CONCAT(p.first_name, ' ', p.last_name)            AS borrower,
       t.asset_code,
       t.tool_name,
       tc.category_name                                  AS category,
       bi.quantity - bi.returned_quantity                AS quantity_out,
       bt.borrowed_at,
       bt.due_at,
       GREATEST(DATEDIFF(NOW(), bt.due_at), 0)           AS days_overdue,
       CASE WHEN NOW() > bt.due_at THEN 'Overdue' ELSE 'On time' END AS return_status
FROM borrow_transactions bt
JOIN personnel p        ON p.personnel_id      = bt.borrower_id
JOIN borrow_items bi    ON bi.borrow_id        = bt.borrow_id
JOIN tools t            ON t.tool_id           = bi.tool_id
JOIN tool_categories tc ON tc.tool_category_id = t.tool_category_id
WHERE bt.returned_at IS NULL
  AND tc.is_consumable = FALSE
  AND bi.returned_quantity < bi.quantity;

-- V3. How much each equipment category is used (4 tables, GROUP BY + HAVING)
CREATE OR REPLACE VIEW vw_tool_usage_by_category AS
SELECT tc.category_name,
       COUNT(DISTINCT t.tool_id)                              AS tools_borrowed,
       COUNT(DISTINCT bt.borrow_id)                           AS times_borrowed,
       SUM(bi.quantity)                                       AS units_lent,
       ROUND(AVG(TIMESTAMPDIFF(HOUR, bt.borrowed_at, bt.returned_at)) / 24, 1) AS avg_days_out,
       MAX(bt.borrowed_at)                                    AS last_borrowed_at
FROM tool_categories tc
JOIN tools t                ON t.tool_category_id = tc.tool_category_id
JOIN borrow_items bi        ON bi.tool_id         = t.tool_id
JOIN borrow_transactions bt ON bt.borrow_id       = bi.borrow_id
GROUP BY tc.tool_category_id, tc.category_name
HAVING COUNT(DISTINCT bt.borrow_id) >= 1;

-- V4. Trip manifest: each non-cancelled trip with its vehicle, driver and passenger count (4 tables)
CREATE OR REPLACE VIEW vw_trip_manifest_summary AS
SELECT tt.trip_no,
       tt.departure_at,
       tt.destination,
       CONCAT(v.model, ' (', v.plate_no, ')')               AS vehicle,
       CONCAT(d.first_name, ' ', d.last_name)               AS driver,
       tt.status,
       COUNT(tp.personnel_id)                               AS passengers,
       v.seating_capacity - 1 - COUNT(tp.personnel_id)      AS seats_left
FROM trip_tickets tt
JOIN vehicles v              ON v.vehicle_id   = tt.vehicle_id
JOIN personnel d             ON d.personnel_id = tt.driver_id
LEFT JOIN trip_passengers tp ON tp.trip_id     = tt.trip_id
WHERE tt.status <> 'Cancelled'
GROUP BY tt.trip_id, tt.trip_no, tt.departure_at, tt.destination, v.model, v.plate_no, v.seating_capacity, d.first_name, d.last_name, tt.status;

-- V5. Safety findings: checklist items that failed, per building (4 tables)
CREATE OR REPLACE VIEW vw_building_safety_findings AS
SELECT b.building_name,
       ii.item_group,
       ii.item_name,
       COUNT(*)             AS times_failed,
       MAX(si.inspected_on) AS last_failed_on
FROM buildings b
JOIN safety_inspections si ON si.building_id   = b.building_id
JOIN inspection_results ir ON ir.inspection_id = si.inspection_id
JOIN inspection_items ii   ON ii.item_id       = ir.item_id
WHERE ir.result = 'Fail'
GROUP BY b.building_id, b.building_name, ii.item_id, ii.item_group, ii.item_name;

-- V6. Workload per worker across repair jobs (5 tables)
CREATE OR REPLACE VIEW vw_personnel_workload AS
SELECT p.employee_no,
       CONCAT(p.first_name, ' ', p.last_name)                                   AS worker,
       c.category_name                                                          AS work_group,
       d.department_code,
       COUNT(*)                                                                 AS work_orders,
       SUM(CASE WHEN wo.status IN ('Pending', 'In Progress') THEN 1 ELSE 0 END) AS open_work_orders,
       SUM(wa.hours_worked)                                                     AS total_hours
FROM personnel p
JOIN departments d              ON d.department_id  = p.department_id
JOIN personnel_categories c     ON c.category_id    = p.category_id
JOIN work_order_assignments wa  ON wa.personnel_id  = p.personnel_id
JOIN work_orders wo             ON wo.work_order_id = wa.work_order_id
WHERE wo.status <> 'Cancelled'
GROUP BY p.personnel_id, p.employee_no, p.first_name, p.last_name, c.category_name, d.department_code;

-- V7. Waste Watch: monthly totals per building and who weighed them (3 tables)
CREATE OR REPLACE VIEW vw_monthly_waste_by_building AS
SELECT b.building_name,
       DATE_FORMAT(w.log_date, '%Y-%m')                         AS month,
       COUNT(*)                                                 AS weigh_ins,
       SUM(w.bio_kg)                                            AS bio_kg,
       SUM(w.non_bio_kg)                                        AS non_bio_kg,
       SUM(w.hazardous_kg)                                      AS hazardous_kg,
       SUM(w.bio_kg + w.non_bio_kg + w.hazardous_kg)            AS total_kg,
       GROUP_CONCAT(DISTINCT p.first_name ORDER BY p.first_name SEPARATOR ', ') AS weighed_by
FROM buildings b
JOIN waste_logs w ON w.building_id   = b.building_id
JOIN personnel p  ON p.personnel_id  = w.logged_by
GROUP BY b.building_id, b.building_name, DATE_FORMAT(w.log_date, '%Y-%m');


-- =====================================================================
-- 4. STORED PROCEDURES  (input parameters + aggregate functions)
-- =====================================================================
DELIMITER $$

-- P1. Borrowing per equipment category within a date range
DROP PROCEDURE IF EXISTS sp_borrowing_summary $$
CREATE PROCEDURE sp_borrowing_summary(IN p_from DATE, IN p_to DATE)
BEGIN
  IF p_from IS NULL OR p_to IS NULL OR p_to < p_from THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Give a start date and an end date that is not before it.';
  END IF;
  SELECT tc.category_name,
         COUNT(DISTINCT bt.borrow_id)   AS slips,
         COUNT(DISTINCT bt.borrower_id) AS borrowers,
         SUM(bi.quantity)               AS units_lent,
         ROUND(AVG(CASE WHEN bt.returned_at IS NOT NULL AND tc.is_consumable = FALSE
                        THEN TIMESTAMPDIFF(HOUR, bt.borrowed_at, bt.returned_at) END) / 24, 2) AS avg_days_out,
         SUM(CASE WHEN bt.returned_at IS NULL AND tc.is_consumable = FALSE THEN 1 ELSE 0 END) AS still_out
  FROM borrow_transactions bt
  JOIN borrow_items bi    ON bi.borrow_id = bt.borrow_id
  JOIN tools t            ON t.tool_id = bi.tool_id
  JOIN tool_categories tc ON tc.tool_category_id = t.tool_category_id
  WHERE bt.borrowed_at >= p_from AND bt.borrowed_at < p_to + INTERVAL 1 DAY
  GROUP BY tc.tool_category_id, tc.category_name
  ORDER BY units_lent DESC;
END $$

-- P2. Search equipment by keyword (name OR code OR category), optionally only what can be borrowed now
DROP PROCEDURE IF EXISTS sp_search_tools $$
CREATE PROCEDURE sp_search_tools(IN p_keyword VARCHAR(50), IN p_available_only BOOLEAN)
BEGIN
  DECLARE k VARCHAR(52) DEFAULT CONCAT('%', COALESCE(TRIM(p_keyword), ''), '%');
  SELECT t.asset_code, t.tool_name, tc.category_name, b.building_name AS stored_at,
         t.availability, t.quantity_on_hand,
         COUNT(bi.borrow_id)  AS times_borrowed,
         MAX(bt.borrowed_at)  AS last_borrowed_at
  FROM tools t
  JOIN tool_categories tc          ON tc.tool_category_id = t.tool_category_id
  JOIN buildings b                 ON b.building_id = t.building_id
  LEFT JOIN borrow_items bi        ON bi.tool_id = t.tool_id
  LEFT JOIN borrow_transactions bt ON bt.borrow_id = bi.borrow_id
  WHERE (t.tool_name LIKE k OR t.asset_code LIKE k OR tc.category_name LIKE k)
    AND (COALESCE(p_available_only, FALSE) = FALSE OR t.availability = 'Available')
    AND NOT t.availability = 'Disposal'
  GROUP BY t.tool_id, t.asset_code, t.tool_name, tc.category_name, b.building_name, t.availability, t.quantity_on_hand
  ORDER BY times_borrowed DESC, t.tool_name;
END $$

-- P3. Waste totals per building for a period; pass NULL as the building to see every building
DROP PROCEDURE IF EXISTS sp_waste_totals $$
CREATE PROCEDURE sp_waste_totals(IN p_from DATE, IN p_to DATE, IN p_building_code VARCHAR(10))
BEGIN
  SELECT b.building_code, b.building_name,
         COUNT(*)                                                 AS days_logged,
         SUM(w.bio_kg)                                            AS bio_kg,
         SUM(w.non_bio_kg)                                        AS non_bio_kg,
         SUM(w.hazardous_kg)                                      AS hazardous_kg,
         SUM(w.bio_kg + w.non_bio_kg + w.hazardous_kg)            AS total_kg,
         ROUND(AVG(w.bio_kg + w.non_bio_kg + w.hazardous_kg), 2)  AS avg_kg_per_day,
         MAX(w.hazardous_kg)                                      AS peak_hazardous_kg,
         MIN(w.bio_kg + w.non_bio_kg + w.hazardous_kg)            AS lightest_day_kg
  FROM waste_logs w
  JOIN buildings b ON b.building_id = w.building_id
  WHERE w.log_date BETWEEN p_from AND p_to
    AND (p_building_code IS NULL OR b.building_code = p_building_code)
  GROUP BY b.building_id, b.building_code, b.building_name
  ORDER BY total_kg DESC;
END $$

-- P4. How much each vehicle was used in a year, or one month of it (NULL month = whole year)
DROP PROCEDURE IF EXISTS sp_vehicle_utilization $$
CREATE PROCEDURE sp_vehicle_utilization(IN p_year SMALLINT, IN p_month TINYINT)
BEGIN
  SELECT v.plate_no, v.model, v.status AS current_status,
         COUNT(tt.trip_id)                                                        AS trips,
         ROUND(COALESCE(SUM(TIMESTAMPDIFF(MINUTE, tt.departure_at, tt.return_at)), 0) / 60, 1) AS hours_on_road,
         ROUND(AVG(COALESCE(px.riders, 0)), 1)                                    AS avg_passengers,
         MAX(COALESCE(px.riders, 0))                                              AS max_passengers
  FROM vehicles v
  LEFT JOIN trip_tickets tt
         ON tt.vehicle_id = v.vehicle_id
        AND YEAR(tt.departure_at) = p_year
        AND (p_month IS NULL OR MONTH(tt.departure_at) = p_month)
        AND tt.status IN ('Completed', 'In Transit')
  LEFT JOIN (SELECT trip_id, COUNT(*) AS riders FROM trip_passengers GROUP BY trip_id) px ON px.trip_id = tt.trip_id
  GROUP BY v.vehicle_id, v.plate_no, v.model, v.status
  ORDER BY trips DESC, hours_on_road DESC;
END $$

-- P5. Workers' repair workload; optional department, and a minimum number of hours
DROP PROCEDURE IF EXISTS sp_personnel_workload $$
CREATE PROCEDURE sp_personnel_workload(IN p_department_code VARCHAR(10), IN p_min_hours DECIMAL(6,2))
BEGIN
  SELECT p.employee_no, CONCAT(p.first_name, ' ', p.last_name) AS worker, p.position_title,
         COUNT(wa.work_order_id)                                         AS jobs,
         SUM(CASE WHEN wa.task_role = 'Lead' THEN 1 ELSE 0 END)          AS jobs_led,
         SUM(wa.hours_worked)                                            AS total_hours,
         ROUND(AVG(wa.hours_worked), 2)                                  AS avg_hours_per_job,
         MAX(wa.assigned_at)                                             AS last_assigned_at
  FROM personnel p
  JOIN departments d             ON d.department_id = p.department_id
  JOIN work_order_assignments wa ON wa.personnel_id = p.personnel_id
  JOIN work_orders wo            ON wo.work_order_id = wa.work_order_id
  WHERE (p_department_code IS NULL OR d.department_code = p_department_code)
    AND wo.status <> 'Cancelled'
  GROUP BY p.personnel_id, p.employee_no, p.first_name, p.last_name, p.position_title
  HAVING SUM(wa.hours_worked) >= COALESCE(p_min_hours, 0)
  ORDER BY total_hours DESC;
END $$

-- P6. Safety inspection pass rate per building; set p_below_rate to list only buildings under that percentage
DROP PROCEDURE IF EXISTS sp_inspection_pass_rate $$
CREATE PROCEDURE sp_inspection_pass_rate(IN p_from DATE, IN p_to DATE, IN p_below_rate DECIMAL(5,2))
BEGIN
  SELECT b.building_name,
         COUNT(DISTINCT si.inspection_id)                            AS inspections,
         SUM(CASE WHEN ir.result = 'Pass' THEN 1 ELSE 0 END)         AS items_passed,
         SUM(CASE WHEN ir.result = 'Fail' THEN 1 ELSE 0 END)         AS items_failed,
         ROUND(100 * SUM(CASE WHEN ir.result = 'Pass' THEN 1 ELSE 0 END)
                   / NULLIF(SUM(CASE WHEN ir.result <> 'N/A' THEN 1 ELSE 0 END), 0), 1) AS pass_rate_pct,
         MAX(si.inspected_on)                                        AS last_inspected_on
  FROM buildings b
  JOIN safety_inspections si ON si.building_id = b.building_id
  JOIN inspection_results ir ON ir.inspection_id = si.inspection_id
  WHERE si.inspected_on BETWEEN p_from AND p_to
  GROUP BY b.building_id, b.building_name
  HAVING p_below_rate IS NULL OR pass_rate_pct < p_below_rate
  ORDER BY pass_rate_pct, b.building_name;
END $$

-- P7. Accounts created in a date range, per role (NULL role = every role)
DROP PROCEDURE IF EXISTS sp_users_registered $$
CREATE PROCEDURE sp_users_registered(IN p_from DATE, IN p_to DATE, IN p_role VARCHAR(30))
BEGIN
  SELECT r.role_name,
         COUNT(u.user_id)                                             AS accounts_created,
         SUM(CASE WHEN u.is_active THEN 1 ELSE 0 END)                 AS still_active,
         SUM(CASE WHEN u.user_id IS NOT NULL AND u.last_login_at IS NULL THEN 1 ELSE 0 END) AS never_signed_in,
         MIN(u.created_at)                                            AS first_created,
         MAX(u.created_at)                                            AS last_created
  FROM roles r
  LEFT JOIN users u ON u.role_id = r.role_id
                   AND u.created_at >= p_from AND u.created_at < p_to + INTERVAL 1 DAY
  WHERE p_role IS NULL OR r.role_name = p_role
  GROUP BY r.role_id, r.role_name
  ORDER BY accounts_created DESC, r.role_name;
END $$

-- P8. Borrowers with equipment overdue by at least p_min_days as of a given moment
DROP PROCEDURE IF EXISTS sp_overdue_report $$
CREATE PROCEDURE sp_overdue_report(IN p_as_of DATETIME, IN p_min_days INT)
BEGIN
  SELECT CONCAT(p.first_name, ' ', p.last_name)        AS borrower,
         p.contact_no,
         COUNT(*)                                       AS items_overdue,
         GROUP_CONCAT(t.asset_code ORDER BY t.asset_code SEPARATOR ', ') AS asset_codes,
         MIN(bt.due_at)                                 AS earliest_due,
         MAX(DATEDIFF(p_as_of, bt.due_at))              AS max_days_overdue
  FROM borrow_transactions bt
  JOIN personnel p        ON p.personnel_id = bt.borrower_id
  JOIN borrow_items bi    ON bi.borrow_id = bt.borrow_id
  JOIN tools t            ON t.tool_id = bi.tool_id
  JOIN tool_categories tc ON tc.tool_category_id = t.tool_category_id
  WHERE bt.returned_at IS NULL
    AND bt.due_at < p_as_of
    AND NOT tc.is_consumable
    AND bi.returned_quantity < bi.quantity
    AND DATEDIFF(p_as_of, bt.due_at) >= COALESCE(p_min_days, 0)
  GROUP BY p.personnel_id, p.first_name, p.last_name, p.contact_no
  ORDER BY max_days_overdue DESC;
END $$


-- =====================================================================
-- 5. TRIGGERS  (validation, automatic stock updates and audit trail)
-- =====================================================================

-- T1. BEFORE INSERT users: clean the username, refuse duplicates and accounts for people who are not active
DROP TRIGGER IF EXISTS trg_users_before_insert $$
CREATE TRIGGER trg_users_before_insert BEFORE INSERT ON users FOR EACH ROW
BEGIN
  DECLARE msg VARCHAR(255);
  SET NEW.username = LOWER(TRIM(NEW.username));
  IF NEW.username = '' OR NEW.username REGEXP '[^a-z0-9._]' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A username may only use letters, numbers, dots and underscores.';
  END IF;
  IF EXISTS (SELECT 1 FROM users WHERE username = NEW.username) THEN
    SET msg = CONCAT('The username "', NEW.username, '" is already taken.');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = msg;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM personnel WHERE personnel_id = NEW.personnel_id AND status = 'Active') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Only active personnel can be given a UBRA account.';
  END IF;
END $$

-- T2. BEFORE INSERT borrow_items: the tool must be available and in stock, and the slip still open
DROP TRIGGER IF EXISTS trg_borrow_items_before_insert $$
CREATE TRIGGER trg_borrow_items_before_insert BEFORE INSERT ON borrow_items FOR EACH ROW
BEGIN
  DECLARE v_name VARCHAR(80);
  DECLARE v_avail VARCHAR(20);
  DECLARE v_qty INT;
  DECLARE v_consumable BOOLEAN;
  DECLARE msg VARCHAR(255);
  SELECT t.tool_name, t.availability, t.quantity_on_hand, tc.is_consumable
    INTO v_name, v_avail, v_qty, v_consumable
  FROM tools t JOIN tool_categories tc ON tc.tool_category_id = t.tool_category_id
  WHERE t.tool_id = NEW.tool_id;
  IF EXISTS (SELECT 1 FROM borrow_transactions WHERE borrow_id = NEW.borrow_id AND returned_at IS NOT NULL) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'This borrowing slip is already closed.';
  END IF;
  IF v_avail <> 'Available' THEN
    SET msg = CONCAT(v_name, ' cannot be borrowed: it is ', v_avail, '.');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = msg;
  END IF;
  IF NOT v_consumable AND NEW.quantity <> 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Equipment that is returned is borrowed one unit per line.';
  END IF;
  IF NEW.quantity > v_qty THEN
    SET msg = CONCAT('Only ', v_qty, ' left of ', v_name, '.');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = msg;
  END IF;
  SET NEW.returned_quantity = 0, NEW.condition_on_return = NULL;
END $$

-- T3. AFTER INSERT borrow_items: take the units out of stock; returnable equipment becomes "Borrowed"
DROP TRIGGER IF EXISTS trg_borrow_items_after_insert $$
CREATE TRIGGER trg_borrow_items_after_insert AFTER INSERT ON borrow_items FOR EACH ROW
BEGIN
  UPDATE tools t
  JOIN tool_categories tc ON tc.tool_category_id = t.tool_category_id
  SET t.availability     = CASE WHEN tc.is_consumable = FALSE THEN 'Borrowed' ELSE t.availability END,
      t.quantity_on_hand = t.quantity_on_hand - NEW.quantity
  WHERE t.tool_id = NEW.tool_id;
END $$

-- T4. AFTER UPDATE borrow_items: a return puts the units back; when everything on the slip is back, close the slip
DROP TRIGGER IF EXISTS trg_borrow_items_after_update $$
CREATE TRIGGER trg_borrow_items_after_update AFTER UPDATE ON borrow_items FOR EACH ROW
BEGIN
  IF NEW.returned_quantity > OLD.returned_quantity THEN
    UPDATE tools
    SET availability     = CASE WHEN availability = 'Borrowed' THEN 'Available' ELSE availability END,
        condition_status = COALESCE(NEW.condition_on_return, condition_status),
        quantity_on_hand = quantity_on_hand + (NEW.returned_quantity - OLD.returned_quantity)
    WHERE tool_id = NEW.tool_id;

    IF NOT EXISTS (SELECT 1 FROM borrow_items bi
                   JOIN tools t ON t.tool_id = bi.tool_id
                   JOIN tool_categories tc ON tc.tool_category_id = t.tool_category_id
                   WHERE bi.borrow_id = NEW.borrow_id AND tc.is_consumable = FALSE AND bi.returned_quantity < bi.quantity) THEN
      UPDATE borrow_transactions SET returned_at = NOW() WHERE borrow_id = NEW.borrow_id AND returned_at IS NULL;
    END IF;
  END IF;
END $$

-- T5. AFTER UPDATE tools: record every change of availability or condition in the audit trail
DROP TRIGGER IF EXISTS trg_tools_after_update $$
CREATE TRIGGER trg_tools_after_update AFTER UPDATE ON tools FOR EACH ROW
BEGIN
  IF NOT (NEW.availability <=> OLD.availability) OR NOT (NEW.condition_status <=> OLD.condition_status) THEN
    INSERT INTO audit_log (table_name, record_id, action, details, changed_by)
    VALUES ('tools', NEW.tool_id, 'UPDATE',
            CONCAT(NEW.asset_code, ': availability ', OLD.availability, ' -> ', NEW.availability,
                   ', condition ', OLD.condition_status, ' -> ', NEW.condition_status,
                   ', stock ', OLD.quantity_on_hand, ' -> ', NEW.quantity_on_hand),
            CURRENT_USER());
  END IF;
END $$

-- T6. BEFORE UPDATE work_orders: closed jobs stay closed; completing a job needs a worker and stamps the time
DROP TRIGGER IF EXISTS trg_work_orders_before_update $$
CREATE TRIGGER trg_work_orders_before_update BEFORE UPDATE ON work_orders FOR EACH ROW
BEGIN
  IF OLD.status IN ('Completed', 'Cancelled') AND NEW.status <> OLD.status THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A completed or cancelled work order cannot change status. Open a new one instead.';
  END IF;
  IF NEW.status = 'Completed' AND OLD.status <> 'Completed' THEN
    IF NOT EXISTS (SELECT 1 FROM work_order_assignments WHERE work_order_id = NEW.work_order_id) THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Assign at least one worker before completing a work order.';
    END IF;
    SET NEW.completed_at = COALESCE(NEW.completed_at, NOW());
  ELSEIF NEW.status <> 'Completed' THEN
    SET NEW.completed_at = NULL;
  END IF;
END $$

-- T7. BEFORE INSERT trip_passengers: no riders on closed trips, the driver is not a passenger, and the vehicle is not overfilled
DROP TRIGGER IF EXISTS trg_trip_passengers_before_insert $$
CREATE TRIGGER trg_trip_passengers_before_insert BEFORE INSERT ON trip_passengers FOR EACH ROW
BEGIN
  DECLARE v_cap INT;
  DECLARE v_driver INT;
  DECLARE v_status VARCHAR(20);
  DECLARE v_riders INT;
  DECLARE msg VARCHAR(255);
  SELECT v.seating_capacity, tt.driver_id, tt.status INTO v_cap, v_driver, v_status
  FROM trip_tickets tt JOIN vehicles v ON v.vehicle_id = tt.vehicle_id
  WHERE tt.trip_id = NEW.trip_id;
  SELECT COUNT(*) INTO v_riders FROM trip_passengers WHERE trip_id = NEW.trip_id;
  IF v_status IN ('Completed', 'Cancelled') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Passengers cannot be added to a completed or cancelled trip.';
  END IF;
  IF NEW.personnel_id = v_driver THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'The driver cannot also be listed as a passenger.';
  END IF;
  IF v_riders + 1 > v_cap - 1 THEN
    SET msg = CONCAT('The vehicle is full: it seats ', v_cap - 1, ' passengers besides the driver.');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = msg;
  END IF;
END $$

-- T8. BEFORE DELETE trip_tickets: trips that already happened (or are under way) are kept as records
DROP TRIGGER IF EXISTS trg_trip_tickets_before_delete $$
CREATE TRIGGER trg_trip_tickets_before_delete BEFORE DELETE ON trip_tickets FOR EACH ROW
BEGIN
  IF OLD.status IN ('In Transit', 'Completed') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A trip that is in transit or completed cannot be deleted. Cancel it instead.';
  END IF;
END $$

-- T9. BEFORE INSERT waste_logs: no future dates, no empty weigh-ins, only active staff may log
DROP TRIGGER IF EXISTS trg_waste_logs_before_insert $$
CREATE TRIGGER trg_waste_logs_before_insert BEFORE INSERT ON waste_logs FOR EACH ROW
BEGIN
  IF NEW.log_date > CURDATE() THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A weigh-in cannot be dated in the future.';
  END IF;
  IF NEW.bio_kg + NEW.non_bio_kg + NEW.hazardous_kg = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Enter the weight of at least one bin.';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM personnel WHERE personnel_id = NEW.logged_by AND status = 'Active') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Only active personnel can record a weigh-in.';
  END IF;
END $$

-- T10. AFTER UPDATE personnel: log status and department changes; someone made inactive loses system access
DROP TRIGGER IF EXISTS trg_personnel_after_update $$
CREATE TRIGGER trg_personnel_after_update AFTER UPDATE ON personnel FOR EACH ROW
BEGIN
  IF NOT (NEW.status <=> OLD.status) OR NOT (NEW.department_id <=> OLD.department_id) THEN
    INSERT INTO audit_log (table_name, record_id, action, details, changed_by)
    VALUES ('personnel', NEW.personnel_id, 'UPDATE',
            CONCAT(NEW.employee_no, ': status ', OLD.status, ' -> ', NEW.status,
                   ', department ', OLD.department_id, ' -> ', NEW.department_id),
            CURRENT_USER());
  END IF;
  IF NEW.status = 'Inactive' AND OLD.status <> 'Inactive' THEN
    UPDATE users SET is_active = FALSE WHERE personnel_id = NEW.personnel_id;
  END IF;
END $$

DELIMITER ;

-- End of script
