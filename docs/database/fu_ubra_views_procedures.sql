-- =====================================================================
-- UBRA - views and stored procedures for the LIVE system database (fu_ubra)
--
-- Read-only objects: they only SELECT, so the web and mobile app keep
-- working exactly as before. No triggers are added here on purpose.
-- Safe to run again at any time (each object is dropped and re-created),
-- for example after importing a fresh copy of the database.
--
-- Run with:  mysql -u root fu_ubra < fu_ubra_views_procedures.sql
-- =====================================================================
USE fu_ubra;

-- =====================================================================
-- VIEWS
-- =====================================================================

-- V1. Active personnel with their department and system account (3 tables)
CREATE OR REPLACE VIEW vw_active_personnel_directory AS
SELECT p.emp_id                               AS employee_id,
       p.full_name,
       p.position,
       COALESCE(d.name, 'Unassigned')         AS department,
       p.employment_type,
       COALESCE(u.role, '(no account)')       AS system_role,
       u.username
FROM personnel p
LEFT JOIN departments d ON d.id = p.department_id
LEFT JOIN users u       ON u.emp_id = p.emp_id
WHERE p.is_archived = 0
  AND p.status = 'Active';

-- V2. Equipment still out, with the borrower's contact number and how late it is (3 tables)
CREATE OR REPLACE VIEW vw_open_borrowings AS
SELECT b.id                                           AS borrow_id,
       t.asset_code,
       t.asset_name,
       t.category,
       b.borrower,
       b.department,
       p.contact_number,
       b.quantity,
       b.borrowed_date,
       b.expected_return,
       GREATEST(DATEDIFF(CURDATE(), b.expected_return), 0) AS days_overdue,
       CASE WHEN b.expected_return < CURDATE() THEN 'Overdue' ELSE 'On time' END AS return_status
FROM borrow_records b
JOIN tools t           ON t.id = b.tool_id
LEFT JOIN personnel p  ON p.full_name = b.borrower AND p.is_archived = 0
WHERE b.status = 'Borrowed'
  AND b.is_archived = 0;

-- V3. How much each equipment category is borrowed and returned (3 tables, GROUP BY + HAVING)
CREATE OR REPLACE VIEW vw_tool_usage_by_category AS
SELECT t.category,
       COUNT(DISTINCT t.id)                                     AS items_borrowed,
       COUNT(b.id)                                              AS times_borrowed,
       SUM(b.quantity)                                          AS units_lent,
       SUM(CASE WHEN b.status = 'Borrowed' THEN 1 ELSE 0 END)   AS still_out,
       COUNT(r.id)                                              AS returns_recorded,
       MAX(b.borrowed_date)                                     AS last_borrowed
FROM tools t
JOIN borrow_records b      ON b.tool_id = t.id AND b.is_archived = 0
LEFT JOIN return_records r ON r.borrow_id = b.id
WHERE t.is_archived = 0
GROUP BY t.category
HAVING COUNT(b.id) > 0;

-- V4. Trip tickets with requester, department, driver and vehicle (4 tables)
CREATE OR REPLACE VIEW vw_trip_ticket_summary AS
SELECT tr.trip_id,
       tr.travel_date,
       tr.departure_time,
       tr.return_time,
       tr.destination,
       COALESCE(rq.full_name, 'Unknown')                                   AS requester,
       COALESCE(d.name, '—')                                               AS department,
       COALESCE(dr.full_name, 'Unassigned')                                AS driver,
       COALESCE(CONCAT(v.vehicle_name, ' (', v.plate_no, ')'), 'Unassigned') AS vehicle,
       tr.status
FROM travel_requests tr
LEFT JOIN personnel rq  ON rq.id = tr.requester_id
LEFT JOIN personnel dr  ON dr.id = tr.assigned_driver_id
LEFT JOIN departments d ON d.id  = tr.department_id
LEFT JOIN vehicles v    ON v.id  = tr.assigned_vehicle_id
WHERE tr.is_archived = 0
  AND tr.status NOT IN ('Rejected', 'Cancelled');

