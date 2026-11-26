-- ============================================================================
-- Inabanga Funeral Homes - Centralized Service and Transaction Management System
-- Importable schema + starter data for MySQL / MariaDB (XAMPP)
-- Import: phpMyAdmin > Import > choose this file   (creates database inabanga_funeral_db)
-- Login after import:  username michael123   password bruce1234   (administrator)
-- ============================================================================
CREATE DATABASE IF NOT EXISTS inabanga_funeral_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE inabanga_funeral_db;
SET NAMES utf8mb4;

-- ---------- branches ----------
CREATE TABLE IF NOT EXISTS branches (
  branch_id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  branch_name   VARCHAR(100) NOT NULL,
  address       VARCHAR(255) NULL,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (branch_id),
  UNIQUE KEY uq_branch_name (branch_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- staff ----------
CREATE TABLE IF NOT EXISTS staff (
  staff_id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  branch_id             INT UNSIGNED NULL,
  full_name             VARCHAR(150) NOT NULL,
  username              VARCHAR(50)  NOT NULL,
  password_hash         VARCHAR(255) NOT NULL,
  role                  ENUM('admin','staff') NOT NULL DEFAULT 'staff',
  is_active             TINYINT(1) NOT NULL DEFAULT 1,
  must_change_password  TINYINT(1) NOT NULL DEFAULT 0,
  last_login            DATETIME NULL,
  created_at            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (staff_id),
  UNIQUE KEY uq_staff_username (username),
  KEY idx_staff_branch (branch_id),
  CONSTRAINT fk_staff_branch FOREIGN KEY (branch_id) REFERENCES branches(branch_id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- clients (the family member / contact person) ----------
CREATE TABLE IF NOT EXISTS clients (
  client_id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name       VARCHAR(150) NOT NULL,
  relationship    VARCHAR(80)  NOT NULL,
  contact_number  VARCHAR(30)  NOT NULL,
  address         VARCHAR(255) NULL,
  created_by      INT UNSIGNED NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (client_id),
  KEY idx_clients_name (full_name),
  CONSTRAINT fk_clients_creator FOREIGN KEY (created_by) REFERENCES staff(staff_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- deceased persons ----------
CREATE TABLE IF NOT EXISTS deceased_persons (
  deceased_id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  client_id             INT UNSIGNED NOT NULL,
  full_name             VARCHAR(150) NOT NULL,
  date_of_birth         DATE NULL,
  date_of_death         DATE NOT NULL,
  place_of_death        VARCHAR(200) NULL,
  cause_of_death        VARCHAR(255) NULL,
  death_certificate_no  VARCHAR(60) NULL,
  created_by            INT UNSIGNED NULL,
  created_at            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (deceased_id),
  KEY idx_deceased_client (client_id),
  KEY idx_deceased_name (full_name),
  CONSTRAINT fk_deceased_client  FOREIGN KEY (client_id)  REFERENCES clients(client_id),
  CONSTRAINT fk_deceased_creator FOREIGN KEY (created_by) REFERENCES staff(staff_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- packages & services (catalog) ----------
CREATE TABLE IF NOT EXISTS funeral_packages (
  package_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  package_name  VARCHAR(120) NOT NULL,
  description   TEXT NULL,
  price         DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (package_id),
  UNIQUE KEY uq_package_name (package_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS funeral_services (
  service_id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  service_name    VARCHAR(150) NOT NULL,
  description     TEXT NULL,
  standard_price  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  is_active       TINYINT(1) NOT NULL DEFAULT 1,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (service_id),
  UNIQUE KEY uq_service_name (service_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- case number counter (one row per year) ----------
CREATE TABLE IF NOT EXISTS case_counters (
  counter_year  INT NOT NULL,
  last_number   INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (counter_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- funeral cases ----------
CREATE TABLE IF NOT EXISTS funeral_cases (
  case_id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  case_number        VARCHAR(30) NOT NULL,
  branch_id          INT UNSIGNED NOT NULL,
  client_id          INT UNSIGNED NOT NULL,
  deceased_id        INT UNSIGNED NOT NULL,
  package_id         INT UNSIGNED NULL,
  package_price      DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  assigned_staff_id  INT UNSIGNED NULL,
  inquiry_date       DATE NOT NULL,
  pickup_location    VARCHAR(255) NULL,
  wake_location      VARCHAR(255) NULL,
  burial_location    VARCHAR(255) NULL,
  wake_start_date    DATE NULL,
  burial_date        DATE NULL,
  status             ENUM('Inquiry','Pending','Ongoing','Completed','Cancelled') NOT NULL DEFAULT 'Inquiry',
  notes              TEXT NULL,
  created_by         INT UNSIGNED NULL,
  created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (case_id),
  UNIQUE KEY uq_case_number (case_number),
  UNIQUE KEY uq_case_deceased (deceased_id),
  KEY idx_case_branch (branch_id),
  KEY idx_case_client (client_id),
  KEY idx_case_status (status),
  KEY idx_case_inquiry (inquiry_date),
  CONSTRAINT fk_case_branch   FOREIGN KEY (branch_id)         REFERENCES branches(branch_id),
  CONSTRAINT fk_case_client   FOREIGN KEY (client_id)         REFERENCES clients(client_id),
  CONSTRAINT fk_case_deceased FOREIGN KEY (deceased_id)       REFERENCES deceased_persons(deceased_id),
  CONSTRAINT fk_case_package  FOREIGN KEY (package_id)        REFERENCES funeral_packages(package_id) ON DELETE SET NULL,
  CONSTRAINT fk_case_staff    FOREIGN KEY (assigned_staff_id) REFERENCES staff(staff_id) ON DELETE SET NULL,
  CONSTRAINT fk_case_creator  FOREIGN KEY (created_by)        REFERENCES staff(staff_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- additional services on a case (agreed price is stored per line) ----------
CREATE TABLE IF NOT EXISTS case_services (
  case_service_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  case_id          INT UNSIGNED NOT NULL,
  service_id       INT UNSIGNED NOT NULL,
  quantity         INT UNSIGNED NOT NULL DEFAULT 1,
  agreed_price     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  remarks          VARCHAR(255) NULL,
  added_by         INT UNSIGNED NULL,
  added_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (case_service_id),
  KEY idx_cs_case (case_id),
  KEY idx_cs_service (service_id),
  CONSTRAINT fk_cs_case    FOREIGN KEY (case_id)    REFERENCES funeral_cases(case_id) ON DELETE CASCADE,
  CONSTRAINT fk_cs_service FOREIGN KEY (service_id) REFERENCES funeral_services(service_id),
  CONSTRAINT fk_cs_staff   FOREIGN KEY (added_by)   REFERENCES staff(staff_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- documents & permits ----------
CREATE TABLE IF NOT EXISTS case_documents (
  document_id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  case_id         INT UNSIGNED NOT NULL,
  document_type   VARCHAR(80) NOT NULL,
  reference_no    VARCHAR(80) NULL,
  status          ENUM('Pending','Processing','Submitted','Approved','Not Required') NOT NULL DEFAULT 'Pending',
  date_submitted  DATE NULL,
  remarks         VARCHAR(255) NULL,
  updated_by      INT UNSIGNED NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (document_id),
  KEY idx_doc_case (case_id),
  KEY idx_doc_status (status),
  CONSTRAINT fk_doc_case  FOREIGN KEY (case_id)    REFERENCES funeral_cases(case_id) ON DELETE CASCADE,
  CONSTRAINT fk_doc_staff FOREIGN KEY (updated_by) REFERENCES staff(staff_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- payments (never deleted; voided instead) ----------
CREATE TABLE IF NOT EXISTS payments (
  payment_id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  case_id            INT UNSIGNED NOT NULL,
  payment_date       DATE NOT NULL,
  amount             DECIMAL(12,2) NOT NULL,
  payment_method     ENUM('Cash','GCash','Bank Transfer','Other') NOT NULL DEFAULT 'Cash',
  payment_type       ENUM('Down Payment','Installment','Full Payment','Other') NOT NULL DEFAULT 'Down Payment',
  received_by        INT UNSIGNED NOT NULL,
  reference_no       VARCHAR(80) NULL,
  remarks            VARCHAR(255) NULL,
  status             ENUM('Valid','Voided') NOT NULL DEFAULT 'Valid',
  void_reason        VARCHAR(255) NULL,
  voided_by          INT UNSIGNED NULL,
  voided_at          DATETIME NULL,
  idempotency_token  VARCHAR(64) NULL,
  created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (payment_id),
  UNIQUE KEY uq_payment_token (idempotency_token),
  KEY idx_pay_case (case_id),
  KEY idx_pay_date (payment_date),
  CONSTRAINT chk_pay_amount CHECK (amount > 0),
  CONSTRAINT fk_pay_case     FOREIGN KEY (case_id)     REFERENCES funeral_cases(case_id),
  CONSTRAINT fk_pay_received FOREIGN KEY (received_by) REFERENCES staff(staff_id),
  CONSTRAINT fk_pay_voided   FOREIGN KEY (voided_by)   REFERENCES staff(staff_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- audit log ----------
CREATE TABLE IF NOT EXISTS audit_logs (
  log_id      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  staff_id    INT UNSIGNED NULL,
  action      VARCHAR(60) NOT NULL,
  entity      VARCHAR(60) NOT NULL,
  entity_id   INT UNSIGNED NULL,
  details     VARCHAR(1000) NULL,
  ip_address  VARCHAR(45) NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (log_id),
  KEY idx_audit_staff (staff_id),
  KEY idx_audit_action (action),
  CONSTRAINT fk_audit_staff FOREIGN KEY (staff_id) REFERENCES staff(staff_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- view: totals, paid and balance per case ----------
CREATE OR REPLACE VIEW v_payment_summary AS
SELECT c.case_id,
       c.branch_id,
       c.status,
       COALESCE(sv.services_total, 0)                                        AS services_total,
       c.package_price + COALESCE(sv.services_total, 0)                      AS total_cost,
       COALESCE(pp.total_paid, 0)                                            AS total_paid,
       c.package_price + COALESCE(sv.services_total, 0) - COALESCE(pp.total_paid, 0) AS balance,
       CASE
         WHEN COALESCE(pp.total_paid, 0) <= 0 THEN 'Unpaid'
         WHEN COALESCE(pp.total_paid, 0) < c.package_price + COALESCE(sv.services_total, 0) THEN 'Partially Paid'
         WHEN COALESCE(pp.total_paid, 0) = c.package_price + COALESCE(sv.services_total, 0) THEN 'Fully Paid'
         ELSE 'Overpaid'
       END AS payment_status
FROM funeral_cases c
LEFT JOIN (SELECT case_id, SUM(quantity * agreed_price) AS services_total FROM case_services GROUP BY case_id) sv ON sv.case_id = c.case_id
LEFT JOIN (SELECT case_id, SUM(amount) AS total_paid FROM payments WHERE status = 'Valid' GROUP BY case_id) pp ON pp.case_id = c.case_id;

-- ============================================================================
-- Starter data
-- ============================================================================
INSERT INTO branches (branch_name, address) VALUES
  ('Main Branch',   'Inabanga, Bohol'),
  ('Getafe Branch', 'Getafe, Bohol');

-- Administrator account: michael123 / bruce1234  (bcrypt hash, no forced password change)
INSERT INTO staff (branch_id, full_name, username, password_hash, role, is_active, must_change_password)
VALUES (NULL, 'Michael', 'michael123', '$2y$10$K24Iv.7cA39WFcpuq/lqbuDQ0FK7lG9pRO8p3nXrGW3W7eFNrNXp.', 'admin', 1, 0);

-- Placeholder catalog (edit prices under Funeral Packages / Funeral Services)
INSERT INTO funeral_packages (package_name, description, price) VALUES
  ('Basic Package',    'Placeholder: basic casket, embalming and hearse service.',                 0.00),
  ('Standard Package', 'Placeholder: standard casket, embalming, wake setup and hearse service.',  0.00),
  ('Premium Package',  'Placeholder: premium casket, embalming, full wake setup, hearse and flowers.', 0.00);

INSERT INTO funeral_services (service_name, description, standard_price) VALUES
  ('Embalming',                 'Placeholder price - update as needed.', 0.00),
  ('Hearse Service',            'Placeholder price - update as needed.', 0.00),
  ('Wake Tent and Chairs',      'Placeholder price - update as needed.', 0.00),
  ('Flower Arrangement',        'Placeholder price - update as needed.', 0.00),
  ('Cremation',                 'Placeholder price - update as needed.', 0.00),
  ('Additional Wake Day',       'Placeholder price - update as needed.', 0.00);

INSERT INTO audit_logs (staff_id, action, entity, entity_id, details)
SELECT staff_id, 'admin_first_setup', 'staff', staff_id, 'michael123 (imported administrator)' FROM staff WHERE username = 'michael123';
