-- OptiTrack Pro - Schema Additions (run after schema.sql)
USE optitrack_pro;

-- Maintenance Records
CREATE TABLE IF NOT EXISTS maintenance_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    projector_id INT NOT NULL,
    user_id INT NULL,
    type ENUM('lamp_replacement', 'servicing', 'repair', 'inspection', 'other') NOT NULL DEFAULT 'other',
    description TEXT NOT NULL,
    cost DECIMAL(10,2) NULL,
    performed_at DATETIME NOT NULL,
    next_due_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (projector_id) REFERENCES projectors(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Projectors: add live state fields (safe to run multiple times)
ALTER TABLE projectors
    ADD COLUMN IF NOT EXISTS current_input VARCHAR(10) NULL,
    ADD COLUMN IF NOT EXISTS av_mute TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS av_mute_code VARCHAR(2) NULL;

-- Notifications
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('alert', 'maintenance', 'info', 'system') DEFAULT 'info',
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Login Logs
CREATE TABLE IF NOT EXISTS login_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    username VARCHAR(50) NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    success BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Reports
CREATE TABLE IF NOT EXISTS reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    type VARCHAR(50) NOT NULL,
    title VARCHAR(150) NOT NULL,
    parameters JSON NULL,
    file_path VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Add indexes for performance
CREATE INDEX IF NOT EXISTS idx_alerts_projector ON alerts(projector_id);
CREATE INDEX IF NOT EXISTS idx_alerts_resolved ON alerts(resolved);
CREATE INDEX IF NOT EXISTS idx_telemetry_projector ON telemetry_history(projector_id);
CREATE INDEX IF NOT EXISTS idx_telemetry_recorded ON telemetry_history(recorded_at);
CREATE INDEX IF NOT EXISTS idx_maintenance_projector ON maintenance_records(projector_id);
CREATE INDEX IF NOT EXISTS idx_login_logs_user ON login_logs(user_id);
