-- Optional performance indexes for existing Test Series databases.
-- Back up first and run on staging before production. Safe to re-run.
-- Indexes improve common filter/order paths; measure write overhead after rollout.

DROP PROCEDURE IF EXISTS add_index_if_missing;

DELIMITER //
CREATE PROCEDURE add_index_if_missing(
  IN p_table VARCHAR(64),
  IN p_index VARCHAR(64),
  IN p_columns VARCHAR(255)
)
BEGIN
  IF EXISTS (
    SELECT 1 FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table
  ) AND NOT EXISTS (
    SELECT 1 FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND INDEX_NAME = p_index
  ) THEN
    SET @modernization_sql = CONCAT(
      'ALTER TABLE `', REPLACE(p_table, '`', '``'),
      '` ADD INDEX `', REPLACE(p_index, '`', '``'),
      '` (', p_columns, ')'
    );
    PREPARE modernization_stmt FROM @modernization_sql;
    EXECUTE modernization_stmt;
    DEALLOCATE PREPARE modernization_stmt;
  END IF;
END//
DELIMITER ;

CALL add_index_if_missing('ready_tests', 'idx_ready_tests_subject_category_order', '`subject_id`, `category`, `sort_order`, `id`');
CALL add_index_if_missing('ready_test_questions', 'idx_rtq_test_order', '`ready_test_id`, `sort_order`');
CALL add_index_if_missing('generated_papers', 'idx_papers_user_created', '`user_id`, `created_at`');
CALL add_index_if_missing('subscriptions', 'idx_subs_user_status_expiry', '`user_id`, `status`, `expires_at`');
CALL add_index_if_missing('patterns', 'idx_patterns_subject_category', '`subject_id`, `category`');
CALL add_index_if_missing('schedules', 'idx_schedules_user_created', '`user_id`, `created_at`');

-- Support-chat indexes are added only when the optional support tables exist.
CALL add_index_if_missing('support_messages', 'idx_support_thread_id', '`thread_id`, `id`');
CALL add_index_if_missing('support_messages', 'idx_support_sender_created', '`sender_id`, `created_at`');
CALL add_index_if_missing('support_messages', 'idx_support_unread_admin', '`is_admin`, `is_read`, `thread_id`');
CALL add_index_if_missing('support_threads', 'idx_support_user_status', '`user_id`, `status`');

DROP PROCEDURE add_index_if_missing;
