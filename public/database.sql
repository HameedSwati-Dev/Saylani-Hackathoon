-- ============================================
-- SAYLANI MADAD-AI DATABASE
-- Run this in phpMyAdmin or Laragon MySQL
-- ============================================

CREATE DATABASE IF NOT EXISTS saylani_madad_ai
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE saylani_madad_ai;

-- --------------------------------------------
-- 1. SIMULATED NADRA / eCIB TABLE (Demo Data)
-- --------------------------------------------
CREATE TABLE IF NOT EXISTS nadra_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cnic VARCHAR(15) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    monthly_income INT DEFAULT 0,
    has_government_job TINYINT(1) DEFAULT 0,
    has_property TINYINT(1) DEFAULT 0,
    bank_loan_amount INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Demo CNIC Records (2 zaroori + 1 extra)
INSERT INTO nadra_records 
(cnic, full_name, monthly_income, has_government_job, has_property, bank_loan_amount)
VALUES
-- ❌ INELIGIBLE (Government job + Property + Loan)
('42101-1234567-1', 'Ahmed Ali Khan', 85000, 1, 1, 500000),
-- ✅ ELIGIBLE (Low income, no property, no loan)
('42101-7654321-9', 'Muhammad Bilal', 18000, 0, 0, 0),
-- ✅ ELIGIBLE (Extra demo)
('42201-1111111-3', 'Fatima Bibi', 12000, 0, 0, 0)
ON DUPLICATE KEY UPDATE full_name = VALUES(full_name);

-- --------------------------------------------
-- 2. WELFARE APPLICATIONS (Flow 1)
-- --------------------------------------------
CREATE TABLE IF NOT EXISTS welfare_applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    cnic VARCHAR(15) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    category ENUM('Medical Operation','Rozgar Business','Monthly Rashan') NOT NULL,
    problem_text TEXT,
    document_path VARCHAR(255) DEFAULT NULL,
    -- AI Audit Results
    nadra_status ENUM('Eligible','Ineligible','Not Found') DEFAULT 'Not Found',
    nadra_flags TEXT DEFAULT NULL,
    gemini_summary TEXT DEFAULT NULL,
    gemini_flags TEXT DEFAULT NULL,
    mustahiq_score INT DEFAULT 0,
    status ENUM('Pending','Auto-Approved','Rejected','Field Visit','Disbursed') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_cnic (cnic),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- --------------------------------------------
-- 3. STREET RESCUE PINS (Flow 2)
-- --------------------------------------------
CREATE TABLE IF NOT EXISTS rescue_pins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reporter_name VARCHAR(100) DEFAULT 'Anonymous',
    reporter_phone VARCHAR(20) DEFAULT NULL,
    need_type ENUM('Food','Blanket','Medical','Other') DEFAULT 'Food',
    description TEXT,
    photo_path VARCHAR(255) DEFAULT NULL,
    latitude DECIMAL(10, 7) NOT NULL,
    longitude DECIMAL(10, 7) NOT NULL,
    priority INT DEFAULT 1,
    status ENUM('Active','Delivered','Rejected') DEFAULT 'Active',
    ai_verified TINYINT(1) DEFAULT 0,
    ai_note TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_location (latitude, longitude)
) ENGINE=InnoDB;

-- --------------------------------------------
-- 4. SURPLUS FOOD / KAMBAL DONORS (Flow 2 - Tab 3)
-- --------------------------------------------
CREATE TABLE IF NOT EXISTS donor_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donor_name VARCHAR(100) NOT NULL,
    donor_type ENUM('Restaurant','Shadi Hall','Individual','Other') DEFAULT 'Individual',
    item_type ENUM('Biryani','Roti','Kambal','Rashan','Other') DEFAULT 'Other',
    quantity VARCHAR(50) NOT NULL,
    contact_phone VARCHAR(20) DEFAULT NULL,
    latitude DECIMAL(10, 7) NOT NULL,
    longitude DECIMAL(10, 7) NOT NULL,
    status ENUM('Available','Picked Up') DEFAULT 'Available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- --------------------------------------------
-- 5. ACTIVITY LOG (optional audit trail)
-- --------------------------------------------
CREATE TABLE IF NOT EXISTS activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    action VARCHAR(100) NOT NULL,
    ref_table VARCHAR(50) DEFAULT NULL,
    ref_id INT DEFAULT NULL,
    note TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================
-- DONE. Demo CNICs ready for testing:
-- ❌ 42101-1234567-1  (Ineligible - Red Flag)
-- ✅ 42101-7654321-9  (Eligible - Green)
-- ✅ 42201-1111111-3  (Eligible - Green)
-- ============================================
