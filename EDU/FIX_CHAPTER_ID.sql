-- Chon dung database trong phpMyAdmin truoc khi chay.
-- Khong xoa du lieu; chi bo sung hai cot va index con thieu.
SET @ddl = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='questions' AND COLUMN_NAME='chapter_id'), 'SELECT 1', 'ALTER TABLE `questions` ADD COLUMN `chapter_id` VARCHAR(40) NULL');
PREPARE eduflow_fix FROM @ddl;
EXECUTE eduflow_fix;
DEALLOCATE PREPARE eduflow_fix;
SET @ddl = IF(EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='questions' AND INDEX_NAME='idx_chapter'), 'SELECT 1', 'CREATE INDEX idx_chapter ON `questions` (`chapter_id`)');
PREPARE eduflow_fix FROM @ddl;
EXECUTE eduflow_fix;
DEALLOCATE PREPARE eduflow_fix;
SET @ddl = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='attempts' AND COLUMN_NAME='chapter_id'), 'SELECT 1', 'ALTER TABLE `attempts` ADD COLUMN `chapter_id` VARCHAR(40) NULL');
PREPARE eduflow_fix FROM @ddl;
EXECUTE eduflow_fix;
DEALLOCATE PREPARE eduflow_fix;
SET @ddl = IF(EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='attempts' AND INDEX_NAME='idx_chapter'), 'SELECT 1', 'CREATE INDEX idx_chapter ON `attempts` (`chapter_id`)');
PREPARE eduflow_fix FROM @ddl;
EXECUTE eduflow_fix;
DEALLOCATE PREPARE eduflow_fix;

-- Sau do chay CAP_NHAT_DATABASE.bat de bo sung noi dung khoa hoc.
