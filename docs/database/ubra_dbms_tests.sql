-- =====================================================================
-- UBRA database - test and demonstration script
-- Run AFTER ubra_dbms.sql, with --force so the expected trigger errors
-- do not stop the script:
--     mysql -u root --force --table ubra_dbms < ubra_dbms_tests.sql
-- Everything that changes data runs inside a transaction that is
-- rolled back at the end, so the sample data stays as loaded.
-- =====================================================================
USE ubra_dbms;

-- ---------- A. Record counts per table ----------
SELECT 'roles' AS table_name, 'Parent' AS kind, COUNT(*) AS records FROM roles
UNION ALL SELECT 'departments', 'Parent', COUNT(*) FROM departments
UNION ALL SELECT 'personnel_categories', 'Parent', COUNT(*) FROM personnel_categories
UNION ALL SELECT 'buildings', 'Parent', COUNT(*) FROM buildings
UNION ALL SELECT 'tool_categories', 'Parent', COUNT(*) FROM tool_categories
UNION ALL SELECT 'vehicles', 'Parent', COUNT(*) FROM vehicles
UNION ALL SELECT 'inspection_items', 'Parent', COUNT(*) FROM inspection_items
UNION ALL SELECT 'personnel', 'Child', COUNT(*) FROM personnel
UNION ALL SELECT 'users', 'Child', COUNT(*) FROM users
UNION ALL SELECT 'tools', 'Child', COUNT(*) FROM tools
UNION ALL SELECT 'borrow_transactions', 'Child', COUNT(*) FROM borrow_transactions
UNION ALL SELECT 'trip_tickets', 'Child', COUNT(*) FROM trip_tickets
UNION ALL SELECT 'work_orders', 'Child', COUNT(*) FROM work_orders
UNION ALL SELECT 'safety_inspections', 'Child', COUNT(*) FROM safety_inspections
UNION ALL SELECT 'waste_logs', 'Child', COUNT(*) FROM waste_logs
UNION ALL SELECT 'borrow_items', 'Associative', COUNT(*) FROM borrow_items
UNION ALL SELECT 'trip_passengers', 'Associative', COUNT(*) FROM trip_passengers
UNION ALL SELECT 'work_order_assignments', 'Associative', COUNT(*) FROM work_order_assignments
UNION ALL SELECT 'inspection_results', 'Associative', COUNT(*) FROM inspection_results
UNION ALL SELECT 'audit_log', 'Log (filled by triggers)', COUNT(*) FROM audit_log;

-- ---------- B. Many-to-many demonstrations ----------
-- 1 parent -> 15 child rows: the field trip TR-2026-0001 carries 15 passengers
SELECT tt.trip_no, COUNT(*) AS passengers FROM trip_tickets tt JOIN trip_passengers tp ON tp.trip_id = tt.trip_id
WHERE tt.trip_id = 1 GROUP BY tt.trip_no;
-- 2 parents -> 10 child rows: borrowing slips 1 and 2 hold 5 tools each
SELECT bi.borrow_id, COUNT(*) AS tools_on_slip FROM borrow_items bi WHERE bi.borrow_id IN (1, 2) GROUP BY bi.borrow_id WITH ROLLUP;
-- 3 parents -> 20 child rows: work orders 1-3 have 7, 7 and 6 workers
SELECT wo.wo_no, COUNT(*) AS workers FROM work_orders wo JOIN work_order_assignments wa ON wa.work_order_id = wo.work_order_id
WHERE wo.work_order_id IN (1, 2, 3) GROUP BY wo.wo_no WITH ROLLUP;
-- 4 parents -> 18 child rows: inspections 1-4 checked 5, 5, 4 and 4 items
SELECT si.inspection_id, COUNT(*) AS items_checked FROM safety_inspections si JOIN inspection_results ir ON ir.inspection_id = si.inspection_id
WHERE si.inspection_id IN (1, 2, 3, 4) GROUP BY si.inspection_id WITH ROLLUP;
-- The other direction of the same relationship: one person rides on several trips
SELECT CONCAT(p.first_name, ' ', p.last_name) AS passenger, COUNT(*) AS trips FROM trip_passengers tp
JOIN personnel p ON p.personnel_id = tp.personnel_id GROUP BY p.personnel_id, p.first_name, p.last_name HAVING COUNT(*) > 2 ORDER BY trips DESC;

