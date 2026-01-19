-- ============================================
-- 用户表
-- 遵循 erp-schema 规范
-- ============================================

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT '用户ID',
    username VARCHAR(50) NOT NULL COMMENT '用户名（登录名）',
    password_hash VARCHAR(255) NOT NULL COMMENT '密码哈希（bcrypt）',
    real_name VARCHAR(100) DEFAULT NULL COMMENT '真实姓名',
    email VARCHAR(100) DEFAULT NULL COMMENT '邮箱',
    phone VARCHAR(20) DEFAULT NULL COMMENT '手机号',
    status ENUM('ACTIVE', 'DISABLED') NOT NULL DEFAULT 'ACTIVE' COMMENT '状态：ACTIVE=启用 DISABLED=禁用',
    last_login_at DATETIME DEFAULT NULL COMMENT '最后登录时间',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',

    UNIQUE KEY uk_username (username),
    INDEX idx_email (email),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户表';
-- ============================================
-- 角色表
-- 遵循 erp-schema 规范
-- ============================================

CREATE TABLE IF NOT EXISTS roles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT '角色ID',
    name VARCHAR(50) NOT NULL COMMENT '角色名称（ADMIN/OPERATOR/VIEWER）',
    display_name VARCHAR(100) NOT NULL COMMENT '显示名称',
    description TEXT DEFAULT NULL COMMENT '角色说明',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',

    UNIQUE KEY uk_name (name),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='角色表';
-- ============================================
-- 用户角色关联表
-- 遵循 erp-schema 规范
-- ============================================

