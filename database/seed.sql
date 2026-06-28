USE fas_db;

INSERT INTO roles (role_id, role_name) VALUES
(1, 'staff'), (2, 'manager'), (3, 'admin');

INSERT INTO fuel_types (fuel_type_id, name, display_order, is_active) VALUES
(1, 'Benzene 95', 1, 1),
(2, 'Benzene 97/Naphtha', 2, 1),
(3, 'Diesel', 3, 1),
(4, 'Kerosene', 4, 1),
(5, 'White Gas', 5, 1);

INSERT INTO system_settings (setting_key, setting_value, description) VALUES
('lockout_threshold', '5', 'Failed login attempts before temporary lockout'),
('lockout_minutes', '15', 'Minutes an account stays locked'),
('report_cooldown_minutes', '10', 'Minutes before the same IP can report the same station again'),
('session_timeout_minutes', '30', 'Idle minutes before a protected session expires');

INSERT INTO stations (station_id, name, address, phone, open_hours, is_active) VALUES
(1, 'Bole Road Fuel Station', 'Bole Road, Addis Ababa', '0911000001', '6:00 AM - 10:00 PM', 1),
(2, 'Megenagna Service Station', 'Megenagna Square, Addis Ababa', '0911000002', '24 hours', 1),
(3, 'Mexico Square Fuel Station', 'Mexico Square, Addis Ababa', '0911000003', '6:00 AM - 9:00 PM', 1),
(4, 'Piassa Fuel Station', 'Piassa, Addis Ababa', '0911000004', '7:00 AM - 8:00 PM', 1);

-- All demo accounts use password: Demo@1234
-- The hash below was generated with PHP password_hash('Demo@1234', PASSWORD_DEFAULT).
INSERT INTO users (user_id, full_name, email, password_hash, role_id, station_id, is_active) VALUES
(1, 'FAS Admin', 'admin@fas.local', '$2y$10$vOARRA/.36NMW8paR.GWx.eVhiqFD3dgoZJDwuggny6gSwtkfQe1O', 3, NULL, 1),
(2, 'Bole Manager', 'manager.bole@fas.local', '$2y$10$vOARRA/.36NMW8paR.GWx.eVhiqFD3dgoZJDwuggny6gSwtkfQe1O', 2, 1, 1),
(3, 'Bole Staff', 'staff.bole@fas.local', '$2y$10$vOARRA/.36NMW8paR.GWx.eVhiqFD3dgoZJDwuggny6gSwtkfQe1O', 1, 1, 1);

INSERT INTO fuel_status (station_id, fuel_type_id, availability_status, last_updated, updated_by)
SELECT s.station_id, f.fuel_type_id,
  CASE
    WHEN f.fuel_type_id IN (1, 3) THEN 'Available'
    WHEN f.fuel_type_id = 2 THEN 'Low Stock'
    ELSE 'Out of Stock'
  END,
  NOW(), 1
FROM stations s CROSS JOIN fuel_types f;

INSERT INTO fuel_status_history (station_id, fuel_type_id, availability_status, changed_by, changed_at)
SELECT station_id, fuel_type_id, availability_status, updated_by, last_updated FROM fuel_status;

INSERT INTO reports (station_id, fuel_type_id, reporter_name, issue_type, description, ip_address, status) VALUES
(1, 1, 'Demo Visitor', 'Wrong Status', 'The station showed available but the attendant said there was no Benzene 95.', '127.0.0.1', 'open');
