-- ១. បង្កើត Database ប្រសិនបើមិនទាន់មាន
CREATE DATABASE IF NOT EXISTS cambodia_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cambodia_db;

-- ២. បង្កើត Table សម្រាប់ផ្ទុកទិន្នន័យប្រជាជន
-- យើងប្រើ VARCHAR និង TINYINT ដើម្បីសន្សំសំចៃទំហំ Disk សម្រាប់ទិន្នន័យ ១៧ លានជួរ
CREATE TABLE IF NOT EXISTS people (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    gender ENUM('Male', 'Female') NOT NULL,
    age TINYINT UNSIGNED NOT NULL, -- TINYINT ស៊ីមេម៉ូរីតិចជាង INT (សមស្របសម្រាប់អាយុ ០-២៥៥)
    province VARCHAR(100) NOT NULL,
    district VARCHAR(100) NOT NULL,
    commune VARCHAR(100) NOT NULL,
    village VARCHAR(100) NOT NULL,
    
    -- ការបង្កើត Index គឺសំខាន់បំផុតសម្រាប់ល្បឿនស្វែងរក (Search Performance)
    -- idx_search_main: ជួយឱ្យស្វែងរកតាមខេត្ត និងភេទបានលឿនបំផុត
    INDEX idx_province (province),
    -- idx_name: ជួយឱ្យស្វែងរកតាមឈ្មោះ (LIKE '...') មានប្រសិទ្ធភាព
    INDEX idx_name (name),
    -- idx_gender_age: សម្រាប់ស្ថិតិក្នុង Dashboard
    INDEX idx_gender_age (gender, age)
) ENGINE=InnoDB;

-- ៣. បង្កើត Table សម្រាប់អ្នកប្រើប្រាស់ (Admin)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('Admin', 'Editor') DEFAULT 'Editor',
    last_login TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ៤. បញ្ចូល Admin គំរូ (Password: admin123)
-- ប្រើ password_hash ក្នុង PHP ដើម្បីសុវត្ថិភាព
INSERT IGNORE INTO users (username, password, role) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin');

-- ៥. កំណត់ល្បឿន MySQL ឱ្យដើរលឿនបំផុតសម្រាប់ទិន្នន័យធំ
SET GLOBAL innodb_flush_log_at_trx_commit = 2;

CREATE TABLE edit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    person_id INT,          -- លេខ ID របស់ប្រជាជនដែលត្រូវកែ
    user_id INT,            -- លេខ ID របស់ Admin ដែលជាអ្នកកែ
    action_type VARCHAR(20), -- 'UPDATE' ឬ 'DELETE'
    old_values TEXT,         -- ទិន្នន័យចាស់
    new_values TEXT,         -- ទិន្នន័យថ្មី
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);