CREATE DATABASE IF NOT EXISTS fas_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE fas_db;

DROP TABLE IF EXISTS password_reset_tokens;
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS login_logs;
DROP TABLE IF EXISTS reports;
DROP TABLE IF EXISTS fuel_status_history;
DROP TABLE IF EXISTS fuel_status;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS stations;
DROP TABLE IF EXISTS system_settings;
DROP TABLE IF EXISTS fuel_types;
DROP TABLE IF EXISTS roles;

CREATE TABLE roles (
  role_id INT AUTO_INCREMENT PRIMARY KEY,
  role_name VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE fuel_types (
  fuel_type_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE,
  display_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE system_settings (
  setting_key VARCHAR(80) PRIMARY KEY,
  setting_value VARCHAR(255) NOT NULL,
  description VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE stations (
  station_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  address VARCHAR(255) NOT NULL,
  phone VARCHAR(30) DEFAULT NULL,
  open_hours VARCHAR(120) DEFAULT NULL,
  photo_path VARCHAR(255) DEFAULT NULL,
  latitude DECIMAL(10,7) DEFAULT NULL,
  longitude DECIMAL(10,7) DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role_id INT NOT NULL,
  station_id INT DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  failed_attempts INT NOT NULL DEFAULT 0,
  locked_until DATETIME DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(role_id),
  CONSTRAINT fk_users_station FOREIGN KEY (station_id) REFERENCES stations(station_id) ON DELETE SET NULL,
  INDEX idx_users_role (role_id),
  INDEX idx_users_station (station_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE fuel_status (
  status_id INT AUTO_INCREMENT PRIMARY KEY,
  station_id INT NOT NULL,
  fuel_type_id INT NOT NULL,
  availability_status ENUM('Available','Low Stock','Out of Stock') NOT NULL DEFAULT 'Out of Stock',
  last_updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_by INT DEFAULT NULL,
  UNIQUE KEY uq_station_fuel (station_id, fuel_type_id),
  INDEX idx_fuel_status_status (availability_status),
  CONSTRAINT fk_status_station FOREIGN KEY (station_id) REFERENCES stations(station_id) ON DELETE CASCADE,
  CONSTRAINT fk_status_fuel FOREIGN KEY (fuel_type_id) REFERENCES fuel_types(fuel_type_id),
  CONSTRAINT fk_status_user FOREIGN KEY (updated_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE fuel_status_history (
  history_id INT AUTO_INCREMENT PRIMARY KEY,
  station_id INT NOT NULL,
  fuel_type_id INT NOT NULL,
  availability_status ENUM('Available','Low Stock','Out of Stock') NOT NULL,
  changed_by INT DEFAULT NULL,
  changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_history_station_fuel_time (station_id, fuel_type_id, changed_at),
  CONSTRAINT fk_history_station FOREIGN KEY (station_id) REFERENCES stations(station_id) ON DELETE CASCADE,
  CONSTRAINT fk_history_fuel FOREIGN KEY (fuel_type_id) REFERENCES fuel_types(fuel_type_id),
  CONSTRAINT fk_history_user FOREIGN KEY (changed_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE reports (
  report_id INT AUTO_INCREMENT PRIMARY KEY,
  station_id INT NOT NULL,
  fuel_type_id INT DEFAULT NULL,
  reporter_name VARCHAR(120) DEFAULT NULL,
  issue_type ENUM('No Fuel','Wrong Status','Wrong Location Info','Other') NOT NULL,
  description TEXT NOT NULL,
  ip_address VARCHAR(45) NOT NULL,
  status ENUM('open','resolved','dismissed') NOT NULL DEFAULT 'open',
  resolved_by INT DEFAULT NULL,
  resolved_at DATETIME DEFAULT NULL,
  resolution_note TEXT DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_reports_status (status),
  INDEX idx_reports_ip_time (ip_address, created_at),
  CONSTRAINT fk_reports_station FOREIGN KEY (station_id) REFERENCES stations(station_id) ON DELETE CASCADE,
  CONSTRAINT fk_reports_fuel FOREIGN KEY (fuel_type_id) REFERENCES fuel_types(fuel_type_id) ON DELETE SET NULL,
  CONSTRAINT fk_reports_user FOREIGN KEY (resolved_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE login_logs (
  log_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT DEFAULT NULL,
  email_attempted VARCHAR(160) NOT NULL,
  outcome ENUM('success','failure','locked') NOT NULL,
  ip_address VARCHAR(45) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_login_user_time (user_id, created_at),
  CONSTRAINT fk_login_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE audit_logs (
  audit_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  action VARCHAR(80) NOT NULL,
  target_table VARCHAR(80) NOT NULL,
  target_id INT NOT NULL,
  details VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_audit_target (target_table, target_id),
  CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE password_reset_tokens (
  token_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  issued_by INT NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  CONSTRAINT fk_reset_issuer FOREIGN KEY (issued_by) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