-- V5. Fleet status: each vehicle with its driver, department and trip counts (4 tables, GROUP BY)
CREATE OR REPLACE VIEW vw_vehicle_fleet_status AS
SELECT v.plate_no,
       v.vehicle_name,
       v.type,
       v.availability,
       v.gps_status,
       v.inspection_status,
       COALESCE(p.full_name, 'Unassigned')                                AS assigned_driver,
       COALESCE(d.name, 'Unassigned')                                     AS department,
       COUNT(tr.id)                                                       AS trips,
       SUM(CASE WHEN tr.status = 'Completed' THEN 1 ELSE 0 END)           AS trips_completed,
       MAX(tr.travel_date)                                                AS last_trip_date
FROM vehicles v
LEFT JOIN personnel p        ON p.id = v.driver_id
LEFT JOIN departments d      ON d.id = v.department_id
LEFT JOIN travel_requests tr ON tr.assigned_vehicle_id = v.id AND tr.is_archived = 0
WHERE v.is_archived = 0
GROUP BY v.id, v.plate_no, v.vehicle_name, v.type, v.availability, v.gps_status, v.inspection_status, p.full_name, d.name;

-- V6. One line per building: waste this month, open repair requests and latest safety status (3 tables)
CREATE OR REPLACE VIEW vw_building_status AS
SELECT ws.building,
       COALESCE(w.month_kg, 0)          AS waste_kg_this_month,
       COALESCE(w.month_hazardous, 0)   AS hazardous_kg_this_month,
       COALESCE(wo.open_requests, 0)    AS open_repair_requests,
       COALESCE(wo.urgent_requests, 0)  AS urgent_repair_requests,
       COALESCE(si.safety_status, 'Not inspected') AS latest_safety_status,
       si.inspected_at                  AS last_inspected_at
FROM (SELECT DISTINCT building FROM waste_stations WHERE is_archived = 0) ws
LEFT JOIN (SELECT s.building,
                  SUM(l.bio_kg + l.non_bio_kg + l.hazardous_kg) AS month_kg,
                  SUM(l.hazardous_kg)                           AS month_hazardous
           FROM waste_logs l JOIN waste_stations s ON s.id = l.station_id
           WHERE l.log_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
           GROUP BY s.building) w ON w.building = ws.building
LEFT JOIN (SELECT building,
                  COUNT(*)                                             AS open_requests,
                  SUM(CASE WHEN priority = 'Urgent' THEN 1 ELSE 0 END) AS urgent_requests
           FROM work_orders WHERE status <> 'Completed'
           GROUP BY building) wo ON wo.building = ws.building
LEFT JOIN (SELECT x.building, x.safety_status, x.inspected_at
           FROM safety_inspections x
           WHERE x.inspected_at = (SELECT MAX(y.inspected_at) FROM safety_inspections y WHERE y.building = x.building)
          ) si ON si.building = ws.building;


-- =====================================================================
-- STORED PROCEDURES
-- =====================================================================
DELIMITER $$

-- P1. Borrowing per equipment category within a date range
DROP PROCEDURE IF EXISTS sp_borrowing_summary $$
CREATE PROCEDURE sp_borrowing_summary(IN p_from DATE, IN p_to DATE)
BEGIN
  IF p_from IS NULL OR p_to IS NULL OR p_to < p_from THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Give a start date and an end date that is not before it.';
  END IF;
  SELECT t.category,
         COUNT(b.id)                                             AS times_borrowed,
         COUNT(DISTINCT b.borrower)                              AS borrowers,
         SUM(b.quantity)                                         AS units_lent,
         ROUND(AVG(DATEDIFF(r.return_date, b.borrowed_date)), 1) AS avg_days_out,
         SUM(CASE WHEN b.status = 'Borrowed' THEN 1 ELSE 0 END)  AS still_out
  FROM borrow_records b
  JOIN tools t ON t.id = b.tool_id
  LEFT JOIN (SELECT borrow_id, MAX(return_date) AS return_date FROM return_records GROUP BY borrow_id) r ON r.borrow_id = b.id
  WHERE b.borrowed_date BETWEEN p_from AND p_to
    AND b.is_archived = 0
  GROUP BY t.category
  ORDER BY units_lent DESC;
