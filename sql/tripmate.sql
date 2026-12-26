-- TripMate complete database setup
-- Run this file once in phpMyAdmin's SQL tab, or import it from the Import tab.

CREATE DATABASE IF NOT EXISTS tripmate CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE tripmate;

CREATE TABLE IF NOT EXISTS student (
    student_id VARCHAR(20) PRIMARY KEY,
    bracu_mail VARCHAR(100) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    gender VARCHAR(20) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    bio TEXT NULL,
    trust_score DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    average_rating DECIMAL(3,2) NOT NULL DEFAULT 0.00,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admin (
    admin_id VARCHAR(20) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO admin (admin_id, name, email, password)
VALUES ('ADMIN', 'ADMIN', 'admin@g.bracu.ac.bd', '$2y$10$45V70sIl9Zt3hGiKRIPo9OUoj8oUjY67Sd2aFmz9vG3uzkW9AxkdG');

CREATE TABLE IF NOT EXISTS verified_organizer (
    verification_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(20) NOT NULL UNIQUE,
    approve_date DATETIME NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    FOREIGN KEY (student_id) REFERENCES student(student_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS trip (
    trip_id INT AUTO_INCREMENT PRIMARY KEY,
    organizer_id VARCHAR(20) NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT NULL,
    destination VARCHAR(150) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    budget DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    max_members INT NOT NULL,
    transportation_type VARCHAR(50) NULL,
    trip_status ENUM('open', 'full', 'closed') NOT NULL DEFAULT 'open',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (organizer_id) REFERENCES student(student_id) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=10001;

CREATE TABLE IF NOT EXISTS trip_member (
    trip_member_id INT AUTO_INCREMENT PRIMARY KEY,
    trip_id INT NOT NULL,
    student_id VARCHAR(20) NOT NULL,
    join_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status ENUM('joined', 'cancelled') NOT NULL DEFAULT 'joined',
    member_role ENUM('member', 'organizer') NOT NULL DEFAULT 'member',
    UNIQUE KEY uq_trip_member (trip_id, student_id),
    FOREIGN KEY (trip_id) REFERENCES trip(trip_id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES student(student_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS itenary (
    itenary_id INT AUTO_INCREMENT PRIMARY KEY,
    day_number INT NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    location VARCHAR(150) NOT NULL,
    activity VARCHAR(255) NOT NULL,
    trip_id INT NOT NULL,
    INDEX idx_itenary_trip_day_time (trip_id, day_number, start_time),
    FOREIGN KEY (trip_id) REFERENCES trip(trip_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS transportation (
    transporation_id INT AUTO_INCREMENT PRIMARY KEY,
    itenary_id INT NULL,
    company_name VARCHAR(150) NOT NULL,
    departure_time TIME NOT NULL,
    arrival_time TIME NOT NULL,
    transportation_type VARCHAR(50) NOT NULL,
    seat_number VARCHAR(20) NULL,
    total_seat INT NOT NULL,
    trip_id INT NOT NULL,
    UNIQUE KEY uq_transportation_trip (trip_id),
    FOREIGN KEY (trip_id) REFERENCES trip(trip_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS seat_assignment (
    seat_assignment_id INT AUTO_INCREMENT PRIMARY KEY,
    transporation_id INT NOT NULL,
    trip_member_id INT NOT NULL,
    seat_number VARCHAR(20) NOT NULL,
    selected_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_seat_assignment_seat (transporation_id, seat_number),
    UNIQUE KEY uq_seat_assignment_member (transporation_id, trip_member_id),
    FOREIGN KEY (transporation_id) REFERENCES transportation(transporation_id) ON DELETE CASCADE,
    FOREIGN KEY (trip_member_id) REFERENCES trip_member(trip_member_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS trip_message (
    message_id INT AUTO_INCREMENT PRIMARY KEY,
    trip_id INT NOT NULL,
    sender_id VARCHAR(20) NOT NULL,
    body TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_trip_message_timeline (trip_id, created_at),
    FOREIGN KEY (trip_id) REFERENCES trip(trip_id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id) REFERENCES student(student_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS shared_expense (
    expense_id INT AUTO_INCREMENT PRIMARY KEY,
    trip_id INT NOT NULL,
    paid_by VARCHAR(20) NOT NULL,
    title VARCHAR(150) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    expense_date DATE NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_shared_expense_trip (trip_id, expense_date),
    FOREIGN KEY (trip_id) REFERENCES trip(trip_id) ON DELETE CASCADE,
    FOREIGN KEY (paid_by) REFERENCES student(student_id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS expense_share (
    expense_id INT NOT NULL,
    student_id VARCHAR(20) NOT NULL,
    share_amount DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (expense_id, student_id),
    FOREIGN KEY (expense_id) REFERENCES shared_expense(expense_id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES student(student_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS trip_poll (
    poll_id INT AUTO_INCREMENT PRIMARY KEY,
    trip_id INT NOT NULL,
    created_by VARCHAR(20) NOT NULL,
    category ENUM('hotel', 'restaurant', 'activity', 'transport', 'other') NOT NULL DEFAULT 'other',
    question VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_trip_poll_trip (trip_id, created_at),
    FOREIGN KEY (trip_id) REFERENCES trip(trip_id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES student(student_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS poll_option (
    option_id INT AUTO_INCREMENT PRIMARY KEY,
    poll_id INT NOT NULL,
    option_text VARCHAR(150) NOT NULL,
    FOREIGN KEY (poll_id) REFERENCES trip_poll(poll_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS poll_vote (
    poll_id INT NOT NULL,
    student_id VARCHAR(20) NOT NULL,
    option_id INT NOT NULL,
    voted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (poll_id, student_id),
    FOREIGN KEY (poll_id) REFERENCES trip_poll(poll_id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES student(student_id) ON DELETE CASCADE,
    FOREIGN KEY (option_id) REFERENCES poll_option(option_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS trip_rating (
    rating_id INT AUTO_INCREMENT PRIMARY KEY,
    trip_id INT NOT NULL,
    rater_id VARCHAR(20) NOT NULL,
    rated_student_id VARCHAR(20) NOT NULL,
    rating TINYINT NOT NULL,
    review TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_trip_rating (trip_id, rater_id, rated_student_id),
    FOREIGN KEY (trip_id) REFERENCES trip(trip_id) ON DELETE CASCADE,
    FOREIGN KEY (rater_id) REFERENCES student(student_id) ON DELETE CASCADE,
    FOREIGN KEY (rated_student_id) REFERENCES student(student_id) ON DELETE CASCADE
) ENGINE=InnoDB;
