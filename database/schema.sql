-- OptiTrack Pro - Database Schema
-- ─────────────────────────────────────────────────────────────────────────────
-- SECURITY NOTE: The default admin INSERT has been intentionally removed.
-- After importing this schema, create your admin account by running:
--
--   php scripts/create_admin.php
--
-- This prompts you for a username and password interactively, so no
-- credentials are ever committed to version control.
-- ─────────────────────────────────────────────────────────────────────────────

CREATE DATABASE IF NOT EXISTS optitrack_pro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE optitrack_pro;

-- ── Users ─────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    username            VARCHAR(50)  NOT NULL UNIQUE,
    email               VARCHAR(100) NOT NULL UNIQUE,
    password_hash       VARCHAR(255) NOT NULL,
    role                ENUM('Admin', 'Technician', 'Viewer') NOT NULL DEFAULT 'Viewer',
    two_factor_secret   VARCHAR(255) NULL,
    two_factor_enabled  BOOLEAN      DEFAULT FALSE,
    reset_token         VARCHAR(255) NULL,
    reset_token_expires DATETIME     NULL,
    active              BOOLEAN      DEFAULT TRUE,
    created_at          TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_reset_token (reset_token),
    INDEX idx_email       (email)
);

-- ── Projectors ────────────────────────────────────────────────────────────────
-- SECURITY NOTE: The `password` column stores the PJLink device password.
-- Encrypt this value at rest using openssl_encrypt() before inserting,
-- and decrypt it in ProjectorHandler only when opening the socket connection.
-- Store your encryption key in .env as APP_ENCRYPTION_KEY (32 random bytes).
CREATE TABLE IF NOT EXISTS projectors (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(100) NOT NULL,
    room            VARCHAR(100) NOT NULL,
    ip_address      VARCHAR(45)  NOT NULL UNIQUE,
    mac_address     VARCHAR(17)  NULL,
    model           VARCHAR(100) NULL,
    password        VARCHAR(512) NULL,          -- AES-256 encrypted PJLink password
    power_status    ENUM('on','off','warming','cooling','error','offline','unknown') DEFAULT 'unknown',
    lamp_hours      INT          DEFAULT 0,
    lamp_life_max   INT          DEFAULT 2000,  -- Expected max lamp life in hours
    error_state     VARCHAR(255) NULL,
    current_input   VARCHAR(10)  NULL,
    av_mute         TINYINT(1)   NOT NULL DEFAULT 0,
    av_mute_code    VARCHAR(2)   NULL,
    last_scanned_at DATETIME     NULL,
    created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ── Alerts ────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS alerts (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    projector_id  INT  NULL,
    type          VARCHAR(50)                            NOT NULL,
    severity      ENUM('Info','Warning','Critical')      NOT NULL DEFAULT 'Info',
    message       TEXT                                   NOT NULL,
    resolved      BOOLEAN                                DEFAULT FALSE,
    resolved_at   DATETIME                               NULL,
    created_at    TIMESTAMP                              DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (projector_id) REFERENCES projectors(id) ON DELETE CASCADE,
    INDEX idx_alerts_projector_type (projector_id, type, resolved),
    INDEX idx_alerts_created        (created_at)
);

-- ── System Settings ───────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS system_settings (
    setting_key   VARCHAR(50) PRIMARY KEY,
    setting_value TEXT        NULL,
    description   VARCHAR(255) NULL,
    updated_at    TIMESTAMP   DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Default settings
INSERT IGNORE INTO system_settings (setting_key, setting_value, description) VALUES
('system_name',             'OptiTrack Pro', 'Name displayed in the header'),
('monitoring_interval',     '5',             'Interval in minutes between projector scans'),
('night_shutdown_enabled',  '0',             'Enable automatic night shutdown (1 = enabled)'),
('shutdown_time',           '22:00',         'Time to automatically shut down all projectors (HH:MM)'),
('shutdown_executed_date',  '',              'Date the night shutdown last ran — prevents duplicate execution'),
('smtp_host',               '',              'Global SMTP host for email alerts'),
('smtp_port',               '587',           'Global SMTP port'),
('smtp_user',               '',              'SMTP username'),
('smtp_pass',               '',              'SMTP password');

-- ── Activity Logs ─────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS activity_logs (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT          NULL,
    action      VARCHAR(100) NOT NULL,
    description TEXT         NOT NULL,
    ip_address  VARCHAR(45)  NULL,
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_activity_user    (user_id),
    INDEX idx_activity_created (created_at)
);

-- ── Login Logs ────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS login_logs (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT          NULL,
    username   VARCHAR(50)  NOT NULL,
    ip_address VARCHAR(45)  NULL,
    user_agent VARCHAR(512) NULL,
    success    TINYINT(1)   NOT NULL DEFAULT 0,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    -- Index used by the rate-limiting query in AuthController
    INDEX idx_login_ip_created (ip_address, created_at),
    INDEX idx_login_created    (created_at)
);

-- ── Telemetry History (Analytics) ────────────────────────────────────────────
-- FIX: Added index on recorded_at for fast range queries (analytics charts,
-- pruning). Without it, the cron DELETE and dashboard queries do full-table scans.
CREATE TABLE IF NOT EXISTS telemetry_history (
    id            BIGINT AUTO_INCREMENT PRIMARY KEY,
    projector_id  INT    NOT NULL,
    power_status  VARCHAR(20) NOT NULL,
    lamp_hours    INT    NOT NULL,
    recorded_at   TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (projector_id) REFERENCES projectors(id) ON DELETE CASCADE,
    INDEX idx_telemetry_projector (projector_id, recorded_at),
    INDEX idx_telemetry_recorded  (recorded_at)
);