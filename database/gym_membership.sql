-- =============================================================
-- FltTrack / IT 107 Final Laboratory Project
-- Full schema: gym data + registration, OTP, security answers,
-- password history, activity log, flags and IP blocks.
-- Security settings follow the updated handout section 2.3 (fixed values, no seed).
-- =============================================================

CREATE DATABASE IF NOT EXISTS gym_membership
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gym_membership;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS security_flags;
DROP TABLE IF EXISTS activity_log;
DROP TABLE IF EXISTS ip_blocks;
DROP TABLE IF EXISTS otp_resends;
DROP TABLE IF EXISTS otps;
DROP TABLE IF EXISTS password_history;
DROP TABLE IF EXISTS security_answers;
DROP TABLE IF EXISTS attendance;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS subscriptions;
DROP TABLE IF EXISTS members;
DROP TABLE IF EXISTS membership_plans;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- -------------------------------------------------------------
-- Accounts. ID Number is the PRIMARY KEY (format xxxx-xxxx).
-- Passwords, security answers and OTPs are stored hashed only.
-- medical_notes is AES-256 encrypted at rest.
-- -------------------------------------------------------------
CREATE TABLE users (
    id_number           VARCHAR(9) NOT NULL PRIMARY KEY,
    id                  INT UNSIGNED NOT NULL UNIQUE AUTO_INCREMENT,
    username            VARCHAR(18) NOT NULL UNIQUE,
    email               VARCHAR(100) NOT NULL UNIQUE,
    password            VARCHAR(255) NOT NULL,
    role                ENUM('admin','member') NOT NULL DEFAULT 'member',

    first_name          VARCHAR(27) NOT NULL,
    middle_name         VARCHAR(27) DEFAULT NULL,
    family_name         VARCHAR(27) NOT NULL,
    name_extension      VARCHAR(27) DEFAULT NULL,
    full_name           VARCHAR(120) NOT NULL,
    birthdate           DATE NOT NULL,
    age                 INT NOT NULL,

    address_purok       VARCHAR(50) NOT NULL,
    address_barangay    VARCHAR(50) NOT NULL,
    address_city        VARCHAR(50) NOT NULL,
    address_province    VARCHAR(50) NOT NULL,
    address_country     VARCHAR(50) NOT NULL,
    address_zip         CHAR(4) NOT NULL,

    emergency_contact   VARCHAR(11) NOT NULL,
    membership_plan     VARCHAR(80) NOT NULL,
    membership_start_date DATE NOT NULL,
    medical_notes       TEXT DEFAULT NULL,
    fitness_goals       VARCHAR(100) DEFAULT NULL,

    privacy_consent_at  DATETIME NOT NULL,
    status              ENUM('pending','active','inactive') NOT NULL DEFAULT 'pending',
    failed_attempts     INT NOT NULL DEFAULT 0,
    locked_until        DATETIME DEFAULT NULL,

    phone               VARCHAR(30) DEFAULT NULL,
    photo               VARCHAR(255) DEFAULT NULL,
    last_login          DATETIME DEFAULT NULL,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -------------------------------------------------------------
-- Three hashed authentication answers per account (A, B, C).
-- -------------------------------------------------------------
CREATE TABLE security_answers (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_number     VARCHAR(9) NOT NULL,
    question_key  ENUM('A','B','C') NOT NULL,
    question_text VARCHAR(150) NOT NULL,
    answer_hash   VARCHAR(255) NOT NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_answer (id_number, question_key),
    FOREIGN KEY (id_number) REFERENCES users(id_number) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -------------------------------------------------------------
-- One-time passwords (register / login / reset). Hashed only.
-- -------------------------------------------------------------
CREATE TABLE otps (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_number   VARCHAR(9) NOT NULL,
    purpose     ENUM('register','login','reset') NOT NULL,
    code_hash   VARCHAR(255) NOT NULL,
    expires_at  DATETIME NOT NULL,
    attempts    INT NOT NULL DEFAULT 0,
    consumed    TINYINT(1) NOT NULL DEFAULT 0,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_number) REFERENCES users(id_number) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -------------------------------------------------------------
-- OTP resend tracking: 60s cooldown, max 3 per 15 minutes.
-- -------------------------------------------------------------
CREATE TABLE otp_resends (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_number  VARCHAR(9) NOT NULL,
    purpose    ENUM('register','login','reset') NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_number) REFERENCES users(id_number) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -------------------------------------------------------------
-- Last 3 password hashes (reuse is refused).
-- -------------------------------------------------------------
CREATE TABLE password_history (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_number  VARCHAR(9) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_number) REFERENCES users(id_number) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -------------------------------------------------------------
-- Append-only activity log. No UPDATE / DELETE in application code.
-- -------------------------------------------------------------
CREATE TABLE activity_log (
    id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_type     VARCHAR(40) NOT NULL,
    username_typed VARCHAR(255) DEFAULT NULL,
    user_id        INT UNSIGNED DEFAULT NULL,
    ip_address     VARCHAR(45) DEFAULT NULL,
    user_agent     VARCHAR(500) DEFAULT NULL,
    details        VARCHAR(500) DEFAULT NULL,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_event_time (event_type, created_at),
    INDEX idx_ip_time (ip_address, created_at)
) ENGINE=InnoDB;

-- -------------------------------------------------------------
-- Flags written by scripts/monitor.php (unique per day/target).
-- -------------------------------------------------------------
CREATE TABLE security_flags (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pattern    VARCHAR(40) NOT NULL,
    target     VARCHAR(100) NOT NULL,
    severity   ENUM('HIGH','MED','LOW') NOT NULL DEFAULT 'MED',
    details    VARCHAR(255) DEFAULT NULL,
    flag_date  DATE NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_flag (pattern, target, flag_date)
) ENGINE=InnoDB;

-- -------------------------------------------------------------
-- IP blocks (threshold reached from any account in 10 minutes).
-- -------------------------------------------------------------
CREATE TABLE ip_blocks (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ip_address    VARCHAR(45) NOT NULL,
    failures      INT NOT NULL DEFAULT 0,
    window_start  DATETIME NOT NULL,
    blocked_until DATETIME NOT NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ip (ip_address, blocked_until)
) ENGINE=InnoDB;

-- -------------------------------------------------------------
-- Gym data
-- -------------------------------------------------------------
CREATE TABLE membership_plans (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(80) NOT NULL,
    description   TEXT DEFAULT NULL,
    duration_days INT NOT NULL DEFAULT 30,
    price         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status        ENUM('active','inactive') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB;

CREATE TABLE members (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED NOT NULL UNIQUE,
    member_code     VARCHAR(30) NOT NULL UNIQUE,
    date_of_birth   DATE DEFAULT NULL,
    gender          ENUM('male','female','other') DEFAULT NULL,
    address         TEXT DEFAULT NULL,
    emergency_name  VARCHAR(120) DEFAULT NULL,
    emergency_phone VARCHAR(30) DEFAULT NULL,
    join_date       DATE NOT NULL,
    status          ENUM('active','inactive') NOT NULL DEFAULT 'active',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE subscriptions (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_id  INT UNSIGNED NOT NULL,
    plan_id    INT UNSIGNED NOT NULL,
    start_date DATE NOT NULL,
    end_date   DATE NOT NULL,
    status     ENUM('active','expired','cancelled') NOT NULL DEFAULT 'active',
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES membership_plans(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE payments (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_id       INT UNSIGNED NOT NULL,
    subscription_id INT UNSIGNED DEFAULT NULL,
    amount          DECIMAL(10,2) NOT NULL,
    payment_date    DATE NOT NULL,
    method          ENUM('cash','gcash','bank','card','other') NOT NULL DEFAULT 'cash',
    reference_no    VARCHAR(80) DEFAULT NULL,
    status          ENUM('paid','pending','void') NOT NULL DEFAULT 'paid',
    notes           TEXT DEFAULT NULL,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE attendance (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_id       INT UNSIGNED NOT NULL,
    check_in        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    check_out       DATETIME DEFAULT NULL,
    calories_burned INT NOT NULL DEFAULT 0,
    notes           VARCHAR(255) DEFAULT NULL,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================================
-- Demo / test accounts
-- admin01  / AdminPass123!   (13 chars)
-- member01 / MemberPass123!  (14 chars)
-- member02 / MemberPass2!    (12 chars)
-- Security answers: adobo (A/Q8), cruz (B/Q3), sampaguita (C/Q5)
-- =============================================================
INSERT INTO users (
    id_number, id, username, email, password, role,
    first_name, middle_name, family_name, name_extension, full_name,
    birthdate, age, address_purok, address_barangay, address_city,
    address_province, address_country, address_zip, emergency_contact,
    membership_plan, membership_start_date, medical_notes, fitness_goals,
    privacy_consent_at, status
) VALUES
('2023-0001', 1, 'admin01', 'admin@flttrack.local',
 '$2y$12$3yobQU6Bj5f2A1OPCT.M5uLMD/r4JKs9woTfkf0.x2sk/Z3hcVvB.', 'admin',
 'Gym', 'Admin', 'Administrator', NULL, 'Gym Admin Administrator',
 '1990-01-01', 36, 'Purok 1', 'Doce de Octubre', 'Butuan City',
 'Agusan del Norte', 'Philippines', '8600', '0917000001',
 'Annual', CURDATE(), NULL, 'Maintain fitness', NOW(), 'active'),

('2023-0147', 2, 'member01', 'member@flttrack.local',
 '$2y$12$7aeNUTrTC4.xHD3CRY/fUeqagNnw8FFkMiMzKlnvXNymIlnu.8E5C', 'member',
 'Alexander', 'D', 'Dela Cruz', NULL, 'Alexander D Dela Cruz',
 '1998-05-14', 28, 'Purok 2', 'Doce de Octubre', 'Butuan City',
 'Agusan del Norte', 'Philippines', '8600', '0917000002',
 'Monthly', DATE_SUB(CURDATE(), INTERVAL 20 DAY),
 '+vcmYtEYkYGKp/1YGl/aynyfS330cIuTI5JElCfRjLlhHoYRXHmPT/CmXy+bFjBB2Q==',
 'Build muscle and stay consistent', NOW(), 'active'),

('2023-0148', 3, 'member02', 'member2@flttrack.local',
 '$2y$12$idoCab4nSK9BTq28gxfrj.q1mZk9cc9P3v1Tbj76MWRererMIGKbi', 'member',
 'Maria', 'S', 'Santos', NULL, 'Maria S Santos',
 '1999-09-02', 27, 'Purok 3', 'Doce de Octubre', 'Butuan City',
 'Agusan del Norte', 'Philippines', '8600', '0917000003',
 'Quarterly', DATE_SUB(CURDATE(), INTERVAL 5 DAY), NULL,
 'Improve endurance', NOW(), 'active');

-- Seed answers for all accounts.
INSERT INTO security_answers (id_number, question_key, question_text, answer_hash) VALUES
('2023-0001','A','What dish did you cook for the first time?','$2y$12$W5ovgRD.O34c4aO/5mtbdOjkQhcyunsJxv/cU.HYWIeCbP9gM8DXq'),
('2023-0001','B','Who was your favorite teacher in high school?','$2y$12$eTIo9ojUCdcapzOQ2u/3uuNyMWVJ74F5KTIAJCZDWyzxDWq1jHana'),
('2023-0001','C','What street did you live on in Grade 1?','$2y$12$Gmc5pUSZvg5eDQvhwOn5S.ewhUM2bZgfcamLZDabi1O.ebJDbpQ/y'),
('2023-0147','A','What dish did you cook for the first time?','$2y$12$W5ovgRD.O34c4aO/5mtbdOjkQhcyunsJxv/cU.HYWIeCbP9gM8DXq'),
('2023-0147','B','Who was your favorite teacher in high school?','$2y$12$eTIo9ojUCdcapzOQ2u/3uuNyMWVJ74F5KTIAJCZDWyzxDWq1jHana'),
('2023-0147','C','What street did you live on in Grade 1?','$2y$12$Gmc5pUSZvg5eDQvhwOn5S.ewhUM2bZgfcamLZDabi1O.ebJDbpQ/y'),
('2023-0148','A','What dish did you cook for the first time?','$2y$12$W5ovgRD.O34c4aO/5mtbdOjkQhcyunsJxv/cU.HYWIeCbP9gM8DXq'),
('2023-0148','B','Who was your favorite teacher in high school?','$2y$12$eTIo9ojUCdcapzOQ2u/3uuNyMWVJ74F5KTIAJCZDWyzxDWq1jHana'),
('2023-0148','C','What street did you live on in Grade 1?','$2y$12$Gmc5pUSZvg5eDQvhwOn5S.ewhUM2bZgfcamLZDabi1O.ebJDbpQ/y');

-- Password history (current hash is the first entry).
INSERT INTO password_history (id_number, password_hash) VALUES
('2023-0001','$2y$12$3yobQU6Bj5f2A1OPCT.M5uLMD/r4JKs9woTfkf0.x2sk/Z3hcVvB.'),
('2023-0147','$2y$12$7aeNUTrTC4.xHD3CRY/fUeqagNnw8FFkMiMzKlnvXNymIlnu.8E5C'),
('2023-0148','$2y$12$idoCab4nSK9BTq28gxfrj.q1mZk9cc9P3v1Tbj76MWRererMIGKbi'),
('2023-0147','$2y$12$idoCab4nSK9BTq28gxfrj.q1mZk9cc9P3v1Tbj76MWRererMIGKbi'),
('2023-0148','$2y$12$7aeNUTrTC4.xHD3CRY/fUeqagNnw8FFkMiMzKlnvXNymIlnu.8E5C');

-- Activity log: at least 5 test records.
INSERT INTO activity_log (event_type, username_typed, user_id, ip_address, user_agent, details, created_at) VALUES
('REGISTERED',   'member01', 2, '127.0.0.1', 'Mozilla/5.0', 'ID 2023-0147 saved, pending verification', DATE_SUB(NOW(), INTERVAL 3 DAY)),
('ACCOUNT_VERIFIED', 'member01', 2, '127.0.0.1', 'Mozilla/5.0', 'Registration OTP accepted', DATE_SUB(NOW(), INTERVAL 3 DAY)),
('LOGIN_SUCCESS','member01', 2, '127.0.0.1', 'Mozilla/5.0', 'Password and OTP correct', DATE_SUB(NOW(), INTERVAL 2 DAY)),
('LOGIN_FAILED', 'admin', NULL, '192.168.1.45', 'Mozilla/5.0', 'Wrong username or password', DATE_SUB(NOW(), INTERVAL 1 HOUR)),
('LOGIN_FAILED', 'root', NULL, '192.168.1.45', 'Mozilla/5.0', 'Wrong username or password', DATE_SUB(NOW(), INTERVAL 55 MINUTE)),
('OTP_SENT',     'member01', 2, '127.0.0.1', 'Mozilla/5.0', 'Login OTP emailed', DATE_SUB(NOW(), INTERVAL 30 MINUTE));

-- Gym demo data.
INSERT INTO membership_plans (id, name, description, duration_days, price) VALUES
(1,'Monthly','Unlimited gym access for one month.',30,999.00),
(2,'Quarterly','Three months of unlimited access.',90,2700.00),
(3,'Annual','Full year access with priority perks.',365,9900.00);

INSERT INTO members (id, user_id, member_code, date_of_birth, gender, address, emergency_name, emergency_phone, join_date, status) VALUES
(1, 2, 'GM-0001', '1998-05-14', 'male', 'Purok 2, Butuan City', 'Maria Dela Cruz', '0917000003', DATE_SUB(CURDATE(), INTERVAL 90 DAY), 'active'),
(2, 3, 'GM-0002', '1999-09-02', 'female', 'Purok 3, Butuan City', 'Juan Santos', '0917000004', DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'active');

INSERT INTO subscriptions (id, member_id, plan_id, start_date, end_date, status) VALUES
(1, 1, 1, DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_ADD(CURDATE(), INTERVAL 10 DAY), 'active');

INSERT INTO payments (id, member_id, subscription_id, amount, payment_date, method, reference_no, status, notes) VALUES
(1, 1, 1, 999.00, DATE_SUB(CURDATE(), INTERVAL 20 DAY), 'gcash', 'DEMO-001', 'paid', 'Demo monthly payment.');

INSERT INTO attendance (member_id, check_in, check_out, calories_burned, notes) VALUES
(1, DATE_SUB(NOW(), INTERVAL 11 DAY), DATE_SUB(NOW(), INTERVAL 11 DAY) + INTERVAL 55 MINUTE, 60, 'Workout'),
(1, DATE_SUB(NOW(), INTERVAL 10 DAY), DATE_SUB(NOW(), INTERVAL 10 DAY) + INTERVAL 60 MINUTE, 75, 'Workout'),
(1, DATE_SUB(NOW(), INTERVAL 9 DAY),  DATE_SUB(NOW(), INTERVAL 9 DAY)  + INTERVAL 65 MINUTE, 80, 'Workout'),
(1, DATE_SUB(NOW(), INTERVAL 8 DAY),  DATE_SUB(NOW(), INTERVAL 8 DAY)  + INTERVAL 50 MINUTE, 65, 'Workout'),
(1, DATE_SUB(NOW(), INTERVAL 7 DAY),  DATE_SUB(NOW(), INTERVAL 7 DAY)  + INTERVAL 70 MINUTE, 90, 'Workout'),
(1, DATE_SUB(NOW(), INTERVAL 6 DAY),  DATE_SUB(NOW(), INTERVAL 6 DAY)  + INTERVAL 58 MINUTE, 70, 'Workout'),
(1, DATE_SUB(NOW(), INTERVAL 5 DAY),  DATE_SUB(NOW(), INTERVAL 5 DAY)  + INTERVAL 68 MINUTE, 85, 'Workout'),
(1, DATE_SUB(NOW(), INTERVAL 4 DAY),  DATE_SUB(NOW(), INTERVAL 4 DAY)  + INTERVAL 45 MINUTE, 55, 'Workout'),
(1, DATE_SUB(NOW(), INTERVAL 3 DAY),  DATE_SUB(NOW(), INTERVAL 3 DAY)  + INTERVAL 75 MINUTE, 95, 'Workout'),
(1, DATE_SUB(NOW(), INTERVAL 2 DAY),  DATE_SUB(NOW(), INTERVAL 2 DAY)  + INTERVAL 50 MINUTE, 60, 'Workout'),
(1, DATE_SUB(NOW(), INTERVAL 1 DAY),  DATE_SUB(NOW(), INTERVAL 1 DAY)  + INTERVAL 62 MINUTE, 72, 'Workout'),
(1, NOW(), NULL, 35, 'Current workout');

-- Security test records (all tables have sample data).
INSERT INTO otps (id_number, purpose, code_hash, expires_at, attempts, consumed) VALUES
('2023-0147', 'login', '$2y$12$zE7TZ.3t7nHbNiL3Zs436.cIhuhZng2aYCJIFBv6cV500kA4g.Hue', DATE_ADD(NOW(), INTERVAL 4 MINUTE), 0, 1),
('2023-0147', 'register', '$2y$12$W5ovgRD.O34c4aO/5mtbdOjkQhcyunsJxv/cU.HYWIeCbP9gM8DXq', DATE_SUB(NOW(), INTERVAL 3 DAY), 0, 1),
('2023-0147', 'reset', '$2y$12$eTIo9ojUCdcapzOQ2u/3uuNyMWVJ74F5KTIAJCZDWyzxDWq1jHana', DATE_SUB(NOW(), INTERVAL 2 HOUR), 3, 0),
('2023-0148', 'login', '$2y$12$Gmc5pUSZvg5eDQvhwOn5S.ewhUM2bZgfcamLZDabi1O.ebJDbpQ/y', DATE_SUB(NOW(), INTERVAL 10 MINUTE), 1, 1),
('2023-0001', 'login', '$2y$12$W5ovgRD.O34c4aO/5mtbdOjkQhcyunsJxv/cU.HYWIeCbP9gM8DXq', DATE_SUB(NOW(), INTERVAL 1 DAY), 0, 1);

INSERT INTO otp_resends (id_number, purpose, created_at) VALUES
('2023-0147', 'login', DATE_SUB(NOW(), INTERVAL 20 MINUTE));

INSERT INTO ip_blocks (ip_address, failures, window_start, blocked_until) VALUES
('192.168.1.45', 15, DATE_SUB(NOW(), INTERVAL 8 MINUTE), DATE_ADD(NOW(), INTERVAL 10 MINUTE)),
('10.0.0.77', 15, DATE_SUB(NOW(), INTERVAL 3 HOUR), DATE_ADD(NOW(), INTERVAL 5 MINUTE)),
('172.16.4.21', 9, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 23 HOUR)),
('203.177.5.9', 8, DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 47 HOUR)),
('192.168.254.10', 11, DATE_SUB(NOW(), INTERVAL 30 MINUTE), DATE_ADD(NOW(), INTERVAL 10 MINUTE));

INSERT INTO security_flags (pattern, target, severity, details, flag_date) VALUES
('IP over threshold', '192.168.1.45', 'HIGH', '15 failures, 4 usernames', CURDATE()),
('Account targeted', 'admin', 'MED', 'failures from 3 IPs', CURDATE()),
('OTP guessing', 'member01', 'MED', '5 wrong OTPs in 10 min', CURDATE()),
('Off-hours log-in', 'member02', 'LOW', '02:15 PHT', CURDATE()),
('IP over threshold', '10.0.0.77', 'HIGH', '15 failures, 3 usernames', CURDATE());

-- -------------------------------------------------------------
-- Performance indexes for lockout, OTP and monitoring queries.
-- database/migrations/001_security_indexes.sql applies the same set
-- to an existing database; keep both lists in sync.
-- -------------------------------------------------------------
ALTER TABLE users
  ADD INDEX idx_users_locked_until (locked_until),
  ADD INDEX idx_users_status (status);

ALTER TABLE security_flags
  ADD INDEX idx_security_flags_date (flag_date);

ALTER TABLE otps
  ADD INDEX idx_otps_user_purpose (id_number, purpose, created_at);

ALTER TABLE otp_resends
  ADD INDEX idx_resends_user_purpose (id_number, purpose, created_at);

ALTER TABLE password_history
  ADD INDEX idx_password_history_user (id_number, created_at);

ALTER TABLE activity_log
  ADD INDEX idx_activity_created (created_at);

