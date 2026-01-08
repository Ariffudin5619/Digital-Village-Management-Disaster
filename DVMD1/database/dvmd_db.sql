-- DVMD database schema (initial)
CREATE DATABASE IF NOT EXISTS dvmd_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE dvmd_db;

-- Users and roles
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  email VARCHAR(255) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','village_head','penghulu','district_officer','villager','KPLB_HQ') NOT NULL DEFAULT 'villager',
  village_id INT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE villages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  sub_district VARCHAR(255),
  district VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Complaints / Issues
CREATE TABLE complaints (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  village_id INT NOT NULL,
  -- category removed: use title/description for complaints
  title VARCHAR(255),
  description TEXT,
  status ENUM('in_progress','resolved','rejected') DEFAULT 'in_progress',
  priority ENUM('low','medium','high') DEFAULT 'medium',
  villager_view TINYINT(1) NOT NULL DEFAULT 0,
  ketuaKampung_view TINYINT(1) NOT NULL DEFAULT 0,
  penghulu_view TINYINT(1) NOT NULL DEFAULT 0,
  pejabatDaerah_view TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (village_id) REFERENCES villages(id) ON DELETE CASCADE
);

-- Emergencies
CREATE TABLE emergencies (
  id INT AUTO_INCREMENT PRIMARY KEY,
  reporter_id INT NOT NULL,
  village_id INT NOT NULL,
  type ENUM('SOS','Resolve') NOT NULL,
  lat DECIMAL(10,7) NULL,
  lng DECIMAL(10,7) NULL,
  description TEXT,
  -- status column removed: status is now derived from `emergency_actions`
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (reporter_id) REFERENCES users(id),
  FOREIGN KEY (village_id) REFERENCES villages(id)
);

-- Notifications / Messages
CREATE TABLE messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  from_user INT,
  to_user INT,
  subject VARCHAR(255),
  body TEXT,
  read_flag TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Simple audit log
CREATE TABLE audit_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  action VARCHAR(255),
  meta TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