END $$

-- P2. Search equipment by keyword (name OR code OR category OR location); optionally only what can be borrowed now
DROP PROCEDURE IF EXISTS sp_search_tools $$
CREATE PROCEDURE sp_search_tools(IN p_keyword VARCHAR(50), IN p_available_only BOOLEAN)
BEGIN
  DECLARE k VARCHAR(52) DEFAULT CONCAT('%', COALESCE(TRIM(p_keyword), ''), '%');
  SELECT t.asset_code, t.asset_name, t.category, t.location, t.availability, t.condition_status,
         COUNT(b.id)          AS times_borrowed,
         MAX(b.borrowed_date) AS last_borrowed
  FROM tools t
  LEFT JOIN borrow_records b ON b.tool_id = t.id
  WHERE (t.asset_name LIKE k OR t.asset_code LIKE k OR t.category LIKE k OR t.location LIKE k)
    AND (COALESCE(p_available_only, FALSE) = FALSE OR t.availability = 'Available')
    AND NOT t.is_archived
  GROUP BY t.id, t.asset_code, t.asset_name, t.category, t.location, t.availability, t.condition_status
  ORDER BY times_borrowed DESC, t.asset_name;
END $$

-- P3. Waste totals per building for a period; NULL building = every building
DROP PROCEDURE IF EXISTS sp_waste_totals $$
CREATE PROCEDURE sp_waste_totals(IN p_from DATE, IN p_to DATE, IN p_building VARCHAR(150))
BEGIN
  SELECT s.building,
         COUNT(*)                                                AS days_logged,
         SUM(l.bio_kg)                                           AS bio_kg,
         SUM(l.non_bio_kg)                                       AS non_bio_kg,
         SUM(l.hazardous_kg)                                     AS hazardous_kg,
         SUM(l.bio_kg + l.non_bio_kg + l.hazardous_kg)           AS total_kg,
         ROUND(AVG(l.bio_kg + l.non_bio_kg + l.hazardous_kg), 2) AS avg_kg_per_day,
         MAX(l.hazardous_kg)                                     AS peak_hazardous_kg
  FROM waste_logs l
  JOIN waste_stations s ON s.id = l.station_id
  WHERE l.log_date BETWEEN p_from AND p_to
    AND (p_building IS NULL OR s.building = p_building)
  GROUP BY s.building
  ORDER BY total_kg DESC;
END $$

-- P4. Vehicle use in a year, or one month of it (NULL month = whole year)
DROP PROCEDURE IF EXISTS sp_vehicle_utilization $$
CREATE PROCEDURE sp_vehicle_utilization(IN p_year SMALLINT, IN p_month TINYINT)
BEGIN
  SELECT v.plate_no, v.vehicle_name, v.availability,
         COUNT(tr.id)                                                              AS trips,
         ROUND(COALESCE(SUM(TIME_TO_SEC(TIMEDIFF(tr.return_time, tr.departure_time))), 0) / 3600, 1) AS hours_on_road,
         MIN(tr.travel_date)                                                       AS first_trip,
         MAX(tr.travel_date)                                                       AS last_trip
  FROM vehicles v
  LEFT JOIN travel_requests tr
         ON tr.assigned_vehicle_id = v.id
        AND YEAR(tr.travel_date) = p_year
        AND (p_month IS NULL OR MONTH(tr.travel_date) = p_month)
        AND tr.status IN ('Completed', 'In Transit')
        AND tr.is_archived = 0
  WHERE v.is_archived = 0
  GROUP BY v.id, v.plate_no, v.vehicle_name, v.availability
  ORDER BY trips DESC;