-- ---------- C. Views ----------
SELECT * FROM vw_active_personnel_directory LIMIT 8;
SELECT * FROM vw_open_borrowings;
SELECT * FROM vw_tool_usage_by_category;
SELECT * FROM vw_trip_manifest_summary ORDER BY departure_at LIMIT 8;
SELECT * FROM vw_building_safety_findings ORDER BY times_failed DESC, building_name LIMIT 8;
SELECT * FROM vw_personnel_workload ORDER BY total_hours DESC LIMIT 8;
SELECT * FROM vw_monthly_waste_by_building ORDER BY total_kg DESC LIMIT 8;

-- ---------- D. Stored procedures ----------
CALL sp_borrowing_summary('2026-08-01', '2026-11-30');
CALL sp_search_tools('drill', FALSE);
CALL sp_search_tools('set', TRUE);
CALL sp_waste_totals('2026-11-24', '2026-11-26', NULL);
CALL sp_waste_totals('2026-11-24', '2026-11-26', 'SCI');
CALL sp_vehicle_utilization(2026, NULL);
CALL sp_vehicle_utilization(2026, 9);
CALL sp_personnel_workload('BGM', 10);
CALL sp_inspection_pass_rate('2026-09-01', '2026-11-30', 80);
CALL sp_users_registered('2026-01-01', '2026-06-30', NULL);
CALL sp_users_registered('2026-01-01', '2026-12-31', 'Security');
CALL sp_overdue_report('2026-11-29 09:00:00', 1);
CALL sp_borrowing_summary('2026-11-30', '2026-11-01');   -- expected error: end date before start date

-- ---------- E. Triggers (changes are rolled back at the end) ----------
START TRANSACTION;

-- T1 users: username is lower-cased and trimmed; duplicates and inactive staff are refused
INSERT INTO users (personnel_id, role_id, username, password_hash) VALUES (18, 7, '  MDomingo.Tools ', REPEAT('x', 60));
SELECT user_id, username FROM users WHERE personnel_id = 18;
INSERT INTO users (personnel_id, role_id, username, password_hash) VALUES (19, 7, 'JSANTOS', REPEAT('x', 60));      -- expected error: taken ('jsantos' exists)
INSERT INTO users (personnel_id, role_id, username, password_hash) VALUES (22, 7, 'mgonzales', REPEAT('x', 60));    -- expected error: person is Inactive

-- T2 + T3 + T5 borrowing: stock checks, automatic stock change and audit trail
INSERT INTO borrow_transactions (borrower_id, issued_by, borrowed_at, due_at) VALUES (5, 16, NOW(), NOW() + INTERVAL 2 DAY);
SET @slip = LAST_INSERT_ID();
SET @tool = (SELECT tool_id FROM tools WHERE tool_category_id = 1 AND availability = 'Available' ORDER BY tool_id LIMIT 1);
-- Look the IDs up first: a statement may not read `tools` while its trigger updates `tools` (MySQL error 1442).
SET @sm1 = (SELECT tool_id FROM tools WHERE asset_code = 'SM-001');
SET @sm2 = (SELECT tool_id FROM tools WHERE asset_code = 'SM-002');
SET @pt4 = (SELECT tool_id FROM tools WHERE asset_code = 'PT-004');
SET @pt6 = (SELECT tool_id FROM tools WHERE asset_code = 'PT-006');
SELECT tool_id, asset_code, availability, quantity_on_hand FROM tools WHERE tool_id = @tool OR asset_code = 'SM-001';
INSERT INTO borrow_items (borrow_id, tool_id, quantity) VALUES (@slip, @tool, 1);
INSERT INTO borrow_items (borrow_id, tool_id, quantity) VALUES (@slip, @sm1, 3);
SELECT tool_id, asset_code, availability, quantity_on_hand FROM tools WHERE tool_id = @tool OR asset_code = 'SM-001';
INSERT INTO borrow_items (borrow_id, tool_id, quantity) VALUES (1, @pt6, 1);     -- expected error: slip 1 is closed
INSERT INTO borrow_items (borrow_id, tool_id, quantity) VALUES (@slip, @pt4, 1); -- expected error: under Maintenance
INSERT INTO borrow_items (borrow_id, tool_id, quantity) VALUES (@slip, @sm2, 999); -- expected error: not enough stock

-- T4 return: the tool goes back on the shelf and the slip closes itself
UPDATE borrow_items SET returned_quantity = 1, condition_on_return = 'Good'
WHERE borrow_id = @slip AND tool_id = @tool;
SELECT borrow_id, returned_at IS NOT NULL AS slip_closed FROM borrow_transactions WHERE borrow_id = @slip;
SELECT asset_code, availability, condition_status, quantity_on_hand FROM tools WHERE tool_id = @tool;

