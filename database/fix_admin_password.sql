-- Fix admin user password to 'admin123'
-- Run this in phpMyAdmin or MySQL CLI against the optitrack_pro database

USE optitrack_pro;

-- Update or insert admin user with correct bcrypt hash for 'admin123'
INSERT INTO users (username, email, password_hash, role, active)
VALUES ('admin', 'admin@example.com', '$2y$10$JOrpYOyuaPD9fGI.dK3BjeVRP9CxrbQ8RxkDmN3wuq3opqsGxR5Ja', 'Admin', 1)
ON DUPLICATE KEY UPDATE
    password_hash = '$2y$10$JOrpYOyuaPD9fGI.dK3BjeVRP9CxrbQ8RxkDmN3wuq3opqsGxR5Ja',
    active = 1,
    role = 'Admin';
