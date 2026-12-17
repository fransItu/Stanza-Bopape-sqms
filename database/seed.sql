USE stanza_bopape_sqms;

INSERT INTO roles(name,description) VALUES
('admin','System administrator'),
('receptionist','Reception and patient check-in'),
('staff','Service staff'),
('facility_manager','Operational dashboard'),
('patient','Patient portal');

INSERT INTO departments(name) VALUES
('General Services'),('Chronic Care'),('Maternal and Child Health'),('Diagnostics'),('Pharmacy');

INSERT INTO services(department_id,name,code) VALUES
(1,'General Consultation','GEN'),
(2,'Chronic Care','CHR'),
(3,'Maternal Health','MAT'),
(3,'Child Health','CHD'),
(4,'Laboratory','LAB'),
(5,'Pharmacy','PHA');

INSERT INTO rooms(name) VALUES
('Consultation Room 1'),('Consultation Room 2'),('Triage Room'),('Laboratory Counter'),('Pharmacy Counter');

INSERT INTO users(role_id,full_name,username,password_hash) VALUES
((SELECT id FROM roles WHERE name='admin'),'System Administrator','admin','$2y$12$U8/DjmWPKf7KuN7RnUbDO..bpfMtShQSDkUqR4dVRDKHxBQ5wCbAG'),
((SELECT id FROM roles WHERE name='receptionist'),'Reception User','reception','$2y$12$x8GY0L5QATD6UCWO7fJkKewSpjMLd6QtswX/RRlKMxzpdmLeHvCve'),
((SELECT id FROM roles WHERE name='staff'),'Clinical Service User','staff','$2y$12$99rHD3vDsVEQC9RJodMPs.ZhY41Y7zR7C/XX.Z/afzTJtDmtpr7nK'),
((SELECT id FROM roles WHERE name='facility_manager'),'Facility Manager','manager','$2y$12$xCUNrnbrb3pIVRX7W1ItS.YR68293rhPd7n5VYYCmqbmJv.6LOWku');

INSERT INTO system_settings(setting_key,setting_value) VALUES
('facility_name','Stanza Bopape Community Health Centre'),
('queue_refresh_seconds','15');
