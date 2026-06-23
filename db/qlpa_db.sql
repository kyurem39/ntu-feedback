CREATE DATABASE IF NOT EXISTS qlpa;
USE qlpa;

-- 1. MASTER DATA
CREATE TABLE roles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) NOT NULL UNIQUE,
  name VARCHAR(100)
);

CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(100) NOT NULL UNIQUE,
  name VARCHAR(150),
  description VARCHAR(255)
);

CREATE TABLE priorities (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) NOT NULL UNIQUE,
  name VARCHAR(100)
);

CREATE TABLE statuses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(100) NOT NULL UNIQUE,
  name VARCHAR(150)
);

-- 2. USERS
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) UNIQUE,
  username VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  email VARCHAR(150) UNIQUE,
  avatar VARCHAR(255) DEFAULT 'assets/uploads/avatar/default.png',
  role_id INT NOT NULL,
  is_locked TINYINT(1) NOT NULL DEFAULT 0,
  reset_token VARCHAR(255) DEFAULT NULL,
  reset_expiry DATETIME DEFAULT NULL,
  receive_email TINYINT(1) DEFAULT 1,
  hide_history TINYINT(1) DEFAULT 0,
  FOREIGN KEY (role_id) REFERENCES roles(id) 
);

-- 3. REPORTS
CREATE TABLE reports (
  id INT AUTO_INCREMENT PRIMARY KEY,
  report_code VARCHAR(50) UNIQUE,
  user_id INT,
  category_id INT,
  priority_id INT,
  current_status_id INT,
  title VARCHAR(255) NOT NULL,
  content TEXT NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
  FOREIGN KEY (priority_id) REFERENCES priorities(id) ON DELETE SET NULL,
  FOREIGN KEY (current_status_id) REFERENCES statuses(id) ON DELETE SET NULL
);

-- 4. REPORT STATUS (Lịch sử)
CREATE TABLE report_status (
  id INT AUTO_INCREMENT PRIMARY KEY,
  report_id INT NOT NULL,
  status_id INT,
  changed_by INT,
  note VARCHAR(500),
  changed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
  FOREIGN KEY (status_id) REFERENCES statuses(id) ON DELETE SET NULL,
  FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL
);

-- 5. COMMENTS
CREATE TABLE comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  report_id INT NOT NULL,
  author_id INT,
  comment TEXT NOT NULL,
  is_internal TINYINT(1) NOT NULL DEFAULT 0,
  is_reply TINYINT(1) NOT NULL DEFAULT 0,
  parent_comment_id INT DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
  FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (parent_comment_id) REFERENCES comments(id) ON DELETE CASCADE
);

-- 6. ATTACHMENTS (File đính kèm)
CREATE TABLE report_attachments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  report_id INT NOT NULL,
  uploaded_by INT,
  file_path VARCHAR(500) NOT NULL,
  file_type VARCHAR(100),
  file_size BIGINT,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
  FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE comment_attachments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  comment_id INT NOT NULL,
  uploaded_by INT,
  file_path VARCHAR(500) NOT NULL,
  file_type VARCHAR(100),
  file_size BIGINT,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (comment_id) REFERENCES comments(id) ON DELETE CASCADE,
  FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
);

-- 7. ASSIGNMENTS (Phân công)
CREATE TABLE assignments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  report_id INT NOT NULL,
  assigned_to INT NOT NULL,
  assigned_by INT,
  assigned_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
  FOREIGN KEY (assigned_to) REFERENCES users(id),
  FOREIGN KEY (assigned_by) REFERENCES users(id)
);

-- 8. NOTIFICATIONS
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type VARCHAR(50) NOT NULL,
    report_id INT,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE SET NULL
);

-- 9. LOGIN TOKENS
CREATE TABLE IF NOT EXISTS login_tokens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token CHAR(128) NOT NULL,
  expiry DATETIME NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =====================================
-- INSERT DỮ LIỆU MẪU
-- =====================================

-- roles
INSERT INTO roles (code, name) VALUES
('student', 'Sinh viên'),
('teacher', 'Giảng viên'),
('staff', 'Cán bộ'),
('admin', 'Quản trị viên');

-- categories
INSERT INTO categories (code, name) VALUES
('facility', 'Cơ sở vật chất'),
('behavior', 'Hành vi - Kỷ luật'),
('academic', 'Học vụ'),
('welfare',  'An sinh - Hỗ trợ'),
('other',    'Khác');

