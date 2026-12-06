

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS damage_reports, notices, maintenance_requests, allocations, applications, beds, rooms, buildings, students, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  user_id       INT AUTO_INCREMENT PRIMARY KEY,
  full_name     VARCHAR(100) NOT NULL,
  email         VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('student','proctor','admin') NOT NULL DEFAULT 'student',
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE students (
  user_id       INT PRIMARY KEY,
  student_code  VARCHAR(30) NOT NULL UNIQUE,
  department    VARCHAR(100) NOT NULL,
  academic_year TINYINT NOT NULL,
  gender        ENUM('Male','Female') NOT NULL,
  phone         VARCHAR(20) NULL,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE buildings (
  building_id  INT AUTO_INCREMENT PRIMARY KEY,
  name         VARCHAR(60) NOT NULL UNIQUE,
  gender_type  ENUM('Male','Female') NOT NULL,
  total_floors TINYINT NOT NULL DEFAULT 1,
  proctor_id   INT NULL,
  FOREIGN KEY (proctor_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE rooms (
  room_id     INT AUTO_INCREMENT PRIMARY KEY,
  building_id INT NOT NULL,
  room_number VARCHAR(20) NOT NULL,
  floor       TINYINT NOT NULL DEFAULT 1,
  capacity    TINYINT NOT NULL DEFAULT 4,
  UNIQUE KEY uq_room (building_id, room_number),
  FOREIGN KEY (building_id) REFERENCES buildings(building_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE beds (
  bed_id      INT AUTO_INCREMENT PRIMARY KEY,
  room_id     INT NOT NULL,
  bed_number  TINYINT NOT NULL,
  is_occupied TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_bed (room_id, bed_number),
  FOREIGN KEY (room_id) REFERENCES rooms(room_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE applications (
  application_id INT AUTO_INCREMENT PRIMARY KEY,
  student_id     INT NOT NULL,
  reason         TEXT NOT NULL,
  document_path  VARCHAR(255) NULL,
  status         ENUM('Pending','Approved','Rejected','Cancelled') NOT NULL DEFAULT 'Pending',
  reject_reason  VARCHAR(255) NULL,
  reviewed_by    INT NULL,
  submitted_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reviewed_at    DATETIME NULL,
  FOREIGN KEY (student_id)  REFERENCES students(user_id) ON DELETE CASCADE,
  FOREIGN KEY (reviewed_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE allocations (
  allocation_id  INT AUTO_INCREMENT PRIMARY KEY,
  application_id INT NOT NULL,
  student_id     INT NOT NULL,
  bed_id         INT NOT NULL,
  status         ENUM('Allocated','Checked-in','Checked-out') NOT NULL DEFAULT 'Allocated',
  allocated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  check_in_date  DATE NULL,
  check_out_date DATE NULL,
  FOREIGN KEY (application_id) REFERENCES applications(application_id) ON DELETE CASCADE,
  FOREIGN KEY (student_id)     REFERENCES students(user_id) ON DELETE CASCADE,
  FOREIGN KEY (bed_id)         REFERENCES beds(bed_id)
) ENGINE=InnoDB;

CREATE TABLE maintenance_requests (
  request_id  INT AUTO_INCREMENT PRIMARY KEY,
  student_id  INT NOT NULL,
  room_id     INT NOT NULL,
  category    ENUM('Electrical','Plumbing','Furniture','Door/Window','Other') NOT NULL,
  description TEXT NOT NULL,
  status      ENUM('Open','In Progress','Resolved') NOT NULL DEFAULT 'Open',
  handled_by  INT NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NULL,
  FOREIGN KEY (student_id) REFERENCES students(user_id) ON DELETE CASCADE,
  FOREIGN KEY (room_id)    REFERENCES rooms(room_id) ON DELETE CASCADE,
  FOREIGN KEY (handled_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE notices (
  notice_id INT AUTO_INCREMENT PRIMARY KEY,
  title     VARCHAR(150) NOT NULL,
  body      TEXT NOT NULL,
  posted_by INT NULL,
  posted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (posted_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE damage_reports (
  damage_id           INT AUTO_INCREMENT PRIMARY KEY,
  allocation_id       INT NOT NULL,
  student_id          INT NOT NULL,
  item_description    VARCHAR(255) NOT NULL,
  amount              DECIMAL(10,2) NOT NULL,
  reported_by         INT NULL,
  reported_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status              ENUM('Unpaid','Receipt Submitted','Paid') NOT NULL DEFAULT 'Unpaid',
  bank_reference      VARCHAR(60) NULL,
  receipt_path        VARCHAR(255) NULL,
  receipt_submitted_at DATETIME NULL,
  reject_note         VARCHAR(255) NULL,
  verified_by         INT NULL,
  verified_at         DATETIME NULL,
  FOREIGN KEY (allocation_id) REFERENCES allocations(allocation_id) ON DELETE CASCADE,
  FOREIGN KEY (student_id)    REFERENCES students(user_id) ON DELETE CASCADE,
  FOREIGN KEY (reported_by)   REFERENCES users(user_id) ON DELETE SET NULL,
  FOREIGN KEY (verified_by)   REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------- Demo data ----------
-- Logins:  admin@dmu.edu.et / Admin@123 | proctor@dmu.edu.et / Proctor@123 | student@dmu.edu.et / Student@123
INSERT INTO users (full_name,email,password_hash,role) VALUES
('System Administrator','admin@dmu.edu.et','$2y$10$wTiIb/x0jGaucNFxHq.ViOmj1/FGellY2ftW/9ltxkxrb6eKXvN8q','admin'),
('Birlew Hyle','proctor@dmu.edu.et','$2y$10$gDhmrCbSFuUCNN626CzQrOmDx1Cfjv9WWpZmsBOR94Qhp1xNeV6ga','proctor'),
('Melkamu Belay','student@dmu.edu.et','$2y$10$S9UlUkv3ySP0QMr1MfbVLuXDCYsZtE5IuUYfBqcovWq7REkEswC3q','student');

INSERT INTO students (user_id,student_code,department,academic_year,gender,phone) VALUES (3,'DMU/0412/15','Computer Science',2,'Male','0911000000');

INSERT INTO buildings (name,gender_type,total_floors,proctor_id) VALUES ('Block A','Male',3,2),('Block B','Female',3,NULL);

INSERT INTO rooms (building_id,room_number,floor,capacity) VALUES
(1,'A-101',1,4),
(1,'A-102',1,4),
(1,'A-103',1,4),
(1,'A-104',1,4),
(1,'A-201',2,4),
(1,'A-202',2,4),
(1,'A-203',2,4),
(1,'A-204',2,4),
(1,'A-301',3,4),
(1,'A-302',3,4),
(1,'A-303',3,4),
(1,'A-304',3,4),
(2,'B-101',1,4),
(2,'B-102',1,4),
(2,'B-103',1,4),
(2,'B-104',1,4),
(2,'B-201',2,4),
(2,'B-202',2,4),
(2,'B-203',2,4),
(2,'B-204',2,4),
(2,'B-301',3,4),
(2,'B-302',3,4),
(2,'B-303',3,4),
(2,'B-304',3,4);

INSERT INTO beds (room_id,bed_number) VALUES
(1,1),(1,2),(1,3),(1,4),(2,1),(2,2),(2,3),(2,4),(3,1),(3,2),(3,3),(3,4),(4,1),(4,2),(4,3),(4,4),(5,1),(5,2),(5,3),(5,4),(6,1),(6,2),(6,3),(6,4),(7,1),(7,2),(7,3),(7,4),(8,1),(8,2),(8,3),(8,4),(9,1),(9,2),(9,3),(9,4),(10,1),(10,2),(10,3),(10,4),(11,1),(11,2),(11,3),(11,4),(12,1),(12,2),(12,3),(12,4),(13,1),(13,2),(13,3),(13,4),(14,1),(14,2),(14,3),(14,4),(15,1),(15,2),(15,3),(15,4),(16,1),(16,2),(16,3),(16,4),(17,1),(17,2),(17,3),(17,4),(18,1),(18,2),(18,3),(18,4),(19,1),(19,2),(19,3),(19,4),(20,1),(20,2),(20,3),(20,4),(21,1),(21,2),(21,3),(21,4),(22,1),(22,2),(22,3),(22,4),(23,1),(23,2),(23,3),(23,4),(24,1),(24,2),(24,3),(24,4);

INSERT INTO notices (title,body,posted_by) VALUES ('Welcome to the Online Dormitory System','Students can now apply for dormitory rooms online. Create an account, fill in the application form and wait for the proctor decision.',1);
