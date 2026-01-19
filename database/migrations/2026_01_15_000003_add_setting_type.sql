-- ============================================
-- 配置类型字段（SYSTEM/CUSTOM）
-- ============================================

ALTER TABLE settings
    ADD COLUMN setting_type ENUM('SYSTEM', 'CUSTOM') NOT NULL DEFAULT 'CUSTOM' COMMENT '配置类型' AFTER setting_key;