-- T6 work orders
UPDATE work_orders SET status = 'Completed' WHERE work_order_id = (SELECT MIN(work_order_id) FROM work_orders WHERE status = 'In Progress');
SELECT wo_no, status, completed_at IS NOT NULL AS completion_stamped FROM work_orders WHERE status = 'Completed' ORDER BY completed_at DESC LIMIT 1;
UPDATE work_orders SET status = 'Pending' WHERE work_order_id = 1;   -- expected error: already completed

-- T7 trip passengers
INSERT INTO trip_passengers (trip_id, personnel_id, seat_no)
  SELECT trip_id, driver_id, 99 FROM trip_tickets WHERE status = 'Approved' ORDER BY trip_id LIMIT 1;     -- expected error: driver as passenger
INSERT INTO trip_passengers (trip_id, personnel_id, seat_no) VALUES (1, 30, 16);                          -- expected error: trip 1 is completed
-- Trip 24 uses a 5-seat pickup: 4 passengers fit besides the driver
SELECT COUNT(*) AS riders_before FROM trip_passengers WHERE trip_id = 24;
SET @r1 = (SELECT personnel_id FROM personnel WHERE status = 'Active' AND personnel_id NOT IN (SELECT driver_id FROM trip_tickets WHERE trip_id = 24)
           AND personnel_id NOT IN (SELECT personnel_id FROM trip_passengers WHERE trip_id = 24) ORDER BY personnel_id LIMIT 1);
INSERT INTO trip_passengers (trip_id, personnel_id, seat_no) VALUES (24, @r1, 3);
SET @r2 = (SELECT personnel_id FROM personnel WHERE status = 'Active' AND personnel_id NOT IN (SELECT driver_id FROM trip_tickets WHERE trip_id = 24)
           AND personnel_id NOT IN (SELECT personnel_id FROM trip_passengers WHERE trip_id = 24) ORDER BY personnel_id LIMIT 1);
INSERT INTO trip_passengers (trip_id, personnel_id, seat_no) VALUES (24, @r2, 4);
SET @r3 = (SELECT personnel_id FROM personnel WHERE status = 'Active' AND personnel_id NOT IN (SELECT driver_id FROM trip_tickets WHERE trip_id = 24)
           AND personnel_id NOT IN (SELECT personnel_id FROM trip_passengers WHERE trip_id = 24) ORDER BY personnel_id LIMIT 1);
INSERT INTO trip_passengers (trip_id, personnel_id, seat_no) VALUES (24, @r3, 5);   -- expected error: the pickup is full

-- T8 trip tickets
DELETE FROM trip_tickets WHERE trip_no = 'TR-2026-0001';    -- expected error: completed trip
DELETE FROM trip_tickets WHERE status = 'Submitted' ORDER BY trip_id DESC LIMIT 1;
SELECT ROW_COUNT() AS submitted_trips_deleted;

-- T9 waste logs
INSERT INTO waste_logs (building_id, log_date, bio_kg, non_bio_kg, hazardous_kg, logged_by) VALUES (1, CURDATE() + INTERVAL 1 DAY, 5, 2, 0, 6);  -- expected error: future
INSERT INTO waste_logs (building_id, log_date, bio_kg, non_bio_kg, hazardous_kg, logged_by) VALUES (1, '2026-11-27', 0, 0, 0, 6);             -- expected error: empty
INSERT INTO waste_logs (building_id, log_date, bio_kg, non_bio_kg, hazardous_kg, logged_by) VALUES (1, '2026-11-27', 8.5, 4.2, 0.3, 6);
SELECT building_id, log_date, bio_kg + non_bio_kg + hazardous_kg AS total_kg FROM waste_logs WHERE log_date = '2026-11-27';

-- T10 personnel: going inactive is logged and switches off the account
SELECT username, is_active FROM users WHERE personnel_id = 7;
UPDATE personnel SET status = 'Inactive' WHERE personnel_id = 7;
SELECT username, is_active FROM users WHERE personnel_id = 7;

-- Audit trail written by T5 and T10
SELECT audit_id, table_name, record_id, action, details FROM audit_log ORDER BY audit_id;

ROLLBACK;
SELECT COUNT(*) AS audit_rows_after_rollback FROM audit_log;
