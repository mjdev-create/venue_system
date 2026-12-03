-- ============================================================
-- VenueBook — Event Venue Reservation System
-- IT 107 Final Laboratory Project
-- Charles MJ C. Arocha | BSIT-3 C1 | Student No. 241-00412
-- Seed: D1=1, D2=2
-- ============================================================

CREATE DATABASE IF NOT EXISTS venue_system
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE venue_system;

-- ============================================================
-- 1. USERS — core accounts (both normal users and admins)
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id_number           VARCHAR(9)   NOT NULL PRIMARY KEY,      -- xxxx-xxxx format
    first_name           VARCHAR(22)  NOT NULL,
    middle_name           VARCHAR(22)  NULL,
    family_name           VARCHAR(22)  NOT NULL,
    name_extension        VARCHAR(10)  NULL,

    birthdate              DATE         NOT NULL,

    purok_street           VARCHAR(50)  NOT NULL,
    barangay                VARCHAR(50)  NOT NULL,
    municipality_city       VARCHAR(50)  NOT NULL,
    province                VARCHAR(50)  NOT NULL,
    country                 VARCHAR(50)  NOT NULL,
    zip_code                 VARCHAR(4)   NOT NULL,

    email                    VARCHAR(100) NOT NULL UNIQUE,
    username                  VARCHAR(18)  NOT NULL UNIQUE,
    password_hash              VARCHAR(255) NOT NULL,

    -- System-specific fields (venue reservation context)
    organization_name           VARCHAR(100) NULL,               -- free text — e.g. club, dept, company
    contact_number_enc           VARCHAR(255) NOT NULL,          -- ENCRYPTED (AES-256) — 09xxxxxxxxx, sensitive personal data (RA 10173)
    id_type                        VARCHAR(20)  NOT NULL,          -- dropdown: Student/Staff/Community

    role                             ENUM('user','admin') NOT NULL DEFAULT 'user',

    privacy_consent_at                 DATETIME NULL,

    -- Verification
    is_verified                          TINYINT(1) NOT NULL DEFAULT 0,

    -- Login lockout state
    failed_attempts                        INT NOT NULL DEFAULT 0,
    lockout_tier                            INT NOT NULL DEFAULT 0,
    locked_until                             DATETIME NULL,
    last_alert_tier_sent                      INT NOT NULL DEFAULT 0,

    -- Honeypot trap field name is on the FORM, not stored here

    created_at                                 TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 2. SECURITY ANSWERS — 3 seeded questions, hashed answers
-- ============================================================
CREATE TABLE IF NOT EXISTS security_answers (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      VARCHAR(9) NOT NULL,
    question_key VARCHAR(5) NOT NULL,      -- e.g. 'Q3','Q6','Q8'
    answer_hash  VARCHAR(255) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id_number) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 3. OTPS — one-time passwords for register/login/reset
-- ============================================================
CREATE TABLE IF NOT EXISTS otps (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     VARCHAR(9) NOT NULL,
    purpose     ENUM('register','login','reset') NOT NULL,
    code_hash   VARCHAR(255) NOT NULL,
    attempts    INT NOT NULL DEFAULT 0,
    expires_at  DATETIME NOT NULL,
    used        TINYINT(1) NOT NULL DEFAULT 0,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id_number) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 4. PASSWORD HISTORY — last 3 hashes, prevent reuse
-- ============================================================
CREATE TABLE IF NOT EXISTS password_history (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       VARCHAR(9) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id_number) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 5. ACTIVITY LOG — append-only, every security event
-- ============================================================
CREATE TABLE IF NOT EXISTS activity_log (
    id             BIGINT AUTO_INCREMENT PRIMARY KEY,
    event_type     VARCHAR(40) NOT NULL,
    username_typed VARCHAR(100) NULL,
    user_id        VARCHAR(9) NULL,
    ip_address     VARCHAR(45) NOT NULL,
    user_agent     VARCHAR(255) NULL,
    details        TEXT NULL,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_event_type (event_type),
    INDEX idx_created_at (created_at),
    INDEX idx_ip (ip_address)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 6. SECURITY FLAGS — written by the monitoring script
-- ============================================================
CREATE TABLE IF NOT EXISTS security_flags (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    pattern_type VARCHAR(40) NOT NULL,       -- ip_over_threshold, account_targeted, otp_guessing, off_hours_login
    target       VARCHAR(100) NOT NULL,      -- the IP or username flagged
    severity     ENUM('HIGH','MED','LOW') NOT NULL,
    details      TEXT NULL,
    flag_date    DATE NOT NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_flag_per_day (pattern_type, target, flag_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 7. IP BLOCKS — temporary blocks from the IP threshold rule
-- ============================================================
CREATE TABLE IF NOT EXISTS ip_blocks (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    ip_address VARCHAR(45) NOT NULL,
    blocked_until DATETIME NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ip (ip_address)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 8. VENUES — the rooms/gyms/halls that can be reserved
-- ============================================================
CREATE TABLE IF NOT EXISTS venues (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(100) NOT NULL,
    location     VARCHAR(150) NOT NULL,
    capacity     INT NOT NULL,
    description  TEXT NULL,
    image_path   VARCHAR(255) NULL,
    is_active    TINYINT(1) NOT NULL DEFAULT 1,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 9. RESERVATIONS — the actual bookings
-- ============================================================
CREATE TABLE IF NOT EXISTS reservations (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    user_id           VARCHAR(9) NOT NULL,
    venue_id          INT NOT NULL,
    event_name        VARCHAR(150) NOT NULL,
    event_date        DATE NOT NULL,
    start_time        TIME NOT NULL,
    end_time          TIME NOT NULL,
    expected_attendees INT NOT NULL,
    purpose           TEXT NULL,
    status            ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id_number) ON DELETE CASCADE,
    FOREIGN KEY (venue_id) REFERENCES venues(id) ON DELETE CASCADE,
    INDEX idx_event_date (event_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Sample venues
INSERT INTO venues (name, location, capacity, description, image_path) VALUES
('Main Gymnasium', 'CSU Cabadbaran Campus, Building A', 500, 'Full-size covered gymnasium with bleacher seating, suitable for sports events, large assemblies, and graduation ceremonies.', 'images/venue-gym.jpg'),
('Function Hall', 'CSU Cabadbaran Campus, Building B, 2nd Floor', 150, 'Air-conditioned multipurpose hall with stage, suitable for seminars, conferences, and cultural programs.', 'images/venue-hall.jpg'),
('Conference Room', 'CSU Cabadbaran Campus, Admin Building, 3rd Floor', 30, 'Small air-conditioned meeting room with projector, suitable for department meetings and small workshops.', 'images/venue-conference.jpg');

-- Default admin account (created directly in DB, never through registration form)
-- Password hash AND encrypted contact number are both set automatically the
-- first time you open setup_admin.php in the browser (see project root).
-- Run that script right after importing this file — it UPDATEs this row.
INSERT INTO users (
    id_number, first_name, middle_name, family_name, name_extension,
    birthdate, purok_street, barangay, municipality_city, province, country, zip_code,
    email, username, password_hash,
    organization_name, contact_number_enc, id_type,
    role, privacy_consent_at, is_verified
) VALUES (
    '0000-0001', 'System', NULL, 'Administrator', NULL,
    '1990-01-01', 'Admin Office', 'Poblacion', 'Cabadbaran City', 'Agusan del Norte', 'Philippines', '8605',
    'admin@venuebook.local', 'admin', 'PENDING_SETUP',
    'VenueBook System', 'PENDING_SETUP', 'Staff',
    'admin', NOW(), 1
);