-- priorities
INSERT INTO priorities (code, name) VALUES
('high',   'Cao'),
('normal', 'Trung bình'),
('low',    'Thấp');

-- statuses
INSERT INTO statuses (code, name) VALUES
('new',          'Mới tạo'),
('acknowledged', 'Đã tiếp nhận'),
('in_progress',  'Đang xử lý'),
('resolved',     'Đã giải quyết'),
('rejected',     'Từ chối');

-- users (thay PASSWORD_HASH_EXAMPLE bằng hash thật)
INSERT INTO users (code, username, password_hash, email, role_id, is_locked) VALUES
('SV001', 'sv1', 'PASSWORD_HASH_EXAMPLE', 'sv1@ntu.edu.vn', (SELECT id FROM roles WHERE code='student'), 0),
('SV002', 'sv2', 'PASSWORD_HASH_EXAMPLE', 'sv2@ntu.edu.vn', (SELECT id FROM roles WHERE code='student'), 0),
('GV001', 'gv1', 'PASSWORD_HASH_EXAMPLE', 'gv1@ntu.edu.vn', (SELECT id FROM roles WHERE code='teacher'), 0),
('CB001', 'cb1', 'PASSWORD_HASH_EXAMPLE', 'cb1@ntu.edu.vn', (SELECT id FROM roles WHERE code='staff'), 0),
('AD001', 'admin', 'PASSWORD_HASH_EXAMPLE', 'admin@ntu.edu.vn', (SELECT id FROM roles WHERE code='admin'), 0);

-- reports
INSERT INTO reports (report_code, user_id, category_id, priority_id, current_status_id, title, content)
VALUES
('RP001',
 (SELECT id FROM users WHERE username='sv1'),
 (SELECT id FROM categories WHERE code='facility'),
 (SELECT id FROM priorities WHERE code='normal'),
 (SELECT id FROM statuses WHERE code='new'),
 'Đèn hành lang bị hỏng',
 'Đèn hành lang tầng 2 bị chập điện, gây nguy hiểm.'
),
('RP002',
 (SELECT id FROM users WHERE username='sv2'),
 (SELECT id FROM categories WHERE code='academic'),
 (SELECT id FROM priorities WHERE code='high'),
 (SELECT id FROM statuses WHERE code='in_progress'),
 'Lịch học bị trùng',
 'Tuần này lịch học bị trùng 2 môn vào cùng một buổi.'
),
('RP003',
 (SELECT id FROM users WHERE username='sv1'),
 (SELECT id FROM categories WHERE code='welfare'),
 (SELECT id FROM priorities WHERE code='low'),
 (SELECT id FROM statuses WHERE code='resolved'),
 'Mất wifi ký túc xá',
 'Wifi khu KTX bị mất từ tối qua.'
);

-- report status
INSERT INTO report_status (report_id, status_id, changed_by, note) VALUES
((SELECT id FROM reports WHERE report_code='RP001'), (SELECT id FROM statuses WHERE code='acknowledged'), (SELECT id FROM users WHERE username='cb1'), 'Đã tiếp nhận phản ánh.'),
((SELECT id FROM reports WHERE report_code='RP001'), (SELECT id FROM statuses WHERE code='in_progress'),  (SELECT id FROM users WHERE username='cb1'), 'Đang kiểm tra tình trạng đèn.'),
((SELECT id FROM reports WHERE report_code='RP002'), (SELECT id FROM statuses WHERE code='acknowledged'), (SELECT id FROM users WHERE username='admin'), 'Đã chuyển cho phòng đào tạo.'),
((SELECT id FROM reports WHERE report_code='RP003'), (SELECT id FROM statuses WHERE code='resolved'),    (SELECT id FROM users WHERE username='admin'), 'Đã khôi phục kết nối mạng.'),
((SELECT id FROM reports WHERE report_code='RP002'), (SELECT id FROM statuses WHERE code='in_progress'), (SELECT id FROM users WHERE username='gv1'), 'Đang xem lại lịch học.');

-- comments (có is_reply)
INSERT INTO comments (report_id, author_id, comment, is_internal, is_reply)
VALUES
((SELECT id FROM reports WHERE report_code='RP001'),
 (SELECT id FROM users WHERE username='cb1'),
 'Sẽ xử lý trong hôm nay.',
 0, 0),
((SELECT id FROM reports WHERE report_code='RP001'),
 (SELECT id FROM users WHERE username='admin'),
 'Cần kiểm tra lại đường dây điện.',
 1, 0),
