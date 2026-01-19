-- ============================================
-- 字段标签 key 统一大写
-- ============================================

ALTER TABLE field_labels
    MODIFY label_key VARCHAR(100) NOT NULL COMMENT '标签Key（UPPERCASE，唯一）';

UPDATE field_labels
SET label_key = UPPER(label_key);