CREATE TABLE IF NOT EXISTS user_roles (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT '关联ID',
    user_id BIGINT UNSIGNED NOT NULL COMMENT '用户ID',
    role_id INT UNSIGNED NOT NULL COMMENT '角色ID',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',

    UNIQUE KEY uk_user_role (user_id, role_id),
    INDEX idx_user_id (user_id),
    INDEX idx_role_id (role_id),
    INDEX idx_created_at (created_at),

    CONSTRAINT fk_user_roles_user_id FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_user_roles_role_id FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户角色关联表';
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
-- ============================================
-- 系统日志表（技术日志）
-- 遵循 erp-schema + erp-logging 规范
-- ============================================

CREATE TABLE IF NOT EXISTS system_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT '日志ID',
    trace_id VARCHAR(64) NOT NULL COMMENT '追踪ID（全链路追踪，必填）',
    level ENUM('DEBUG', 'INFO', 'WARN', 'ERROR') NOT NULL DEFAULT 'INFO' COMMENT '日志级别',
    module VARCHAR(50) NOT NULL COMMENT '模块名（与审计日志保持一致）',
    message TEXT NOT NULL COMMENT '日志消息',
    context JSON DEFAULT NULL COMMENT '上下文数据（请求参数、中间结果、变量状态等）',
    exception TEXT DEFAULT NULL COMMENT '异常堆栈（ERROR级别时记录）',
    file VARCHAR(255) DEFAULT NULL COMMENT '触发日志的文件路径',
    line INT DEFAULT NULL COMMENT '触发日志的行号',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '日志时间',
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',

    INDEX idx_trace_id (trace_id),
    INDEX idx_level (level),
    INDEX idx_module (module),
    INDEX idx_created_at (created_at),
    INDEX idx_level_created (level, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='系统日志表（错误、警告、调试信息）';

-- 注意：此表数据量可能很大，建议定期清理或分区
-- 清理策略示例：DELETE FROM system_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY);
-- ============================================
-- 任务执行记录表
-- 遵循 erp-schema + erp-logging 规范
-- ============================================

CREATE TABLE IF NOT EXISTS job_runs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT '任务执行ID',
    trace_id VARCHAR(64) NOT NULL COMMENT '追踪ID（全链路追踪）',
    job_type VARCHAR(50) NOT NULL COMMENT '任务类型（IMPORT/RECONCILE/REPLENISH_CALC/COST_CALC等）',
    job_name VARCHAR(100) NOT NULL COMMENT '任务名称（描述性名称）',
    status ENUM('PENDING', 'RUNNING', 'SUCCESS', 'FAILED', 'CANCELLED') NOT NULL DEFAULT 'PENDING' COMMENT '执行状态',
    started_at DATETIME DEFAULT NULL COMMENT '开始时间',
    finished_at DATETIME DEFAULT NULL COMMENT '结束时间',
    duration_ms INT UNSIGNED DEFAULT NULL COMMENT '耗时（毫秒）',
    total_rows INT UNSIGNED DEFAULT NULL COMMENT '总行数',
    success_rows INT UNSIGNED DEFAULT NULL COMMENT '成功行数',
    failed_rows INT UNSIGNED DEFAULT NULL COMMENT '失败行数',
    input_summary JSON DEFAULT NULL COMMENT '输入摘要（文件名、参数、配置等）',
    output_summary JSON DEFAULT NULL COMMENT '输出摘要（结果统计、关键指标）',
    error_message TEXT DEFAULT NULL COMMENT '错误信息',
    created_by BIGINT UNSIGNED DEFAULT NULL COMMENT '创建人ID（手动触发时记录）',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',

    INDEX idx_trace_id (trace_id),
    INDEX idx_job_type (job_type),
    INDEX idx_status (status),
    INDEX idx_created_by (created_by),
    INDEX idx_created_at (created_at),
    INDEX idx_status_type (status, job_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='任务执行记录表（导入、对账、计算等长任务）';
-- ============================================
-- 任务执行明细表
-- 遵循 erp-schema + erp-logging 规范
-- ============================================

CREATE TABLE IF NOT EXISTS job_run_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT '明细ID',
    job_run_id BIGINT UNSIGNED NOT NULL COMMENT '任务执行ID',
    row_number INT UNSIGNED DEFAULT NULL COMMENT '行号（CSV行号、数据行号等）',
    status ENUM('SUCCESS', 'FAILED', 'SKIPPED') NOT NULL COMMENT '处理状态',
    item_data JSON DEFAULT NULL COMMENT '行数据摘要（关键字段，不存完整数据）',
    error_message TEXT DEFAULT NULL COMMENT '错误信息',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',

    INDEX idx_job_run_id (job_run_id),
    INDEX idx_status (status),
    INDEX idx_job_status (job_run_id, status),
    INDEX idx_created_at (created_at),

    CONSTRAINT fk_job_run_items_job_run_id FOREIGN KEY (job_run_id) REFERENCES job_runs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='任务执行明细表（失败行、错误行、跳过行记录）';

-- 注意：此表可能数据量较大（每次导入可能产生数千条），建议：
-- 1. 只记录失败/跳过行（成功行不记录）
-- 2. 定期清理历史任务的明细
-- ============================================
-- 初始化数据
-- 默认角色 + 管理员用户
-- ============================================

-- 插入默认角色
INSERT INTO roles (name, display_name, description) VALUES
('ADMIN', '管理员', '系统管理员，拥有所有权限'),
('OPERATOR', '操作员', '日常操作人员，可执行导入、采购、发货等操作'),
('VIEWER', '查看者', '只读权限，可查看报表和数据')
ON DUPLICATE KEY UPDATE
    display_name = VALUES(display_name),
    description = VALUES(description);

-- 插入默认管理员用户
-- 密码：admin123
-- bcrypt hash（PHP: password_hash('admin123', PASSWORD_BCRYPT)）
INSERT INTO users (username, password_hash, real_name, email, status) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '系统管理员', 'admin@example.com', 'ACTIVE')
ON DUPLICATE KEY UPDATE
    real_name = VALUES(real_name),
    email = VALUES(email);

-- 关联管理员角色
-- 使用子查询确保角色存在
INSERT INTO user_roles (user_id, role_id)
SELECT u.id, r.id
FROM users u
CROSS JOIN roles r
WHERE u.username = 'admin' AND r.name = 'ADMIN'
ON DUPLICATE KEY UPDATE user_id = VALUES(user_id);

-- 写入审计日志（记录初始化操作）
INSERT INTO audit_logs (
    trace_id,
    user_id,
    username,
    module,
    action,
    entity_type,
    entity_id,
    changes
) VALUES (
    UUID(),
    NULL,
    'SYSTEM',
    'Identity',
    'INIT',
    'User',
    '1',
    JSON_OBJECT('message', 'System initialized with default admin user')
);

-- ============================================
-- 采购单表
-- 遵循 erp-schema 规范
-- ============================================

CREATE TABLE IF NOT EXISTS purchase_orders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT '采购单ID',
    po_number VARCHAR(50) NOT NULL COMMENT '采购单号',
    supplier_id BIGINT UNSIGNED DEFAULT NULL COMMENT '供应商ID',
    marketplace VARCHAR(10) DEFAULT NULL COMMENT '站点',
    status ENUM('DRAFT', 'ORDERED', 'SHIPPED', 'RECEIVED', 'CLOSED') NOT NULL DEFAULT 'DRAFT' COMMENT '采购单状态',
    currency VARCHAR(10) NOT NULL DEFAULT 'USD' COMMENT '币种',
    total_amount DECIMAL(12,4) NOT NULL DEFAULT 0 COMMENT '采购单总金额',
    ordered_at DATETIME DEFAULT NULL COMMENT '下单时间',
    shipped_at DATETIME DEFAULT NULL COMMENT '发货时间',
    received_at DATETIME DEFAULT NULL COMMENT '到货时间',
    remark TEXT DEFAULT NULL COMMENT '备注',
    created_by BIGINT UNSIGNED DEFAULT NULL COMMENT '创建人',
    updated_by BIGINT UNSIGNED DEFAULT NULL COMMENT '更新人',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',

    UNIQUE KEY uk_po_number (po_number),
    INDEX idx_supplier_id (supplier_id),
    INDEX idx_status (status),
    INDEX idx_marketplace (marketplace),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='采购单表';

-- ============================================
-- 采购单明细表
-- 遵循 erp-schema 规范
-- ============================================

CREATE TABLE IF NOT EXISTS purchase_order_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT '采购单明细ID',
    purchase_order_id BIGINT UNSIGNED NOT NULL COMMENT '采购单ID',
    sku_id BIGINT UNSIGNED NOT NULL COMMENT 'SKU ID',
    qty_ordered INT NOT NULL DEFAULT 0 COMMENT '采购数量',
    qty_received INT NOT NULL DEFAULT 0 COMMENT '到货数量',
    unit_cost DECIMAL(12,4) NOT NULL DEFAULT 0 COMMENT '单价',
    currency VARCHAR(10) NOT NULL DEFAULT 'USD' COMMENT '币种',
    subtotal DECIMAL(12,4) NOT NULL DEFAULT 0 COMMENT '小计金额',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',

    INDEX idx_purchase_order_id (purchase_order_id),
    INDEX idx_sku_id (sku_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='采购单明细表';
