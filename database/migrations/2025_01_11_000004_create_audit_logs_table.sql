-- ============================================
-- 审计日志表（业务审计）
-- 遵循 erp-schema + erp-users 规范
-- ============================================

CREATE TABLE IF NOT EXISTS audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT '日志ID',
    trace_id VARCHAR(64) DEFAULT NULL COMMENT '追踪ID（全链路追踪）',
    user_id BIGINT UNSIGNED DEFAULT NULL COMMENT '操作人ID',
    username VARCHAR(50) DEFAULT NULL COMMENT '操作人用户名（冗余，防止用户删除后无法追溯）',
    module VARCHAR(50) NOT NULL COMMENT '模块名（Catalog/Inventory/Procurement/Shipping/Packaging/Finance/Imports）',
    action VARCHAR(100) NOT NULL COMMENT '操作动作（CREATE/UPDATE/DELETE/IMPORT/BIND/RECEIVE等）',
    entity_type VARCHAR(50) DEFAULT NULL COMMENT '实体类型（SKU/Listing/PO/Shipment/Movement等）',
    entity_id VARCHAR(100) DEFAULT NULL COMMENT '实体ID',
    changes JSON DEFAULT NULL COMMENT '变更内容（{"before": {...}, "after": {...}}）',
    ip_address VARCHAR(45) DEFAULT NULL COMMENT 'IP地址（支持IPv4和IPv6）',
    user_agent TEXT DEFAULT NULL COMMENT 'User Agent',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '操作时间',
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',

    INDEX idx_trace_id (trace_id),
    INDEX idx_user_id (user_id),
    INDEX idx_module (module),
    INDEX idx_action (action),
    INDEX idx_entity (entity_type, entity_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='审计日志表（记录谁在何时对什么做了什么操作）';
