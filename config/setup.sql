-- ============================================================
-- Chore Assignment Board - Database Setup
-- ============================================================

CREATE DATABASE IF NOT EXISTS chore_board CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE chore_board;

-- Members (household members)
CREATE TABLE IF NOT EXISTS members (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    avatar_color VARCHAR(20)  NOT NULL DEFAULT '#6C63FF',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Chore categories
CREATE TABLE IF NOT EXISTS categories (
    id    INT AUTO_INCREMENT PRIMARY KEY,
    name  VARCHAR(100) NOT NULL,
    icon  VARCHAR(50)  NOT NULL DEFAULT '🧹'
);

-- Chores
CREATE TABLE IF NOT EXISTS chores (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(150) NOT NULL,
    description TEXT,
    category_id INT,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Assignments (chore assigned to a member on a day)
CREATE TABLE IF NOT EXISTS assignments (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    chore_id    INT NOT NULL,
    member_id   INT NOT NULL,
    assigned_date DATE NOT NULL,
    status      ENUM('pending','done','skipped') DEFAULT 'pending',
    notes       TEXT,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (chore_id)  REFERENCES chores(id)  ON DELETE CASCADE,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE
);

-- ============================================================
-- Seed Data
-- ============================================================

INSERT INTO categories (name, icon) VALUES
('Kitchen',  '🍳'),
('Bathroom', '🚿'),
('Living Room', '🛋️'),
('Bedroom',  '🛏️'),
('Outdoor',  '🌿'),
('Laundry',  '👕'),
('General',  '🧹');

INSERT INTO members (name, avatar_color) VALUES
('Alex',   '#6C63FF'),
('Jamie',  '#FF6584'),
('Chris',  '#43C6AC'),
('Jordan', '#F9A826');

INSERT INTO chores (title, description, category_id) VALUES
('Wash the dishes',       'Clean all dishes, pots, and pans after meals.',    1),
('Mop the kitchen floor', 'Mop and dry the kitchen floor.',                   1),
('Clean the toilet',      'Scrub toilet bowl, wipe seat and tank.',           2),
('Wipe bathroom sink',    'Clean sink, mirror, and countertop.',               2),
('Vacuum living room',    'Vacuum carpet and under the sofa.',                 3),
('Wipe dining table',     'Clean dining table surface after every meal.',     3),
('Make the bed',          'Straighten sheets, fluff pillows.',                4),
('Take out the trash',    'Empty all trash bins and replace liners.',         7),
('Do the laundry',        'Wash, dry, and fold clothes.',                     6),
('Water the plants',      'Water indoor and outdoor plants.',                 5);

INSERT INTO assignments (chore_id, member_id, assigned_date, status) VALUES
(1, 1, CURDATE(), 'done'),
(2, 2, CURDATE(), 'pending'),
(3, 3, CURDATE(), 'pending'),
(4, 4, CURDATE(), 'skipped'),
(5, 1, CURDATE(), 'pending'),
(6, 2, CURDATE(), 'done'),
(7, 3, CURDATE(), 'pending'),
(8, 4, CURDATE(), 'pending'),
(9, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'pending'),
(10,2, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'pending');
