-- ====================================================
-- WasteNot Database Structure
-- File: database.sql
-- For: AAPP012-4-2-RWDD Group Assignment
-- Project: Sustainable Campus Challenge Web Application
-- 
-- ANISHA RATHNAVEL (TP084052)
-- ====================================================

CREATE DATABASE IF NOT EXISTS wastenot_db;
USE wastenot_db;


-- Table 1: users 
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(50) DEFAULT 'Student',
    created_at DATE DEFAULT (CURRENT_DATE),
    certification_level VARCHAR(50) DEFAULT 'None',
    total_credits INT DEFAULT 0,
    -- NEW COLUMNS FOR BYO SYSTEM
    byo_total_avoided INT DEFAULT 0,
    byo_total_credits INT DEFAULT 0,
    qr_code_path VARCHAR(255),
    last_byo_scan DATE,
    INDEX idx_role (role),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table 2: plastic_alternative (For eco-friendly alternatives catalog)
CREATE TABLE plastic_alternative (
    alt_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    description TEXT,
    link_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table 3: challenge (Sustainability challenges)
CREATE TABLE challenge (
    challenge_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    goal_items INT NOT NULL,
    created_by INT,
    current_participants INT DEFAULT 0,
    items_reduced INT DEFAULT 0,
    status ENUM('upcoming', 'active', 'completed') DEFAULT 'upcoming',
    reward_credits INT DEFAULT 100,
    FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_dates (start_date, end_date),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table 4: plastic_item (Plastic usage logging)
CREATE TABLE plastic_item (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    item_type VARCHAR(50) NOT NULL,
    item_count INT NOT NULL CHECK (item_count > 0),
    user_id INT,
    challenge_id INT,
    logged_at DATE NOT NULL,
    co2_saved DECIMAL(10,2) DEFAULT 0.00,
    credits_earned INT DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (challenge_id) REFERENCES challenge(challenge_id) ON DELETE SET NULL,
    INDEX idx_user_date (user_id, logged_at),
    INDEX idx_challenge (challenge_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table 5: certificate (Achievement certificates)
CREATE TABLE certificate (
    certificate_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    level VARCHAR(50) NOT NULL,
    issued_date DATE NOT NULL,
    total_items_saved INT NOT NULL,
    certificate_code VARCHAR(50) UNIQUE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_level (level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table 6: user_activity_log (User activity tracking)
CREATE TABLE user_activity_log (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    activity_type VARCHAR(50) NOT NULL,
    details TEXT,
    activity_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    credit_change INT DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_user_time (user_id, activity_time),
    INDEX idx_activity_type (activity_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table 7: community_zone (Campus zones for heatmap)
CREATE TABLE community_zone (
    zone_id INT AUTO_INCREMENT PRIMARY KEY,
    zone_name VARCHAR(100) NOT NULL,
    location VARCHAR(150) NOT NULL,
    activity_score INT DEFAULT 0,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_location (location)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table 8: Report
CREATE TABLE report (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    generated_by INT,
    report_period_start DATE NOT NULL,
    report_period_end DATE NOT NULL,
    format VARCHAR(50) NOT NULL,
    insights TEXT,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    file_path VARCHAR(255),
    FOREIGN KEY (generated_by) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_period (report_period_start, report_period_end),
    INDEX idx_generated_by (generated_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table 9: Credits
CREATE TABLE credit_earnings (
    earning_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    activity_type VARCHAR(50) NOT NULL,
    credit_amount INT NOT NULL,
    details TEXT,
    earned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_user_earning (user_id, earned_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table 10: Credit redemption
CREATE TABLE credit_redemptions (
    redemption_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    item VARCHAR(100) NOT NULL,
    credit_amount INT NOT NULL,
    redeemed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'completed', 'cancelled') DEFAULT 'completed',
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_user_redemption (user_id, redeemed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table 11: Plastic alternative
CREATE TABLE plastic_alternatives (
    product_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    category VARCHAR(100) NOT NULL,
    description TEXT,
    original_plastic_item VARCHAR(255),
    sustainability_rating INT CHECK (sustainability_rating BETWEEN 1 AND 5),
    price DECIMAL(10,2),
    image_url VARCHAR(500),
    purchase_link VARCHAR(500),
    carbon_footprint_saved DECIMAL(5,2), -- kg of CO2 saved
    plastic_waste_saved DECIMAL(5,2), -- kg of plastic waste prevented
    added_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_featured BOOLEAN DEFAULT FALSE
);

-- Table 12: Plastic alternative categories
CREATE TABLE product_categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL,
    category_description TEXT,
    icon_class VARCHAR(50)
);

-- Table 13: PASSWORD RESET TOKENS TABLE
CREATE TABLE password_reset_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(255) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- ====================================================
-- NEW TABLES FOR BYO CREDIT SYSTEM
-- ====================================================

-- Table 14: Vendors (Campus vendors participating in BYO program)
CREATE TABLE vendors (
    vendor_id INT AUTO_INCREMENT PRIMARY KEY,
    vendor_name VARCHAR(100) NOT NULL,
    location VARCHAR(200),
    vendor_code VARCHAR(20) UNIQUE,
    contact_person VARCHAR(100),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table 15: BYO Transactions (Core of the BYO credit system)
CREATE TABLE byo_transactions (
    transaction_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    vendor_id INT,
    container_type ENUM('cup', 'food_container', 'bottle', 'bag', 'other') NOT NULL,
    plastic_items_avoided INT DEFAULT 1,
    credit_amount INT DEFAULT 15,
    discount_applied DECIMAL(5,2) DEFAULT 0.50,
    transaction_time DATETIME DEFAULT CURRENT_TIMESTAMP,
    verified_by_vendor BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (vendor_id) REFERENCES vendors(vendor_id) ON DELETE SET NULL,
    INDEX idx_byo_user_date (user_id, transaction_time),
    INDEX idx_byo_vendor_date (vendor_id, transaction_time),
    INDEX idx_byo_container (container_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table 16: Campus Rewards (APU-specific perks)
CREATE TABLE campus_rewards (
    reward_id INT AUTO_INCREMENT PRIMARY KEY,
    reward_name VARCHAR(100) NOT NULL,
    reward_type ENUM('printing_credit', 'bookstore_discount', 'cafeteria_priority', 
                     'parking_discount', 'event_access', 'other') DEFAULT 'other',
    credit_cost INT NOT NULL,
    description TEXT,
    redemption_location VARCHAR(200),
    is_available BOOLEAN DEFAULT TRUE,
    redemption_code_prefix VARCHAR(10) DEFAULT 'APU',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_campus_rewards_cost (credit_cost),
    INDEX idx_campus_rewards_type (reward_type, is_available)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table 17: User QR Codes (For BYO scanning)
CREATE TABLE user_qr_codes (
    qr_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    qr_value VARCHAR(100) UNIQUE,
    qr_path VARCHAR(255),
    generated_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_used DATE,
    is_active BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_user_qr_active (user_id, is_active),
    INDEX idx_qr_value (qr_value)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ====================================================
-- SAMPLE DATA
-- ====================================================

-- Insert demo users (Password for all: 123456)
INSERT INTO users (name, email, password_hash, role, total_credits, certification_level) VALUES
('John Student', 'student@wastenot.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Student', 350, 'Silver'),
('Admin User', 'admin@wastenot.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 1000, 'Platinum'),
('Challenge Manager', 'manager@wastenot.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Challenge Manager', 500, 'Gold'),
('System Analyst', 'analyst@wastenot.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Analyst', 300, 'Silver'),
('Moderator', 'moderator@wastenot.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Moderator', 200, 'Bronze');

-- Sample plastic alternatives
INSERT INTO plastic_alternative (name, category, description, link_url) VALUES
('Stainless Steel Water Bottle', 'Bottles', 'Reusable bottle that keeps drinks hot/cold for hours', 'https://example.com/bottles'),
('Bamboo Toothbrush', 'Personal Care', 'Biodegradable alternative to plastic toothbrushes', 'https://example.com/toothbrush'),
('Beeswax Food Wraps', 'Food Storage', 'Reusable and washable alternative to plastic wrap', 'https://example.com/wraps'),
('Metal Straw Set', 'Drinkware', 'Stainless steel straws with cleaning brush', 'https://example.com/straws'),
('Cotton Tote Bag', 'Bags', 'Reusable shopping bag made from organic cotton', 'https://example.com/tote'),
('Glass Food Containers', 'Food Storage', 'Microwave-safe containers with silicone lids', 'https://example.com/containers');

-- Sample challenges
INSERT INTO challenge (title, description, start_date, end_date, goal_items, created_by, status, current_participants, items_reduced) VALUES
('Plastic-Free Week', 'Avoid single-use plastics for 7 consecutive days', '2025-03-01', '2025-03-07', 1000, 3, 'active', 45, 780),
('Zero Bottle Challenge', 'Use only reusable water bottles for 3 weeks', '2025-03-10', '2025-03-31', 5000, 3, 'upcoming', 12, 0),
('Campus Cleanup Drive', 'Collect and properly dispose of plastic waste on campus', '2025-02-15', '2025-02-28', 2000, 3, 'completed', 78, 2150),
('BYO Container Month', 'Bring your own containers to campus eateries', '2025-03-01', '2025-03-31', 3000, 3, 'active', 32, 1200);

-- Sample community zones for heatmap
INSERT INTO community_zone (zone_name, location, activity_score) VALUES
('Main Cafeteria', 'Block A, Ground Floor', 890),
('University Library', 'Block B, Level 2', 450),
('Sports Complex', 'Block C, Gym Area', 320),
('Student Lounge', 'Block D, Level 1', 670),
('Lecture Halls', 'Academic Block, Various Rooms', 550),
('Computer Lab', 'ICT Building, Level 3', 410);

-- Sample plastic items (for testing)
INSERT INTO plastic_item (item_type, item_count, user_id, challenge_id, logged_at, co2_saved, credits_earned) VALUES
('Plastic Bottle', 2, 1, 1, '2025-02-28', 0.40, 20),
('Plastic Bag', 1, 1, 1, '2025-02-27', 0.20, 10),
('Straw', 3, 1, NULL, '2025-02-26', 0.06, 30),
('Food Container', 1, 1, 3, '2025-02-25', 0.25, 10),
('Coffee Cup', 2, 1, 1, '2025-02-24', 0.30, 20);

-- Sample certificates
INSERT INTO certificate (user_id, level, issued_date, total_items_saved, certificate_code) VALUES
(1, 'Bronze', '2025-02-15', 25, 'WN-BR-20250215-001'),
(1, 'Silver', '2025-02-28', 50, 'WN-SL-20250228-001');

-- Sample activity logs
INSERT INTO user_activity_log (user_id, activity_type, details, credit_change) VALUES
(1, 'Account Created', 'Registered new account', 0),
(1, 'Plastic Logged', 'Logged 2 plastic bottles', 20),
(1, 'Challenge Joined', 'Joined Plastic-Free Week challenge', 0),
(1, 'Certificate Earned', 'Earned Bronze certificate', 0),
(1, 'Credit Redeemed', 'Redeemed 50 credits for tote bag', -50);

-- Sample credit earnings
INSERT INTO credit_earnings (user_id, activity_type, credit_amount, details) VALUES
(1, 'Plastic Logged', 20, 'Logged 2 plastic bottles'),
(1, 'Plastic Logged', 10, 'Logged 1 plastic bag'),
(1, 'Daily Login', 5, '7-day login streak'),
(1, 'Challenge Bonus', 50, 'Completed Plastic-Free Week');

-- Sample credit redemptions
INSERT INTO credit_redemptions (user_id, item, credit_amount) VALUES
(1, 'Eco-friendly Tote Bag', 50),
(1, 'Digital Certificate Frame', 30);

-- Insert sample categories
INSERT INTO product_categories (category_name, category_description, icon_class) VALUES
('Kitchen & Dining', 'Sustainable alternatives for kitchen and dining items', 'fas fa-utensils'),
('Personal Care', 'Eco-friendly personal hygiene products', 'fas fa-user'),
('Shopping & Storage', 'Reusable bags and storage solutions', 'fas fa-shopping-bag'),
('Office & School', 'Sustainable office and school supplies', 'fas fa-briefcase'),
('Food & Beverage', 'Reusable food and drink containers', 'fas fa-coffee'),
('Cleaning', 'Eco-friendly cleaning products', 'fas fa-broom');

-- Insert sample products
INSERT INTO plastic_alternatives (name, category, description, original_plastic_item, sustainability_rating, price, carbon_footprint_saved, plastic_waste_saved, is_featured) VALUES
('Bamboo Toothbrush', 'Personal Care', 'Biodegradable bamboo handle with nylon-4 bristles', 'Plastic Toothbrush', 5, 4.99, 0.15, 0.05, 1),
('Stainless Steel Water Bottle', 'Food & Beverage', 'Double-walled insulated bottle, BPA-free', 'Plastic Water Bottle', 5, 24.99, 1.2, 0.5, 1),
('Reusable Grocery Bags', 'Shopping & Storage', 'Set of 3 cotton reusable shopping bags', 'Plastic Shopping Bags', 4, 12.99, 0.8, 0.3, 1),
('Glass Food Containers', 'Kitchen & Dining', 'Set of 5 borosilicate glass containers with lids', 'Plastic Food Containers', 5, 29.99, 2.1, 0.8, 0),
('Beeswax Food Wraps', 'Kitchen & Dining', 'Reusable food wraps made from organic cotton and beeswax', 'Plastic Wrap', 4, 14.99, 0.4, 0.2, 0),
('Metal Straw Set', 'Food & Beverage', 'Set of 4 stainless steel straws with cleaning brush', 'Plastic Straws', 4, 9.99, 0.1, 0.03, 1);

-- Update with local image filenames
UPDATE plastic_alternatives 
SET image_url = 'bamboo_toothbrush.jpg'
WHERE name LIKE '%Bamboo Toothbrush%';

UPDATE plastic_alternatives 
SET image_url = 'beeswax_wraps.jpg'
WHERE name LIKE '%Beeswax Food Wraps%';

UPDATE plastic_alternatives 
SET image_url = 'glass_containers.jpg'
WHERE name LIKE '%Glass Food Containers%';

UPDATE plastic_alternatives 
SET image_url = 'metal_straws.jpg'
WHERE name LIKE '%Metal Straw Set%';

UPDATE plastic_alternatives 
SET image_url = 'reusable_bags.jpg'
WHERE name LIKE '%Reusable Grocery Bags%';

UPDATE plastic_alternatives 
SET image_url = 'steel_bottle.jpg'
WHERE name LIKE '%Stainless Steel Water Bottle%';

-- Add purchase links to your products
UPDATE plastic_alternatives 
SET purchase_link = 'https://www.amazon.com/s?k=bamboo+toothbrush'
WHERE name = 'Bamboo Toothbrush';

UPDATE plastic_alternatives 
SET purchase_link = 'https://www.amazon.com/s?k=beeswax+food+wraps'
WHERE name = 'Beeswax Food Wraps';

UPDATE plastic_alternatives 
SET purchase_link = 'https://www.amazon.com/s?k=glass+food+containers'
WHERE name = 'Glass Food Containers';

UPDATE plastic_alternatives 
SET purchase_link = 'https://www.amazon.com/s?k=metal+straw+set'
WHERE name = 'Metal Straw Set';

UPDATE plastic_alternatives 
SET purchase_link = 'https://www.amazon.com/s?k=reusable+grocery+bags'
WHERE name = 'Reusable Grocery Bags';

UPDATE plastic_alternatives 
SET purchase_link = 'https://www.amazon.com/s?k=stainless+steel+water+bottle'
WHERE name = 'Stainless Steel Water Bottle';

-- ====================================================
-- SAMPLE DATA FOR BYO SYSTEM
-- ====================================================

-- Insert sample vendors (APU campus locations)
INSERT INTO vendors (vendor_name, location, vendor_code) VALUES
('APU Main Cafeteria', 'Block A, Ground Floor', 'APU-CAF-001'),
('Library Cafe', 'Block B, Level 1', 'APU-CAF-002'),
('Sports Complex Kiosk', 'Block C, Gym Area', 'APU-KIO-001'),
('Student Lounge Cafe', 'Block D, Level 1', 'APU-CAF-003'),
('ICT Building Cafe', 'ICT Building, Ground Floor', 'APU-CAF-004');

-- Insert sample campus rewards
INSERT INTO campus_rewards (reward_name, reward_type, credit_cost, description, redemption_location) VALUES
('Free Printing (20 pages)', 'printing_credit', 100, '20 pages of free printing at library', 'APU Library Printing Station'),
('Bookstore Discount 15%', 'bookstore_discount', 200, '15% discount on any purchase', 'APU Bookstore Counter'),
('Cafeteria Priority Lane', 'cafeteria_priority', 150, 'Skip the queue during peak hours', 'Main Cafeteria Express Lane'),
('Parking Discount Voucher', 'parking_discount', 120, 'RM5 off parking fees', 'Security Office'),
('Sports Complex Day Pass', 'event_access', 180, 'Free day pass to sports facilities', 'Sports Complex Reception'),
('Library Extended Hours', 'event_access', 80, 'Extended study hours access', 'Library Front Desk');

-- Update existing users with QR paths
UPDATE users 
SET qr_code_path = CONCAT('../assets/qrcodes/', user_id, '.png')
WHERE qr_code_path IS NULL OR qr_code_path = '';

-- Create initial QR codes for existing users
INSERT INTO user_qr_codes (user_id, qr_value, qr_path)
SELECT 
    user_id, 
    CONCAT('BYO-', user_id, '-', DATE_FORMAT(NOW(), '%Y%m%d')),
    CONCAT('../assets/qrcodes/', user_id, '.png')
FROM users;

-- Sample BYO transactions (for testing)
INSERT INTO byo_transactions (user_id, vendor_id, container_type, plastic_items_avoided, credit_amount, discount_applied) VALUES
(1, 1, 'cup', 1, 15, 0.50),
(1, 2, 'bottle', 1, 15, 0.50),
(1, 1, 'food_container', 2, 15, 0.50),
(1, 3, 'bag', 1, 15, 0.50);

-- Update user BYO stats based on transactions
UPDATE users u
SET 
    byo_total_avoided = (SELECT COALESCE(SUM(plastic_items_avoided), 0) FROM byo_transactions WHERE user_id = u.user_id),
    byo_total_credits = (SELECT COALESCE(SUM(credit_amount), 0) FROM byo_transactions WHERE user_id = u.user_id),
    last_byo_scan = (SELECT MAX(DATE(transaction_time)) FROM byo_transactions WHERE user_id = u.user_id)
WHERE user_id IN (SELECT DISTINCT user_id FROM byo_transactions);

-- ====================================================
-- VIEWS
-- ====================================================

-- View for dashboard statistics
CREATE VIEW user_dashboard_stats AS
SELECT 
    u.user_id,
    u.name,
    u.email,
    u.role,
    u.certification_level,
    u.total_credits,
    u.byo_total_avoided,
    u.byo_total_credits,
    COALESCE(SUM(pi.item_count), 0) as total_items_logged,
    COUNT(DISTINCT pi.challenge_id) as challenges_participated,
    COUNT(DISTINCT c.certificate_id) as certificates_earned,
    COALESCE(SUM(pi.co2_saved), 0.00) as total_co2_saved
FROM users u
LEFT JOIN plastic_item pi ON u.user_id = pi.user_id
LEFT JOIN certificate c ON u.user_id = c.user_id
GROUP BY u.user_id;

-- View for challenge progress
CREATE VIEW challenge_progress AS
SELECT 
    c.challenge_id,
    c.title,
    c.description,
    c.start_date,
    c.end_date,
    c.goal_items,
    c.items_reduced,
    c.current_participants,
    c.status,
    ROUND((c.items_reduced * 100.0 / c.goal_items), 1) as completion_percentage,
    DATEDIFF(c.end_date, CURDATE()) as days_remaining
FROM challenge c;

-- View for BYO user statistics
CREATE VIEW byo_user_stats AS
SELECT 
    u.user_id,
    u.name,
    u.email,
    u.total_credits,
    u.byo_total_credits,
    u.byo_total_avoided,
    COALESCE(COUNT(DISTINCT DATE(t.transaction_time)), 0) as byo_scan_days,
    COALESCE(COUNT(t.transaction_id), 0) as total_byo_scans,
    COALESCE(SUM(t.credit_amount), 0) as total_byo_credits_earned,
    COALESCE(SUM(t.plastic_items_avoided), 0) as total_plastic_avoided,
    u.qr_code_path,
    u.last_byo_scan
FROM users u
LEFT JOIN byo_transactions t ON u.user_id = t.user_id
GROUP BY u.user_id;

-- View for vendor statistics
CREATE VIEW vendor_stats AS
SELECT 
    v.vendor_id,
    v.vendor_name,
    v.location,
    COUNT(t.transaction_id) as total_transactions,
    COUNT(DISTINCT t.user_id) as unique_users,
    COALESCE(SUM(t.plastic_items_avoided), 0) as plastic_avoided,
    COALESCE(SUM(t.discount_applied), 0) as total_discounts,
    MAX(t.transaction_time) as last_transaction
FROM vendors v
LEFT JOIN byo_transactions t ON v.vendor_id = t.vendor_id
WHERE v.is_active = TRUE
GROUP BY v.vendor_id;

-- View for daily BYO campus impact
CREATE VIEW campus_byo_impact AS
SELECT 
    DATE(transaction_time) as date,
    COUNT(DISTINCT user_id) as active_users,
    COUNT(*) as total_transactions,
    SUM(plastic_items_avoided) as plastic_avoided,
    SUM(credit_amount) as credits_awarded,
    SUM(discount_applied) as discounts_given
FROM byo_transactions
GROUP BY DATE(transaction_time)
ORDER BY date DESC;

-- ====================================================
-- INDEXES
-- ====================================================

-- Index for password reset tokens lookup
CREATE INDEX idx_token ON password_reset_tokens(token);
CREATE INDEX idx_user_id ON password_reset_tokens(user_id);

-- Index for plastic alternatives search
CREATE INDEX idx_category ON plastic_alternatives(category);
CREATE INDEX idx_sustainability ON plastic_alternatives(sustainability_rating DESC);
CREATE INDEX idx_featured ON plastic_alternatives(is_featured);

-- Index for users BYO stats performance
CREATE INDEX idx_user_byo_stats ON users(byo_total_avoided DESC, byo_total_credits DESC);

-- ====================================================
-- STORED PROCEDURES (Optional - can be removed if causing issues)
-- ====================================================

DELIMITER $$

-- Procedure to log plastic and update credits automatically
CREATE PROCEDURE LogPlasticItem(
    IN p_user_id INT,
    IN p_item_type VARCHAR(50),
    IN p_item_count INT,
    IN p_challenge_id INT
)
BEGIN
    DECLARE v_co2_saved DECIMAL(10,2);
    DECLARE v_credits_earned INT;
    
    -- Calculate CO2 saved (approx 0.2kg per item)
    SET v_co2_saved = p_item_count * 0.2;
    
    -- Calculate credits earned (10 credits per item)
    SET v_credits_earned = p_item_count * 10;
    
    -- Insert plastic item
    INSERT INTO plastic_item (item_type, item_count, user_id, challenge_id, logged_at, co2_saved, credits_earned)
    VALUES (p_item_type, p_item_count, p_user_id, p_challenge_id, CURDATE(), v_co2_saved, v_credits_earned);
    
    -- Update user's total credits
    UPDATE users 
    SET total_credits = total_credits + v_credits_earned 
    WHERE user_id = p_user_id;
    
    -- Log the activity
    INSERT INTO user_activity_log (user_id, activity_type, details, credit_change)
    VALUES (p_user_id, 'Plastic Logged', 
            CONCAT('Logged ', p_item_count, ' ', p_item_type, '(s)'),
            v_credits_earned);
            
    -- Record credit earning
    INSERT INTO credit_earnings (user_id, activity_type, credit_amount, details)
    VALUES (p_user_id, 'Plastic Logged', v_credits_earned,
            CONCAT('Logged ', p_item_count, ' ', p_item_type, '(s)'));
            
    -- Update challenge progress if applicable
    IF p_challenge_id IS NOT NULL THEN
        UPDATE challenge 
        SET items_reduced = items_reduced + p_item_count
        WHERE challenge_id = p_challenge_id;
    END IF;
END$$

DELIMITER ;

-- CHALLENGE MANAGER
-- Just add the missing duration column
ALTER TABLE challenge ADD COLUMN IF NOT EXISTS duration INT AFTER end_date;

-- Add other missing columns if needed
ALTER TABLE challenge ADD COLUMN IF NOT EXISTS reward_type VARCHAR(50) AFTER duration;
ALTER TABLE challenge ADD COLUMN IF NOT EXISTS reward_value INT AFTER reward_type;
ALTER TABLE challenge ADD COLUMN IF NOT EXISTS status VARCHAR(20) DEFAULT 'draft' AFTER reward_value;
ALTER TABLE challenge ADD COLUMN IF NOT EXISTS created_by INT AFTER status;
ALTER TABLE challenge ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER created_by;

-- Update existing records
UPDATE challenge SET duration = 30 WHERE duration IS NULL;
UPDATE challenge SET reward_type = 'Credits' WHERE reward_type IS NULL;
UPDATE challenge SET reward_value = 100 WHERE reward_value IS NULL;
UPDATE challenge SET status = 'active' WHERE status IS NULL;
UPDATE challenge SET created_by = 1 WHERE created_by IS NULL;

--MODERATOR
-- 1. USERS TABLE (if not exists)
CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    role ENUM('User', 'Moderator', 'Admin') DEFAULT 'User',
    status ENUM('active', 'suspended', 'banned') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. ZONES/CATEGORIES TABLE
CREATE TABLE IF NOT EXISTS zones (
    zone_id INT AUTO_INCREMENT PRIMARY KEY,
    zone_name VARCHAR(100) NOT NULL,
    location VARCHAR(200),
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. POSTS TABLE
CREATE TABLE IF NOT EXISTS posts (
    post_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    zone_id INT,
    content TEXT NOT NULL,
    status ENUM('active', 'flagged', 'removed', 'archived') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (zone_id) REFERENCES zones(zone_id) ON DELETE SET NULL
);

-- 4. USER REPORTS TABLE
CREATE TABLE IF NOT EXISTS user_reports (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    reporter_id INT,
    reported_user_id INT,
    post_id INT NULL,
    reason TEXT NOT NULL,
    status ENUM('pending', 'reviewed', 'resolved', 'dismissed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL,
    FOREIGN KEY (reporter_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (reported_user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (post_id) REFERENCES posts(post_id) ON DELETE CASCADE
);

-- 5. FLAGGED POSTS TABLE
CREATE TABLE IF NOT EXISTS flagged_posts (
    flag_id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT,
    user_id INT,
    reason TEXT,
    status ENUM('pending', 'reviewed', 'approved', 'removed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL,
    FOREIGN KEY (post_id) REFERENCES posts(post_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- 6. SUSPICIOUS ACTIVITIES TABLE
CREATE TABLE IF NOT EXISTS suspicious_activities (
    activity_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    activity_type VARCHAR(100),
    description TEXT,
    severity ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    status ENUM('active', 'investigating', 'resolved', 'false_positive') DEFAULT 'active',
    reported_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    resolved_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- 7. MODERATOR ACTIONS LOG
CREATE TABLE IF NOT EXISTS moderator_actions (
    action_id INT AUTO_INCREMENT PRIMARY KEY,
    moderator_id INT,
    action_type VARCHAR(100),
    target_type ENUM('user', 'post', 'report', 'activity'),
    target_id INT,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (moderator_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- 8. HOT ZONES (can be generated from posts data)
CREATE TABLE IF NOT EXISTS hot_zones (
    zone_id INT,
    activity_score INT DEFAULT 0,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (zone_id),
    FOREIGN KEY (zone_id) REFERENCES zones(zone_id) ON DELETE CASCADE
);

-- 9. INDEXES FOR PERFORMANCE
CREATE INDEX idx_posts_user ON posts(user_id);
CREATE INDEX idx_posts_zone ON posts(zone_id);
CREATE INDEX idx_posts_status ON posts(status);
CREATE INDEX idx_reports_status ON user_reports(status);
CREATE INDEX idx_reports_created ON user_reports(created_at);
CREATE INDEX idx_flagged_status ON flagged_posts(status);
CREATE INDEX idx_activities_status ON suspicious_activities(status);
CREATE INDEX idx_actions_moderator ON moderator_actions(moderator_id);

-- Insert sample users
INSERT INTO users (name, email, role) VALUES
('John Doe', 'john@example.com', 'User'),
('Jane Smith', 'jane@example.com', 'User'),
('Bob Wilson', 'bob@example.com', 'User'),
('Alice Johnson', 'alice@example.com', 'User'),
('Moderator User', 'moderator@wastenot.edu', 'Moderator'),
('Eco Warrior', 'eco@example.com', 'User'),
('Recycle Expert', 'recycle@example.com', 'User'),
('Plastic Free', 'plasticfree@example.com', 'User');

-- Insert zones
INSERT INTO zones (zone_name, location, description) VALUES
('Plastic Recycling', 'Main Forum', 'Discussion about plastic recycling methods and tips'),
('Zero Waste Tips', 'Tips Section', 'Share and learn zero waste lifestyle tips'),
('Community Cleanup', 'Events', 'Organize and discuss community cleanup events'),
('Eco Products', 'Marketplace', 'Review and discuss eco-friendly products'),
('Policy Discussion', 'Debate Zone', 'Discuss environmental policies and legislation'),
('Upcycling Projects', 'DIY Section', 'Share creative upcycling ideas for plastic waste'),
('Ocean Cleanup', 'Marine Conservation', 'Focus on ocean plastic pollution solutions');

-- Insert sample posts
INSERT INTO posts (user_id, zone_id, content) VALUES
(1, 1, 'Has anyone tried recycling #5 plastic? Is it accepted in your area?'),
(2, 2, 'Switched to bamboo toothbrushes and they work great!'),
(3, 3, 'Organizing beach cleanup this Saturday. Volunteers needed!'),
(4, 4, 'These beeswax wraps are amazing for food storage'),
(5, 5, 'New plastic tax legislation is being discussed in Congress'),
(6, 1, 'Most plastic recycling ends up in landfill anyway...'),
(7, 6, 'Turned old plastic bottles into a vertical garden!'),
(8, 7, 'Great Pacific Garbage Patch cleanup efforts are underway');

-- Insert sample reports
INSERT INTO user_reports (reporter_id, reported_user_id, post_id, reason, status) VALUES
(1, 6, 6, 'Spreading misinformation about recycling rates', 'pending'),
(2, 7, NULL, 'User spamming multiple forums with ads', 'pending'),
(3, 8, NULL, 'Aggressive behavior in discussions', 'pending'),
(4, 1, NULL, 'Suspicious account activity', 'reviewed'),
(5, 2, NULL, 'Multiple rule violations', 'resolved');

-- Insert sample flagged posts
INSERT INTO flagged_posts (post_id, user_id, reason, status) VALUES
(6, 6, 'Misinformation about recycling', 'pending'),
(7, 7, 'Contains commercial promotion', 'pending');

-- Insert sample activities
INSERT INTO suspicious_activities (user_id, activity_type, description, severity) VALUES
(6, 'Misinformation', 'Multiple posts with false recycling statistics', 'high'),
(7, 'Spam', 'Posted 10 similar messages in different zones', 'medium'),
(8, 'Aggressive Behavior', 'Personal attacks in 3 different threads', 'high');

-- Calculate hot zones
INSERT INTO hot_zones (zone_id, activity_score)
SELECT zone_id, COUNT(*) * 100 as activity_score
FROM posts 
WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
GROUP BY zone_id
ON DUPLICATE KEY UPDATE 
    activity_score = VALUES(activity_score),
    last_updated = NOW();

-- Insert sample moderator actions
INSERT INTO moderator_actions (moderator_id, action_type, target_type, target_id, description) VALUES
(5, 'post_approval', 'post', 1, 'Approved recycling discussion post'),
(5, 'warning_issued', 'user', 6, 'Issued warning for misinformation'),
(5, 'report_resolved', 'report', 4, 'Reviewed and resolved user report');