END $$

-- P5. Repair requests per building in a period; optional priority filter
DROP PROCEDURE IF EXISTS sp_work_order_summary $$
CREATE PROCEDURE sp_work_order_summary(IN p_from DATE, IN p_to DATE, IN p_priority VARCHAR(10))
BEGIN
  SELECT building,
         COUNT(*)                                                         AS requests,
         SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END)            AS completed,
         SUM(CASE WHEN status <> 'Completed' THEN 1 ELSE 0 END)           AS still_open,
         ROUND(AVG(CASE WHEN status = 'Completed' THEN TIMESTAMPDIFF(HOUR, created_at, completed_at) END), 1) AS avg_hours_to_finish,
         MAX(created_at)                                                  AS latest_request
  FROM work_orders
  WHERE created_at >= p_from AND created_at < p_to + INTERVAL 1 DAY
    AND (p_priority IS NULL OR priority = p_priority)
  GROUP BY building
  ORDER BY still_open DESC, requests DESC;
END $$

-- P6. Personnel head-count per department; optional status and position keyword
DROP PROCEDURE IF EXISTS sp_personnel_by_department $$
CREATE PROCEDURE sp_personnel_by_department(IN p_status VARCHAR(20), IN p_position_keyword VARCHAR(50))
BEGIN
  SELECT COALESCE(d.name, 'Unassigned')                                        AS department,
         COUNT(p.id)                                                           AS personnel,
         SUM(CASE WHEN p.employment_type = 'JobOrder' THEN 1 ELSE 0 END)       AS job_order,
         SUM(CASE WHEN p.employment_type <> 'JobOrder' OR p.employment_type IS NULL THEN 1 ELSE 0 END) AS regular,
         MIN(p.created_at)                                                     AS earliest_added,
         MAX(p.created_at)                                                     AS latest_added
  FROM personnel p
  LEFT JOIN departments d ON d.id = p.department_id
  WHERE p.is_archived = 0
    AND (p_status IS NULL OR p.status = p_status)
    AND (p_position_keyword IS NULL OR p.position LIKE CONCAT('%', p_position_keyword, '%'))
  GROUP BY d.id, d.name
  ORDER BY personnel DESC;
END $$

-- P7. Accounts created in a date range, per role (NULL role = every role)
DROP PROCEDURE IF EXISTS sp_users_registered $$
CREATE PROCEDURE sp_users_registered(IN p_from DATE, IN p_to DATE, IN p_role VARCHAR(50))
BEGIN
  SELECT role,
         COUNT(*)        AS accounts_created,
         MIN(created_at) AS first_created,
         MAX(created_at) AS last_created
  FROM users
  WHERE created_at >= p_from AND created_at < p_to + INTERVAL 1 DAY
    AND (p_role IS NULL OR role = p_role)
  GROUP BY role
  ORDER BY accounts_created DESC, role;
END $$

-- P8. Borrowers with equipment overdue by at least p_min_days as of a given date
DROP PROCEDURE IF EXISTS sp_overdue_report $$
CREATE PROCEDURE sp_overdue_report(IN p_as_of DATE, IN p_min_days INT)
BEGIN
  SELECT b.borrower,
         b.department,
         COUNT(*)                                                    AS items_overdue,
         GROUP_CONCAT(t.asset_code ORDER BY t.asset_code SEPARATOR ', ') AS asset_codes,
         MIN(b.expected_return)                                      AS earliest_due,
         MAX(DATEDIFF(p_as_of, b.expected_return))                   AS max_days_overdue
  FROM borrow_records b
  JOIN tools t ON t.id = b.tool_id
  WHERE b.status = 'Borrowed'
    AND b.is_archived = 0
    AND b.expected_return < p_as_of
    AND DATEDIFF(p_as_of, b.expected_return) >= COALESCE(p_min_days, 0)
  GROUP BY b.borrower, b.department
  ORDER BY max_days_overdue DESC;
END $$

DELIMITER ;
