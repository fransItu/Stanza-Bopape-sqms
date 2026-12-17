USE stanza_bopape_sqms;

CREATE TABLE IF NOT EXISTS appointment_slots (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 service_id INT UNSIGNED NOT NULL,
 slot_date DATE NOT NULL,
 start_time TIME NOT NULL,
 end_time TIME NOT NULL,
 capacity INT UNSIGNED NOT NULL DEFAULT 10,
 active TINYINT(1) NOT NULL DEFAULT 1,
 UNIQUE KEY uq_slot(service_id,slot_date,start_time),
 FOREIGN KEY(service_id) REFERENCES services(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS appointments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 patient_id INT UNSIGNED NOT NULL,
 service_id INT UNSIGNED NOT NULL,
 slot_id BIGINT UNSIGNED NULL,
 appointment_date DATE NOT NULL,
 appointment_time TIME NOT NULL,
 status ENUM('booked','confirmed','checked_in','completed','cancelled','no_show') NOT NULL DEFAULT 'booked',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_appt(service_id,appointment_date,status),
 FOREIGN KEY(patient_id) REFERENCES patients(id),
 FOREIGN KEY(service_id) REFERENCES services(id),
 FOREIGN KEY(slot_id) REFERENCES appointment_slots(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS patient_visits (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 visit_reference VARCHAR(40) NOT NULL UNIQUE,
 patient_id INT UNSIGNED NOT NULL,
 appointment_id BIGINT UNSIGNED NULL,
 visit_date DATE NOT NULL,
 visit_type ENUM('walk_in','appointment') NOT NULL DEFAULT 'walk_in',
 status ENUM('checked_in','triage','in_progress','completed','cancelled') NOT NULL DEFAULT 'checked_in',
 checked_in_at DATETIME NOT NULL,
 completed_at DATETIME NULL,
 created_by INT UNSIGNED NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(patient_id) REFERENCES patients(id),
 FOREIGN KEY(appointment_id) REFERENCES appointments(id),
 FOREIGN KEY(created_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS visit_steps (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 visit_id BIGINT UNSIGNED NOT NULL,
 service_id INT UNSIGNED NOT NULL,
 queue_ticket_id BIGINT UNSIGNED NULL,
 step_order INT UNSIGNED NOT NULL DEFAULT 1,
 status ENUM('pending','waiting','called','serving','completed','cancelled') NOT NULL DEFAULT 'pending',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 completed_at DATETIME NULL,
 FOREIGN KEY(visit_id) REFERENCES patient_visits(id),
 FOREIGN KEY(service_id) REFERENCES services(id),
 FOREIGN KEY(queue_ticket_id) REFERENCES queue_tickets(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS triage_records (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 visit_id BIGINT UNSIGNED NOT NULL UNIQUE,
 assessed_by INT UNSIGNED NOT NULL,
 priority ENUM('emergency','urgent','normal') NOT NULL DEFAULT 'normal',
 destination_service_id INT UNSIGNED NULL,
 routing_note VARCHAR(500) NULL,
 assessed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(visit_id) REFERENCES patient_visits(id),
 FOREIGN KEY(assessed_by) REFERENCES users(id),
 FOREIGN KEY(destination_service_id) REFERENCES services(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS internal_referrals (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 visit_id BIGINT UNSIGNED NOT NULL,
 from_service_id INT UNSIGNED NULL,
 to_service_id INT UNSIGNED NOT NULL,
 referred_by INT UNSIGNED NOT NULL,
 reason VARCHAR(500) NULL,
 status ENUM('pending','accepted','completed','cancelled') NOT NULL DEFAULT 'pending',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(visit_id) REFERENCES patient_visits(id),
 FOREIGN KEY(from_service_id) REFERENCES services(id),
 FOREIGN KEY(to_service_id) REFERENCES services(id),
 FOREIGN KEY(referred_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notification_queue (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 channel ENUM('in_app','sms','whatsapp') NOT NULL DEFAULT 'in_app',
 message TEXT NOT NULL,
 status ENUM('pending','sent','failed') NOT NULL DEFAULT 'pending',
 attempts INT UNSIGNED NOT NULL DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 processed_at DATETIME NULL,
 FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB;
