-- ============================================
-- 系统配置表
-- 遵循 erp-config 规范
-- ============================================

CREATE TABLE IF NOT EXISTS settings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT '配置ID',
    scope_type ENUM('GLOBAL', 'SITE', 'LISTING', 'SKU') NOT NULL DEFAULT 'GLOBAL' COMMENT '作用域类型',
    scope_id BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '作用域ID（GLOBAL=0）',
    setting_key VARCHAR(100) NOT NULL COMMENT '配置Key',
    value TEXT NOT NULL COMMENT '配置值（字符串）',
    description VARCHAR(255) DEFAULT NULL COMMENT '配置说明',
    created_by BIGINT UNSIGNED DEFAULT NULL COMMENT '创建人',
    updated_by BIGINT UNSIGNED DEFAULT NULL COMMENT '更新人',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',

    UNIQUE KEY uk_scope_key (scope_type, scope_id, setting_key),
    INDEX idx_setting_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='系统配置表';
