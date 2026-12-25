CREATE DATABASE IF NOT EXISTS eduflow_lms_native CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE eduflow_lms_native;

CREATE TABLE IF NOT EXISTS users (
  id VARCHAR(40) PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  email VARCHAR(200) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  salt CHAR(32) NOT NULL,
  birth_date DATE NULL,
  gender VARCHAR(20) NOT NULL DEFAULT '',
  address VARCHAR(255) NOT NULL DEFAULT '',
  avatar VARCHAR(500) NOT NULL DEFAULT '',
  notify_email TINYINT(1) NOT NULL DEFAULT 1,
  notify_courses TINYINT(1) NOT NULL DEFAULT 1,
  role VARCHAR(20) NOT NULL DEFAULT 'student',
  status VARCHAR(20) NOT NULL DEFAULT 'active',
  phone VARCHAR(30) NOT NULL DEFAULT '',
  bio VARCHAR(2000) NOT NULL DEFAULT '',
  created_at VARCHAR(35) NOT NULL,
  INDEX idx_users_role_status (role, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sessions (
  token_hash CHAR(64) PRIMARY KEY,
  user_id VARCHAR(40) NOT NULL,
  expires_at BIGINT NOT NULL,
  CONSTRAINT fk_sessions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_sessions_exp (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS courses (
  id VARCHAR(40) PRIMARY KEY,
  instructor_id VARCHAR(40) NULL,
  instructor_name VARCHAR(120) NOT NULL DEFAULT 'Đội ngũ EduFlow',
  title VARCHAR(150) NOT NULL,
  description TEXT NOT NULL,
  category VARCHAR(60) NOT NULL DEFAULT 'Khác',
  level VARCHAR(30) NOT NULL DEFAULT 'Cơ bản',
  price BIGINT NOT NULL DEFAULT 0,
  original_price BIGINT NOT NULL DEFAULT 0,
  cover VARCHAR(500) NOT NULL DEFAULT '',
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  created_at VARCHAR(35) NOT NULL,
  updated_at VARCHAR(35) NOT NULL,
  CONSTRAINT fk_courses_instructor FOREIGN KEY (instructor_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_courses_status (status),
  INDEX idx_courses_instructor (instructor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chapters (
  id VARCHAR(40) PRIMARY KEY,
  course_id VARCHAR(40) NOT NULL,
  title VARCHAR(150) NOT NULL,
  position INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_chapters_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  INDEX idx_chapters_course_position (course_id, position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lessons (
  id VARCHAR(40) PRIMARY KEY,
  chapter_id VARCHAR(40) NOT NULL,
  title VARCHAR(180) NOT NULL,
  kind VARCHAR(20) NOT NULL DEFAULT 'reading',
  body MEDIUMTEXT NOT NULL,
  video_url VARCHAR(500) NOT NULL DEFAULT '',
  minutes INT NOT NULL DEFAULT 10,
  position INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_lessons_chapter FOREIGN KEY (chapter_id) REFERENCES chapters(id) ON DELETE CASCADE,
  INDEX idx_lessons_chapter_position (chapter_id, position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS enrollments (
  user_id VARCHAR(40) NOT NULL,
  course_id VARCHAR(40) NOT NULL,
  joined_at VARCHAR(35) NOT NULL,
  PRIMARY KEY (user_id, course_id),
  CONSTRAINT fk_enrollments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_enrollments_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  INDEX idx_enrollments_course (course_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
  id VARCHAR(40) PRIMARY KEY,
  user_id VARCHAR(40) NOT NULL,
  course_id VARCHAR(40) NOT NULL,
  amount BIGINT NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  note VARCHAR(200) NOT NULL DEFAULT '',
  admin_note VARCHAR(500) NOT NULL DEFAULT '',
  created_at VARCHAR(35) NOT NULL,
  decided_at VARCHAR(35) NULL,
  transfer_code VARCHAR(32) NULL,
  payer_name VARCHAR(120) NULL,
  bank_transaction_id VARCHAR(120) NULL,
  verified_transaction_id VARCHAR(120) NULL,
  payment_proof_path VARCHAR(255) NULL,
  proof_uploaded_at VARCHAR(35) NULL,
  paid_at VARCHAR(35) NULL,
  verified_at VARCHAR(35) NULL,
  verified_by VARCHAR(40) NULL,
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_orders_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  INDEX idx_orders_status (status),
  INDEX idx_orders_user (user_id),
  UNIQUE KEY uq_orders_transfer_code (transfer_code),
  UNIQUE KEY uq_orders_verified_transaction (verified_transaction_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS progress (
  user_id VARCHAR(40) NOT NULL,
  lesson_id VARCHAR(40) NOT NULL,
  finished_at VARCHAR(35) NOT NULL,
  PRIMARY KEY (user_id, lesson_id),
  CONSTRAINT fk_progress_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_progress_lesson FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS lesson_notes (
  user_id VARCHAR(40) NOT NULL,
  lesson_id VARCHAR(40) NOT NULL,
  body TEXT NOT NULL,
  updated_at VARCHAR(35) NOT NULL,
  PRIMARY KEY (user_id, lesson_id),
  CONSTRAINT fk_notes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_notes_lesson FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lesson_bookmarks (
  user_id VARCHAR(40) NOT NULL,
  lesson_id VARCHAR(40) NOT NULL,
  created_at VARCHAR(35) NOT NULL,
  PRIMARY KEY (user_id, lesson_id),
  CONSTRAINT fk_bookmarks_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_bookmarks_lesson FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS questions (
  id VARCHAR(40) PRIMARY KEY,
  course_id VARCHAR(40) NOT NULL,
  chapter_id VARCHAR(40) NULL,
  INDEX idx_chapter (chapter_id),
  title VARCHAR(500) NOT NULL,
  options_json TEXT NOT NULL,
  correct_idx INT NOT NULL,
  position INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_questions_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  INDEX idx_questions_course (course_id, position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS attempts (
  id VARCHAR(40) PRIMARY KEY,
  user_id VARCHAR(40) NOT NULL,
  course_id VARCHAR(40) NOT NULL,
  chapter_id VARCHAR(40) NULL,
  INDEX idx_chapter (chapter_id),
  score INT NOT NULL,
  passed TINYINT(1) NOT NULL,
  created_at VARCHAR(35) NOT NULL,
  CONSTRAINT fk_attempts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_attempts_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  INDEX idx_attempts_user_course (user_id, course_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS certificates (
  id VARCHAR(40) PRIMARY KEY,
  user_id VARCHAR(40) NOT NULL,
  course_id VARCHAR(40) NOT NULL,
  issued_at VARCHAR(35) NOT NULL,
  UNIQUE KEY uq_certificate_user_course (user_id, course_id),
  CONSTRAINT fk_certificates_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_certificates_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reviews (
  id VARCHAR(40) PRIMARY KEY,
  user_id VARCHAR(40) NOT NULL,
  course_id VARCHAR(40) NOT NULL,
  rating TINYINT NOT NULL,
  body TEXT NOT NULL,
  hidden TINYINT(1) NOT NULL DEFAULT 0,
  created_at VARCHAR(35) NOT NULL,
  UNIQUE KEY uq_review_user_course (user_id, course_id),
  CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_reviews_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  INDEX idx_reviews_course_hidden (course_id, hidden)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tickets (
  id VARCHAR(40) PRIMARY KEY,
  user_id VARCHAR(40) NOT NULL,
  subject VARCHAR(120) NOT NULL,
  message TEXT NOT NULL,
  reply TEXT NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'open',
  created_at VARCHAR(35) NOT NULL,
  CONSTRAINT fk_tickets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_tickets_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notices (
  id VARCHAR(40) PRIMARY KEY,
  user_id VARCHAR(40) NOT NULL,
  title VARCHAR(180) NOT NULL,
  body TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at VARCHAR(35) NOT NULL,
  CONSTRAINT fk_notices_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_notices_user_date (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS favorites (
  user_id VARCHAR(40) NOT NULL,
  course_id VARCHAR(40) NOT NULL,
  PRIMARY KEY (user_id, course_id),
  CONSTRAINT fk_favorites_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_favorites_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
  `key` VARCHAR(80) PRIMARY KEY,
  `value` TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_id VARCHAR(40) NULL,
  action VARCHAR(120) NOT NULL,
  target VARCHAR(180) NOT NULL DEFAULT '',
  created_at VARCHAR(35) NOT NULL,
  CONSTRAINT fk_audit_actor FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_audit_created (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ip VARCHAR(45) NOT NULL,
  action VARCHAR(20) NOT NULL,
  attempted_at BIGINT NOT NULL,
  INDEX idx_login_attempts (ip, action, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO settings (`key`, `value`) VALUES
('siteName', 'EduFlow LMS'),
('description', 'Học tập trực tuyến, quản lý khóa học và tiến độ trên một nền tảng.'),
('paymentInstructions', 'Liên hệ quản trị viên để nhận hướng dẫn chuyển khoản. Đơn hàng chỉ được kích hoạt sau khi xác nhận thủ công.'),
('categories', 'Lập trình\nThiết kế\nMarketing\nDữ liệu\nNgoại ngữ\nKinh doanh\nCông nghệ AI\nKỹ năng học tập'),
('siteLogo', '');

-- Khu vực hội đàm tách biệt giữa học viên và giảng viên
CREATE TABLE IF NOT EXISTS community_topics (
  id VARCHAR(40) PRIMARY KEY,
  space VARCHAR(20) NOT NULL,
  author_id VARCHAR(40) NOT NULL,
  category VARCHAR(60) NOT NULL DEFAULT 'Trao đổi chung',
  title VARCHAR(180) NOT NULL,
  body MEDIUMTEXT NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'active',
  is_pinned TINYINT(1) NOT NULL DEFAULT 0,
  created_at VARCHAR(35) NOT NULL,
  updated_at VARCHAR(35) NOT NULL,
  last_activity_at VARCHAR(35) NOT NULL,
  CONSTRAINT fk_community_topics_author FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_community_topics_space_activity (space, status, is_pinned, last_activity_at),
  INDEX idx_community_topics_author (author_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS community_replies (
  id VARCHAR(40) PRIMARY KEY,
  topic_id VARCHAR(40) NOT NULL,
  author_id VARCHAR(40) NOT NULL,
  body MEDIUMTEXT NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'active',
  created_at VARCHAR(35) NOT NULL,
  updated_at VARCHAR(35) NOT NULL,
  CONSTRAINT fk_community_replies_topic FOREIGN KEY (topic_id) REFERENCES community_topics(id) ON DELETE CASCADE,
  CONSTRAINT fk_community_replies_author FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_community_replies_topic (topic_id, status, created_at),
  INDEX idx_community_replies_author (author_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS community_reports (
  id VARCHAR(40) PRIMARY KEY,
  space VARCHAR(20) NOT NULL,
  target_type VARCHAR(20) NOT NULL,
  target_id VARCHAR(40) NOT NULL,
  reporter_id VARCHAR(40) NOT NULL,
  reason VARCHAR(500) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'open',
  admin_note VARCHAR(500) NOT NULL DEFAULT '',
  created_at VARCHAR(35) NOT NULL,
  resolved_at VARCHAR(35) NULL,
  CONSTRAINT fk_community_reports_reporter FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY uq_community_report_once (target_type, target_id, reporter_id),
  INDEX idx_community_reports_status (status, space, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
