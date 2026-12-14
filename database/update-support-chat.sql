-- Support Chat phase: user <-> admin messaging with image attachments.
-- Import AFTER schema.sql (users table lazmi hai). Safe to re-import:
-- CREATE TABLE IF NOT EXISTS, existing threads/messages mehfooz rahenge.
-- MariaDB 10.4+ / MySQL 8 compatible. No CAST AS JSON, DATETIME columns.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS support_threads (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  subject VARCHAR(190) NOT NULL,
  status ENUM('open','closed') NOT NULL DEFAULT 'open',
  last_message_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_support_threads_user (user_id, last_message_at),
  KEY idx_support_threads_status (status, last_message_at),
  CONSTRAINT fk_support_threads_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  thread_id BIGINT UNSIGNED NOT NULL,
  sender_id BIGINT UNSIGNED NOT NULL,
  is_admin TINYINT(1) NOT NULL DEFAULT 0,
  body TEXT NULL,
  image_path VARCHAR(255) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_support_messages_thread (thread_id, id),
  KEY idx_support_messages_unread (thread_id, is_admin, is_read),
  KEY idx_support_messages_sender (sender_id, created_at),
  CONSTRAINT fk_support_messages_thread FOREIGN KEY (thread_id) REFERENCES support_threads(id) ON DELETE CASCADE,
  CONSTRAINT fk_support_messages_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
