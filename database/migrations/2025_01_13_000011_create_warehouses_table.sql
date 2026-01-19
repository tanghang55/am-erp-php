-- ============================================
-- 仓库表
-- 用于支持多仓库管理
-- ============================================

CREATE TABLE IF NOT EXISTS warehouses (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT '仓库ID',
    code VARCHAR(50) NOT NULL COMMENT '仓库代码（唯一标识）',
    name VARCHAR(100) NOT NULL COMMENT '仓库名称',
    type ENUM('FBA', 'THIRD_PARTY', 'OWN') NOT NULL DEFAULT 'OWN' COMMENT '仓库类型',
    country VARCHAR(10) DEFAULT NULL COMMENT '国家代码',
    address TEXT DEFAULT NULL COMMENT '仓库地址',
    contact_person VARCHAR(100) DEFAULT NULL COMMENT '联系人',
    contact_phone VARCHAR(50) DEFAULT NULL COMMENT '联系电话',
    contact_email VARCHAR(100) DEFAULT NULL COMMENT '联系邮箱',
    status ENUM('ACTIVE', 'INACTIVE', 'CLOSED') NOT NULL DEFAULT 'ACTIVE' COMMENT '仓库状态',
    remark TEXT DEFAULT NULL COMMENT '备注',
    created_by BIGINT UNSIGNED DEFAULT NULL COMMENT '创建人',
    updated_by BIGINT UNSIGNED DEFAULT NULL COMMENT '更新人',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',

    UNIQUE KEY uk_code (code),
    INDEX idx_type (type),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='仓库表';

-- 插入测试数据
INSERT INTO warehouses (code, name, type, country, status, created_by) VALUES
('WH-US-EAST', 'US East Warehouse', 'OWN', 'US', 'ACTIVE', 1),
('WH-US-WEST', 'US West Warehouse', 'OWN', 'US', 'ACTIVE', 1),
('WH-FBA-LA', 'Amazon FBA Los Angeles', 'FBA', 'US', 'ACTIVE', 1);
