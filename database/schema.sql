-- OptiTrack Pro - Database Schema

CREATE DATABASE IF NOT EXISTS optitrack_pro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE optitrack_pro;

-- Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('Admin', 'Technician', 'Viewer') NOT NULL DEFAULT 'Viewer',
    two_factor_secret VARCHAR(255) NULL,
    two_factor_enabled BOOLEAN DEFAULT FALSE,
    reset_token VARCHAR(255) NULL,
    reset_token_expires DATETIME NULL,
    active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Projectors Table
CREATE TABLE IF NOT EXISTS projectors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    room VARCHAR(100) NOT NULL,
    ip_address VARCHAR(45) NOT NULL UNIQUE,
    mac_address VARCHAR(17) NULL,
    model VARCHAR(100) NULL,
    password VARCHAR(255) NULL, -- PJLink password (optional)
    power_status ENUM('on', 'off', 'warming', 'cooling', 'error', 'offline', 'unknown') DEFAULT 'unknown',
    lamp_hours INT DEFAULT 0,
    lamp_life_max INT DEFAULT 2000, -- Expected max lamp life
    error_state VARCHAR(255) NULL,
    last_scanned_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Alerts Table
CREATE TABLE IF NOT EXISTS alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    projector_id INT NULL,
    type VARCHAR(50) NOT NULL, -- e.g., 'offline', 'lamp_warning', 'error', 'network'
    severity ENUM('Info', 'Warning', 'Critical') NOT NULL DEFAULT 'Info',
    message TEXT NOT NULL,
    resolved BOOLEAN DEFAULT FALSE,
    resolved_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (projector_id) REFERENCES projectors(id) ON DELETE CASCADE
);

-- System Settings
CREATE TABLE IF NOT EXISTS system_settings (
    setting_key VARCHAR(50) PRIMARY KEY,
    setting_value TEXT NULL,
    description VARCHAR(255) NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Default Settings
INSERT IGNORE INTO system_settings (setting_key, setting_value, description) VALUES
('system_name', 'OptiTrack Pro', 'Name displayed in the header'),
('monitoring_interval', '5', 'Interval in minutes between projector scans'),
('night_shutdown_enabled', '0', 'Enable or disable automatic night shutdown (1 = true, 0 = false)'),
('shutdown_time', '22:00', 'Time to automatically shut down all projectors'),
('smtp_host', '', 'Global SMTP host for email alerts'),
('smtp_port', '587', 'Global SMTP port'),
('smtp_user', '', 'SMTP Username'),
('smtp_pass', '', 'SMTP Password');

-- Activity Logs
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Telemetry History (For Analytics)
CREATE TABLE IF NOT EXISTS telemetry_history (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    projector_id INT NOT NULL,
    power_status VARCHAR(20) NOT NULL,
    lamp_hours INT NOT NULL,
    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (projector_id) REFERENCES projectors(id) ON DELETE CASCADE
);

-- Initial Admin User (password: admin123)
-- bcrypt hash for 'admin123'
INSERT IGNORE INTO users (username, email, password_hash, role) VALUES 
('admin', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin');
