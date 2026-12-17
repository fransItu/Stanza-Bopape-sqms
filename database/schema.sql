CREATE DATABASE IF NOT EXISTS stanza_bopape_sqms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE stanza_bopape_sqms;

CREATE TABLE roles (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(50) NOT NULL UNIQUE,
 description VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE patients (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 full_name VARCHAR(150) NOT NULL,
 id_number VARCHAR(30) NULL UNIQUE,
 phone VARCHAR(30) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_patient_name(full_name),
 INDEX idx_patient_phone(phone)
) ENGINE=InnoDB;

CREATE TABLE users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 role_id INT UNSIGNED NOT NULL,
 patient_id INT UNSIGNED NULL,
 full_name VARCHAR(150) NOT NULL,
 username VARCHAR(80) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 status ENUM('active','inactive') NOT NULL DEFAULT 'active',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_users_role FOREIGN KEY(role_id) REFERENCES roles(id),
 CONSTRAINT fk_users_patient FOREIGN KEY(patient_id) REFERENCES patients(id)
) ENGINE=InnoDB;

CREATE TABLE departments (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL UNIQUE,
 active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE services (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 department_id INT UNSIGNED NOT NULL,
 name VARCHAR(120) NOT NULL,
 code VARCHAR(8) NOT NULL UNIQUE,
 active TINYINT(1) NOT NULL DEFAULT 1,
 CONSTRAINT fk_services_department FOREIGN KEY(department_id) REFERENCES departments(id)
) ENGINE=InnoDB;

CREATE TABLE rooms (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL UNIQUE,
 active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE queue_tickets (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 ticket_number VARCHAR(30) NOT NULL,
 patient_id INT UNSIGNED NOT NULL,
 service_id INT UNSIGNED NOT NULL,
 room_id INT UNSIGNED NULL,
 priority ENUM('emergency','urgent','normal') NOT NULL DEFAULT 'normal',
 status ENUM('waiting','called','serving','completed','skipped','no_show','cancelled') NOT NULL DEFAULT 'waiting',
 queue_date DATE NOT NULL,
 checked_in_at DATETIME NOT NULL,
 called_at DATETIME NULL,
 service_started_at DATETIME NULL,
 completed_at DATETIME NULL,
 created_by INT UNSIGNED NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_ticket_day(ticket_number,queue_date),
 INDEX idx_queue(service_id,queue_date,status,priority,checked_in_at),
 CONSTRAINT fk_q_patient FOREIGN KEY(patient_id) REFERENCES patients(id),
 CONSTRAINT fk_q_service FOREIGN KEY(service_id) REFERENCES services(id),
 CONSTRAINT fk_q_room FOREIGN KEY(room_id) REFERENCES rooms(id),
 CONSTRAINT fk_q_creator FOREIGN KEY(created_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE queue_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 ticket_id BIGINT UNSIGNED NOT NULL,
 event_type VARCHAR(50) NOT NULL,
 user_id INT UNSIGNED NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_event_ticket FOREIGN KEY(ticket_id) REFERENCES queue_tickets(id),
 CONSTRAINT fk_event_user FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE notifications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 title VARCHAR(150) NOT NULL,
 message TEXT NOT NULL,
 is_read TINYINT(1) NOT NULL DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_notification_user FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NULL,
 action VARCHAR(100) NOT NULL,
 entity_type VARCHAR(80) NULL,
 entity_id BIGINT NULL,
 ip_address VARCHAR(45) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_audit_created(created_at),
 CONSTRAINT fk_audit_user FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE login_activity (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NULL,
 username VARCHAR(80) NOT NULL,
 success TINYINT(1) NOT NULL,
 ip_address VARCHAR(45) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_login_created(created_at),
 CONSTRAINT fk_login_user FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE system_settings (
 setting_key VARCHAR(100) PRIMARY KEY,
 setting_value TEXT NULL,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