((SELECT id FROM reports WHERE report_code='RP002'),
 (SELECT id FROM users WHERE username='gv1'),
 'Đang phối hợp với phòng đào tạo.',
 0, 0),
((SELECT id FROM reports WHERE report_code='RP003'),
 (SELECT id FROM users WHERE username='admin'),
 'Đã xử lý xong sự cố mạng.',
 0, 0),
((SELECT id FROM reports WHERE report_code='RP002'),
 (SELECT id FROM users WHERE username='sv2'),
 'Cảm ơn thầy cô đã hỗ trợ.',
 0, 1);  -- reply

-- comment_attachments
INSERT INTO comment_attachments (comment_id, uploaded_by, file_path, file_type, file_size)
VALUES
((SELECT id FROM comments ORDER BY id LIMIT 1),
 (SELECT id FROM users WHERE username='cb1'),
 'uploads/comments/cm001.jpg', 'image/jpeg', 110000),
((SELECT id FROM comments ORDER BY id LIMIT 1 OFFSET 1),
 (SELECT id FROM users WHERE username='admin'),
 'uploads/comments/cm002.png', 'image/png', 90000),
((SELECT id FROM comments ORDER BY id LIMIT 1 OFFSET 2),
 (SELECT id FROM users WHERE username='gv1'),
 'uploads/comments/cm003.pdf', 'application/pdf', 230000),
((SELECT id FROM comments ORDER BY id LIMIT 1 OFFSET 3),
 (SELECT id FROM users WHERE username='admin'),
 'uploads/comments/cm004.jpg', 'image/jpeg', 120000),
((SELECT id FROM comments ORDER BY id LIMIT 1 OFFSET 4),
 (SELECT id FROM users WHERE username='sv2'),
 'uploads/comments/cm005.png', 'image/png', 85000);

-- report_attachments
INSERT INTO report_attachments (report_id, uploaded_by, file_path, file_type, file_size)
VALUES
((SELECT id FROM reports WHERE report_code='RP001'),
 (SELECT id FROM users WHERE username='sv1'),
 'uploads/reports/rp001_1.jpg', 'image/jpeg', 210000),
((SELECT id FROM reports WHERE report_code='RP001'),
 (SELECT id FROM users WHERE username='sv1'),
 'uploads/reports/rp001_2.png', 'image/png', 150000),
((SELECT id FROM reports WHERE report_code='RP002'),
 (SELECT id FROM users WHERE username='sv2'),
 'uploads/reports/rp002.pdf', 'application/pdf', 350000),
((SELECT id FROM reports WHERE report_code='RP003'),
 (SELECT id FROM users WHERE username='sv1'),
 'uploads/reports/rp003.png', 'image/png', 80000),
((SELECT id FROM reports WHERE report_code='RP002'),
 (SELECT id FROM users WHERE username='gv1'),
 'uploads/reports/rp002_2.jpg', 'image/jpeg', 120000);

-- assignments
INSERT INTO assignments (report_id, assigned_to, assigned_by, note, status)
VALUES
((SELECT id FROM reports WHERE report_code='RP001'),
 (SELECT id FROM users WHERE username='cb1'),
 (SELECT id FROM users WHERE username='admin'),
 'Xử lý sự cố đèn.', 'in_progress'),
((SELECT id FROM reports WHERE report_code='RP002'),
 (SELECT id FROM users WHERE username='gv1'),
 (SELECT id FROM users WHERE username='admin'),
 'Rà soát và sửa lịch học.', 'in_progress'),
((SELECT id FROM reports WHERE report_code='RP003'),
 (SELECT id FROM users WHERE username='cb1'),
 (SELECT id FROM users WHERE username='admin'),
 'Kiểm tra mạng KTX.', 'completed');

-- notifications
INSERT INTO notifications (user_id, title, message, is_read) VALUES
((SELECT id FROM users WHERE username='sv1'),
 'Phản ánh được tiếp nhận', 'Phản ánh RP001 đã được tiếp nhận.', 0),
((SELECT id FROM users WHERE username='sv2'),
 'Phản ánh đang được xử lý', 'Phản ánh RP002 đang trong quá trình xử lý.', 0),
((SELECT id FROM users WHERE username='sv1'),
 'Wifi đã hoạt động lại', 'Phản ánh RP003 đã được xử lý.', 1),
((SELECT id FROM users WHERE username='cb1'),
 'Phân công mới', 'Bạn được giao xử lý RP001.', 0),
((SELECT id FROM users WHERE username='gv1'),
 'Phân công mới', 'Bạn được giao xử lý RP002.', 0);