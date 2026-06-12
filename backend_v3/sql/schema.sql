-- ============================================================
-- MT. KENYA UNIVERSITY ONLINE TUTOR MANAGEMENT SYSTEM
-- Database Schema
-- ============================================================

CREATE DATABASE IF NOT EXISTS mku_tutor CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mku_tutor;

-- ─── USERS ───
CREATE TABLE users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    full_name   VARCHAR(120) NOT NULL,
    email       VARCHAR(180) NOT NULL UNIQUE,
    phone       VARCHAR(20),
    password    VARCHAR(255) NOT NULL,
    role        ENUM('student','tutor','admin') NOT NULL DEFAULT 'student',
    avatar_color VARCHAR(10) DEFAULT '#0f766e',
    status      ENUM('active','pending','suspended') NOT NULL DEFAULT 'active',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ─── STUDENTS ───
CREATE TABLE students (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL UNIQUE,
    reg_number      VARCHAR(40) NOT NULL UNIQUE,
    level_of_study  ENUM('Diploma','Degree','Masters','PhD') DEFAULT 'Degree',
    faculty         VARCHAR(120),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ─── TUTORS ───
CREATE TABLE tutors (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL UNIQUE,
    subject         VARCHAR(100) NOT NULL,
    level           ENUM('Diploma','Degree','Masters','PhD') DEFAULT 'Degree',
    rate_per_hour   DECIMAL(8,2) DEFAULT 500.00,
    bio             TEXT,
    verified        TINYINT(1) DEFAULT 0,
    rating          DECIMAL(3,2) DEFAULT 0.00,
    total_sessions  INT DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ─── SESSIONS ───
CREATE TABLE sessions (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    student_id      INT NOT NULL,
    tutor_id        INT NOT NULL,
    subject         VARCHAR(100),
    session_date    DATETIME NOT NULL,
    duration_mins   INT DEFAULT 60,
    mode            ENUM('Online','In-Person') DEFAULT 'Online',
    status          ENUM('Pending','Confirmed','Ongoing','Completed','Cancelled') DEFAULT 'Pending',
    notes           TEXT,
    amount          DECIMAL(8,2),
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (tutor_id)   REFERENCES tutors(id)   ON DELETE CASCADE
);

-- ─── PAYMENTS ───
CREATE TABLE payments (
    id                   INT AUTO_INCREMENT PRIMARY KEY,
    session_id           INT NOT NULL,
    student_id           INT NOT NULL,
    tutor_id             INT NOT NULL,
    amount               DECIMAL(8,2) NOT NULL,
    method               ENUM('M-Pesa','Bank','Cash') DEFAULT 'M-Pesa',
    mpesa_ref            VARCHAR(60),
    checkout_request_id  VARCHAR(100),   -- Daraja CheckoutRequestID for polling
    merchant_request_id  VARCHAR(100),   -- Daraja MerchantRequestID
    status               ENUM('Pending','Cleared','Failed','Refunded') DEFAULT 'Pending',
    paid_at              TIMESTAMP NULL,
    created_at           TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (session_id)  REFERENCES sessions(id)  ON DELETE CASCADE,
    FOREIGN KEY (student_id)  REFERENCES students(id)  ON DELETE CASCADE,
    FOREIGN KEY (tutor_id)    REFERENCES tutors(id)    ON DELETE CASCADE
);

-- ─── TUTOR APPLICATIONS ───
-- Stores additional documents/info submitted during tutor registration
CREATE TABLE tutor_applications (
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

-- ─── MESSAGES ───
CREATE TABLE messages (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    sender_id   INT NOT NULL,
    receiver_id INT NOT NULL,
    body        TEXT NOT NULL,
    is_read     TINYINT(1) DEFAULT 0,
    sent_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id)   REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ─── FEEDBACK ───
CREATE TABLE feedback (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    session_id  INT NOT NULL,
    from_user   INT NOT NULL,
    to_user     INT NOT NULL,
    rating      TINYINT NOT NULL DEFAULT 5,
    comment     TEXT,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (session_id) REFERENCES sessions(id) ON DELETE CASCADE,
    FOREIGN KEY (from_user)  REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (to_user)    REFERENCES users(id)    ON DELETE CASCADE
);

-- ─── DISPUTES ───
CREATE TABLE disputes (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    ref_code    VARCHAR(20) NOT NULL UNIQUE,
    session_id  INT NOT NULL,
    raised_by   INT NOT NULL,
    against     INT NOT NULL,
    issue       TEXT NOT NULL,
    priority    ENUM('Low','Medium','High') DEFAULT 'Medium',
    status      ENUM('Open','Resolved','Closed') DEFAULT 'Open',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (session_id) REFERENCES sessions(id) ON DELETE CASCADE,
    FOREIGN KEY (raised_by)  REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (against)    REFERENCES users(id)    ON DELETE CASCADE
);

-- ─── TUTOR AVAILABILITY ───
CREATE TABLE availability (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    tutor_id    INT NOT NULL,
    day_of_week SET('Mon','Tue','Wed','Thu','Fri','Sat','Sun') NOT NULL,
    time_from   TIME NOT NULL,
    time_to     TIME NOT NULL,
    mode        ENUM('Online','In-Person','Both') DEFAULT 'Both',
    FOREIGN KEY (tutor_id) REFERENCES tutors(id) ON DELETE CASCADE
);

-- ============================================================
-- SEED DATA
-- ============================================================
SET @pw = '$2a$12$y4.hOmLE2eOkv.S4bUCxj.V78H0HjkHTj3XMNUZRP74srAh7M6k2K';

-- Admin user
INSERT INTO users (full_name, email, phone, password, role, avatar_color, status) VALUES
('Christine Kiboori', 'admin@mku.ac.ke', '0700000001', @pw, 'admin', '#1c1917', 'active');

-- Tutors
INSERT INTO users (full_name, email, phone, password, role, avatar_color, status) VALUES
('Agnes Wanjiku',  'agnes.wanjiku@mku.ac.ke',  '0722111000', @pw, 'tutor', '#1e3a5f', 'active'),
('Faith Muthoni',  'faith.muthoni@mku.ac.ke',  '0733222001', @pw, 'tutor', '#7c3aed', 'active'),
('Amina Hassan',   'amina.hassan@mku.ac.ke',   '0711333002', @pw, 'tutor', '#b45309', 'active'),
('Brian Kamau',    'brian.kamau@mku.ac.ke',    '0744444003', @pw, 'tutor', '#059669', 'pending');

-- Students
INSERT INTO users (full_name, email, phone, password, role, avatar_color, status) VALUES
('George Mwangi',  'dit202435500@mylife.mku.ac.ke', '0712345678', @pw, 'student', '#0f766e', 'active'),
('Kevin Njoroge',  'kevin.njoroge@mylife.mku.ac.ke','0755666007', @pw, 'student', '#1e3a5f', 'active'),
('Grace Wairimu',  'grace.wairimu@mylife.mku.ac.ke','0766777008', @pw, 'student', '#b45309', 'active'),
('Alex Otieno',    'alex.otieno@mylife.mku.ac.ke',  '0777888009', @pw, 'student', '#dc2626', 'active'),
('Peter Otieno',   'peter.otieno@mylife.mku.ac.ke', '0788999010', @pw, 'student', '#6b7280', 'suspended');

-- Tutor profiles
INSERT INTO tutors (user_id, subject, level, rate_per_hour, bio, verified, rating, total_sessions) VALUES
(3, 'Computer Science',     'Degree', 700.00, 'Passionate Computer Science tutor focusing on cell Software , genetics and ecology at university level.', 1, 4.80, 198),
(5, 'soil tech',   'Diploma', 750.00, 'soil tutor with focus on organic and inorganic chemistry at degree level.', 0, 0.00, 0);

-- Student profiles
INSERT INTO students (user_id, reg_number, level_of_study, faculty) VALUES
(6,  'DIT/2024/35500', 'Diploma', 'School of Computing and Informatics'),
(7,  'BSC/2024/10201', 'Degree',  'School of Science'),
(8,  'BAC/2024/20302', 'Degree',  'School of Business'),
(9,  'BIT/2024/30403', 'Degree',  'School of Computing and Informatics'),
(10, 'BED/2024/40504', 'Degree',  'School of Education');

-- Sessions
INSERT INTO sessions (student_id, tutor_id, subject, session_date, duration_mins, mode, status, amount) VALUES
(1, 1, 'Education', '2026-03-14 08:00:00', 60, 'Online',    'Completed', 500.00),
(1, 2, 'Engineering',     '2026-03-15 17:00:00', 45, 'Online',    'Pending',   400.00),
(1, 1, 'IT', '2026-03-08 08:00:00', 60, 'Online',    'Completed', 500.00),
(2, 1, 'Calculus',    '2026-03-14 10:00:00', 60, 'In-Person', 'Completed', 500.00),
(3, 2, 'Pure Mathematics',     '2026-03-13 09:00:00', 45, 'Online',    'Completed', 400.00),
(4, 1, 'Data Science', '2026-03-13 11:00:00', 60, 'Online',    'Completed', 500.00),
(5, 2, 'Software Engineering',     '2026-03-12 14:00:00', 60, 'In-Person', 'Cancelled', 0.00);

-- Payments
INSERT INTO payments (session_id, student_id, tutor_id, amount, method, mpesa_ref, status, paid_at) VALUES
(1, 1, 1, 500.00, 'M-Pesa', 'QH7X2M1KP9', 'Cleared',  '2026-03-14 07:50:00'),
(2, 1, 2, 700.00, 'M-Pesa', 'QH7X2M1KP8', 'Cleared',  '2026-03-14 13:45:00'),
(3, 1, 2, 400.00, 'M-Pesa', NULL,          'Pending',  NULL),
(4, 1, 1, 750.00, 'M-Pesa', 'QH5X1M0KP7', 'Cleared',  '2026-03-10 09:55:00'),
(5, 1, 1, 500.00, 'M-Pesa', 'QH3X0M9KP6', 'Cleared',  '2026-03-08 07:55:00'),
(6, 2, 1, 500.00, 'M-Pesa', 'QH9X3M2KP5', 'Cleared',  '2026-03-14 09:45:00'),
(7, 3, 2, 400.00, 'M-Pesa', 'QH8X2M1KP4', 'Cleared',  '2026-03-13 08:55:00'),
(7, 4, 1, 500.00, 'M-Pesa', 'QH6X1M0KP3', 'Cleared',  '2026-03-13 10:55:00');

-- Messages
INSERT INTO messages (sender_id, receiver_id, body, is_read) VALUES
(2, 6,  'Please review the algebra exercises I sent before our session tomorrow morning.', 0),
(3, 6,  'Your session for Wednesday 2PM has been confirmed. See you then!', 0),
(4, 6,  'Great work on your last essay! Your argumentative structure has really improved.', 1),
(6, 2,  'Thank you for the notes! Can we move Thursday\'s session to 9AM?', 0),
(7, 2,  'I need help with integration by parts. Can you send resources?', 0),
(1, 2,  'Your profile has been re-verified. All documents are up to date.', 1);

-- Feedback
INSERT INTO feedback (session_id, from_user, to_user, rating, comment) VALUES
(1, 6, 2, 5, 'Mary is making excellent progress in Algebra. Recommend focusing more on quadratic equations this week.'),
(4, 6, 3, 4, 'Needs to review Chapter 4 on Cell Division. Attendance and participation are great!');

-- Disputes
INSERT INTO disputes (ref_code, session_id, raised_by, against, issue, priority, status) VALUES
('#D-0041', 1, 10, 3, 'Session cancelled without refund',          'High',   'Open'),
('#D-0040', 2, 8,  2, 'Tutor was 30 min late to session',          'Medium', 'Open'),
('#D-0039', 1, 9,  5, 'Payment processed but session not held',    'High',   'Open'),
('#D-0038', 3, 7,  4, 'Wrong subject content delivered',           'Low',    'Open');

-- Availability
INSERT INTO availability (tutor_id, day_of_week, time_from, time_to, mode) VALUES
(1, 'Mon,Tue,Wed,Thu,Fri', '08:00:00', '18:00:00', 'Both'),
(2, 'Mon,Wed,Fri',         '09:00:00', '17:00:00', 'Online'),
(1, 'Mon,Tue,Thu',         '10:00:00', '16:00:00', 'Both'),
(2, 'Mon,Tue,Wed,Thu,Fri', '08:00:00', '20:00:00', 'Online');
