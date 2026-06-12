-- ============================================================
-- MKU Tutor System — v2 Migration
-- Run this on an existing installation (after initial schema.sql)
-- ============================================================

USE mku_tutor;

-- 1. Add Daraja columns to payments (safe IF NOT EXISTS)
ALTER TABLE payments
  ADD COLUMN IF NOT EXISTS checkout_request_id VARCHAR(100) NULL AFTER mpesa_ref,
  ADD COLUMN IF NOT EXISTS merchant_request_id  VARCHAR(100) NULL AFTER checkout_request_id;

-- 2. Tutor applications table
CREATE TABLE IF NOT EXISTS tutor_applications (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL UNIQUE,
    id_number       VARCHAR(20),
    qualification   VARCHAR(200),
    institution     VARCHAR(200),
    years_exp       TINYINT DEFAULT 0,
    motivation      TEXT,
    admin_notes     TEXT,
    reviewed_by     INT NULL,
    reviewed_at     TIMESTAMP NULL,
    status          ENUM('Pending','Approved','Rejected') DEFAULT 'Pending',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)      REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by)  REFERENCES users(id) ON DELETE SET NULL
);

-- 3. Seed pending tutor applications for existing pending tutors
INSERT IGNORE INTO tutor_applications (user_id, status)
SELECT u.id, 'Pending'
FROM users u
JOIN tutors t ON t.user_id = u.id
WHERE t.verified = 0;
