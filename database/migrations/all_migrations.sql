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
-- 标签配置表（多语言显示名，可用于字段/提示/异常等）
-- 遵循 erp-schema 规范
-- ============================================

CREATE TABLE IF NOT EXISTS field_labels (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT '标签ID',
    label_key VARCHAR(100) NOT NULL COMMENT '标签Key（UPPERCASE，唯一）',
    labels JSON NOT NULL COMMENT '多语言标签（key=locale）',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',

    UNIQUE KEY uk_label_key (label_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='标签配置表（多语言显示名）';

-- 初始化常用字段标签
INSERT INTO field_labels (label_key, labels) VALUES
('TITLE', JSON_OBJECT('zh-CN', '标题', 'en-US', 'Title')),
('IMAGE_URL', JSON_OBJECT('zh-CN', '图片', 'en-US', 'Image')),
('IMAGES', JSON_OBJECT('zh-CN', '图片', 'en-US', 'Images')),
('SELLER_SKU', JSON_OBJECT('zh-CN', 'Seller SKU', 'en-US', 'Seller SKU')),
('ASIN', JSON_OBJECT('zh-CN', 'ASIN', 'en-US', 'ASIN')),
('FNSKU', JSON_OBJECT('zh-CN', 'FNSKU', 'en-US', 'FNSKU')),
('MARKETPLACE', JSON_OBJECT('zh-CN', '站点', 'en-US', 'Marketplace')),
('STATUS', JSON_OBJECT('zh-CN', '状态', 'en-US', 'Status')),
('UNIT_COST', JSON_OBJECT('zh-CN', '成本', 'en-US', 'Unit Cost')),
('REMARK', JSON_OBJECT('zh-CN', '备注', 'en-US', 'Remark')),
('SUPPLIER_ID', JSON_OBJECT('zh-CN', '供应商', 'en-US', 'Supplier')),
('SETTING_KEY', JSON_OBJECT('zh-CN', '配置项', 'en-US', 'Setting Key')),
('SETTING_TYPE', JSON_OBJECT('zh-CN', '配置类型', 'en-US', 'Setting Type')),
('SCOPE_TYPE', JSON_OBJECT('zh-CN', '范围类型', 'en-US', 'Scope Type')),
('SCOPE_ID', JSON_OBJECT('zh-CN', '范围ID', 'en-US', 'Scope ID')),
('DESCRIPTION', JSON_OBJECT('zh-CN', '说明', 'en-US', 'Description')),
('ADDRESS', JSON_OBJECT('zh-CN', '地址', 'en-US', 'Address')),
('CONTACT_EMAIL', JSON_OBJECT('zh-CN', '联系邮箱', 'en-US', 'Contact Email')),
('CONTACT_PERSON', JSON_OBJECT('zh-CN', '联系人', 'en-US', 'Contact Person')),
('CONTACT_PHONE', JSON_OBJECT('zh-CN', '联系电话', 'en-US', 'Contact Phone')),
('STATUS_ACTIVE', JSON_OBJECT('zh-CN', '启用', 'en-US', 'Active')),
('STATUS_INACTIVE', JSON_OBJECT('zh-CN', '禁用', 'en-US', 'Inactive')),
('STATUS_DISCONTINUED', JSON_OBJECT('zh-CN', '停产', 'en-US', 'Discontinued')),
('STATUS_DRAFT', JSON_OBJECT('zh-CN', '草稿', 'en-US', 'Draft')),
('STATUS_ORDERED', JSON_OBJECT('zh-CN', '已下单', 'en-US', 'Ordered')),
('STATUS_SHIPPED', JSON_OBJECT('zh-CN', '已发货', 'en-US', 'Shipped')),
('STATUS_RECEIVED', JSON_OBJECT('zh-CN', '已收货', 'en-US', 'Received')),
('STATUS_CLOSED', JSON_OBJECT('zh-CN', '已关闭', 'en-US', 'Closed')),
('STATUS_PENDING', JSON_OBJECT('zh-CN', '待处理', 'en-US', 'Pending')),
('STATUS_PROCESSING', JSON_OBJECT('zh-CN', '处理中', 'en-US', 'Processing')),
('STATUS_DELIVERED', JSON_OBJECT('zh-CN', '已送达', 'en-US', 'Delivered')),
('STATUS_CANCELLED', JSON_OBJECT('zh-CN', '已取消', 'en-US', 'Cancelled'))
ON DUPLICATE KEY UPDATE
    labels = VALUES(labels);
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
    `row_number` INT UNSIGNED DEFAULT NULL COMMENT '行号（CSV行号、数据行号等）',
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
-- ============================================
-- 库存余额表
-- 记录每个SKU在每个仓库的当前库存状态
-- ============================================

CREATE TABLE IF NOT EXISTS inventory_balances (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT '库存余额ID',
    sku_id BIGINT UNSIGNED NOT NULL COMMENT 'SKU ID',
    warehouse_id BIGINT UNSIGNED NOT NULL COMMENT '仓库ID',

    -- 库存数量细分
    available_quantity INT NOT NULL DEFAULT 0 COMMENT '可用数量',
    reserved_quantity INT NOT NULL DEFAULT 0 COMMENT '预留数量（已下单未发货）',
    damaged_quantity INT NOT NULL DEFAULT 0 COMMENT '损坏数量',

    -- 总计（生成列，自动计算）
    total_quantity INT GENERATED ALWAYS AS (available_quantity + reserved_quantity + damaged_quantity) STORED COMMENT '总数量',

    last_movement_at DATETIME DEFAULT NULL COMMENT '最后流水时间',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',

    UNIQUE KEY uk_sku_warehouse (sku_id, warehouse_id),
    INDEX idx_warehouse_id (warehouse_id),
    INDEX idx_sku_id (sku_id),
    INDEX idx_total_quantity (total_quantity),
    INDEX idx_available_quantity (available_quantity),
    INDEX idx_updated_at (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='库存余额表';

-- 注意：外键约束将在 SKU 表和 Warehouse 表都存在后添加
-- ALTER TABLE inventory_balances ADD CONSTRAINT fk_inventory_balances_sku
--     FOREIGN KEY (sku_id) REFERENCES skus(id) ON DELETE RESTRICT;
-- ALTER TABLE inventory_balances ADD CONSTRAINT fk_inventory_balances_warehouse
--     FOREIGN KEY (warehouse_id) REFERENCES warehouses(id) ON DELETE RESTRICT;
-- ============================================
-- 库存流水表
-- 记录所有库存变动的详细历史
-- ============================================

CREATE TABLE IF NOT EXISTS inventory_movements (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT '流水ID',
    trace_id VARCHAR(50) DEFAULT NULL COMMENT '追踪ID（关联审计日志）',

    -- 基本信息
    sku_id BIGINT UNSIGNED NOT NULL COMMENT 'SKU ID',
    warehouse_id BIGINT UNSIGNED NOT NULL COMMENT '仓库ID',

    -- 流水类型与参考
    movement_type ENUM(
        'PURCHASE_RECEIPT',      -- 采购入库
        'SALES_SHIPMENT',        -- 销售出库
        'STOCK_TAKE_ADJUSTMENT', -- 盘点调整
        'MANUAL_ADJUSTMENT',     -- 手工调整
        'DAMAGE_WRITE_OFF',      -- 损坏报损
        'RETURN_RECEIPT',        -- 退货入库
        'TRANSFER_OUT',          -- 调拨出库
        'TRANSFER_IN'            -- 调拨入库
    ) NOT NULL COMMENT '流水类型',

    reference_type VARCHAR(50) DEFAULT NULL COMMENT '参考单据类型（如PurchaseOrder, SalesOrder）',
    reference_id BIGINT UNSIGNED DEFAULT NULL COMMENT '参考单据ID',
    reference_number VARCHAR(100) DEFAULT NULL COMMENT '参考单据号',

    -- 数量变化
    quantity INT NOT NULL COMMENT '变动数量（正数=入库，负数=出库）',

    -- 变动前后余额快照
    before_available INT DEFAULT NULL COMMENT '变动前可用数量',
    after_available INT DEFAULT NULL COMMENT '变动后可用数量',
    before_reserved INT DEFAULT NULL COMMENT '变动前预留数量',
    after_reserved INT DEFAULT NULL COMMENT '变动后预留数量',
    before_damaged INT DEFAULT NULL COMMENT '变动前损坏数量',
    after_damaged INT DEFAULT NULL COMMENT '变动后损坏数量',

    -- 成本信息（可选）
    unit_cost DECIMAL(12,4) DEFAULT NULL COMMENT '单位成本',
    total_cost DECIMAL(12,4) DEFAULT NULL COMMENT '总成本',

    -- 其他信息
    remark TEXT DEFAULT NULL COMMENT '备注',
    operator_id BIGINT UNSIGNED DEFAULT NULL COMMENT '操作人ID',
    operated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '操作时间',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',

    INDEX idx_trace_id (trace_id),
    INDEX idx_sku_id (sku_id),
    INDEX idx_warehouse_id (warehouse_id),
    INDEX idx_movement_type (movement_type),
    INDEX idx_reference (reference_type, reference_id),
    INDEX idx_operated_at (operated_at),
    INDEX idx_operator_id (operator_id),
    INDEX idx_sku_warehouse_operated (sku_id, warehouse_id, operated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='库存流水表';

-- 注意：外键约束将在相关表都存在后添加
-- ALTER TABLE inventory_movements ADD CONSTRAINT fk_inventory_movements_sku
--     FOREIGN KEY (sku_id) REFERENCES skus(id) ON DELETE RESTRICT;
-- ALTER TABLE inventory_movements ADD CONSTRAINT fk_inventory_movements_warehouse
--     FOREIGN KEY (warehouse_id) REFERENCES warehouses(id) ON DELETE RESTRICT;
-- ALTER TABLE inventory_movements ADD CONSTRAINT fk_inventory_movements_operator
--     FOREIGN KEY (operator_id) REFERENCES users(id) ON DELETE SET NULL;
-- 为skus表添加多图片支持
-- 添加images JSON字段存储多个图片URL数组
-- 保留image_url作为主图（向后兼容）

USE `am-erp`;

ALTER TABLE `skus`
ADD COLUMN `images` JSON NULL COMMENT '产品图片数组（JSON格式，最多10张）' AFTER `image_url`;

-- 为JSON字段添加注释说明
-- images字段格式示例: ["http://xxx.com/img1.jpg", "http://xxx.com/img2.jpg"]
-- 业务规则：
-- 1. 最多存储10张图片
-- 2. images[0] 应该与 image_url 保持同步（主图）
-- 3. 前端展示时优先使用 images 数组，兼容旧数据使用 image_url
-- ============================================
-- 发货单表
-- 遵循 erp-schema 规范
-- ============================================

USE `am-erp`;

CREATE TABLE IF NOT EXISTS `shipments` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT '发货单ID',
    `shipment_number` VARCHAR(50) NOT NULL COMMENT '发货单号',
    `order_number` VARCHAR(100) DEFAULT NULL COMMENT '订单号（外部订单号）',
    `marketplace` VARCHAR(10) DEFAULT NULL COMMENT '站点',
    `warehouse_id` BIGINT UNSIGNED NOT NULL COMMENT '出库仓库ID',
    `status` ENUM('PENDING', 'PROCESSING', 'SHIPPED', 'DELIVERED', 'CANCELLED') NOT NULL DEFAULT 'PENDING' COMMENT '发货状态',
    `carrier` VARCHAR(50) DEFAULT NULL COMMENT '物流承运商',
    `tracking_number` VARCHAR(100) DEFAULT NULL COMMENT '物流追踪号',
    `shipping_method` VARCHAR(50) DEFAULT NULL COMMENT '发货方式',
    `shipping_cost` DECIMAL(12,4) NOT NULL DEFAULT 0 COMMENT '运费',
    `currency` VARCHAR(10) NOT NULL DEFAULT 'USD' COMMENT '币种',
    `recipient_name` VARCHAR(100) DEFAULT NULL COMMENT '收件人姓名',
    `recipient_address` TEXT DEFAULT NULL COMMENT '收件人地址',
    `recipient_phone` VARCHAR(50) DEFAULT NULL COMMENT '收件人电话',
    `shipped_at` DATETIME DEFAULT NULL COMMENT '发货时间',
    `delivered_at` DATETIME DEFAULT NULL COMMENT '签收时间',
    `remark` TEXT DEFAULT NULL COMMENT '备注',
    `created_by` BIGINT UNSIGNED DEFAULT NULL COMMENT '创建人',
    `updated_by` BIGINT UNSIGNED DEFAULT NULL COMMENT '更新人',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',

    UNIQUE KEY `uk_shipment_number` (`shipment_number`),
    INDEX `idx_order_number` (`order_number`),
    INDEX `idx_warehouse_id` (`warehouse_id`),
    INDEX `idx_status` (`status`),
    INDEX `idx_marketplace` (`marketplace`),
    INDEX `idx_tracking_number` (`tracking_number`),
    INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='发货单表';
-- ============================================
-- 发货单明细表
-- 遵循 erp-schema 规范
-- ============================================

USE `am-erp`;

CREATE TABLE IF NOT EXISTS `shipment_items` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT '发货单明细ID',
    `shipment_id` BIGINT UNSIGNED NOT NULL COMMENT '发货单ID',
    `sku_id` BIGINT UNSIGNED NOT NULL COMMENT 'SKU ID',
    `qty_ordered` INT NOT NULL DEFAULT 0 COMMENT '订单数量',
    `qty_shipped` INT NOT NULL DEFAULT 0 COMMENT '发货数量',
    `unit_price` DECIMAL(12,4) NOT NULL DEFAULT 0 COMMENT '单价',
    `currency` VARCHAR(10) NOT NULL DEFAULT 'USD' COMMENT '币种',
    `subtotal` DECIMAL(12,4) NOT NULL DEFAULT 0 COMMENT '小计金额',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',

    INDEX `idx_shipment_id` (`shipment_id`),
    INDEX `idx_sku_id` (`sku_id`),

    CONSTRAINT `fk_shipment_items_shipment_id` FOREIGN KEY (`shipment_id`) REFERENCES `shipments`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='发货单明细表';
-- Finance Module Tables
-- Created: 2026-01-14
-- Purpose: Financial management including cash ledger and costing snapshots

-- ============================================================================
-- 1. cash_ledger - 现金流水表
-- ============================================================================
CREATE TABLE IF NOT EXISTS `cash_ledger` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键',
  `trace_id` VARCHAR(64) NOT NULL COMMENT '追踪ID',

  -- 流水信息
  `ledger_type` ENUM('INCOME', 'EXPENSE') NOT NULL COMMENT '流水类型: INCOME-收入, EXPENSE-支出',
  `category` VARCHAR(50) NOT NULL COMMENT '类别: SALES_REVENUE(销售收入), PURCHASE_COST(采购成本), SHIPPING_FEE(运费), PACKAGING_COST(包装成本), OTHER_INCOME(其他收入), OTHER_EXPENSE(其他支出)',
  `amount` DECIMAL(15,2) NOT NULL COMMENT '金额',
  `currency` VARCHAR(10) NOT NULL DEFAULT 'CNY' COMMENT '货币',

  -- 关联单据
  `reference_type` VARCHAR(50) NULL COMMENT '关联单据类型: PURCHASE_ORDER, SHIPMENT, MANUAL等',
  `reference_id` BIGINT UNSIGNED NULL COMMENT '关联单据ID',

  -- 详细信息
  `description` TEXT NULL COMMENT '说明',
  `occurred_at` DATETIME NOT NULL COMMENT '发生日期',

  -- 审计字段
  `created_by` BIGINT UNSIGNED NOT NULL COMMENT '创建人',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',

  PRIMARY KEY (`id`),
  INDEX `idx_trace_id` (`trace_id`),
  INDEX `idx_ledger_type` (`ledger_type`),
  INDEX `idx_category` (`category`),
  INDEX `idx_occurred_at` (`occurred_at`),
  INDEX `idx_reference` (`reference_type`, `reference_id`),
  INDEX `idx_created_by` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='现金流水表';

-- ============================================================================
-- 2. costing_snapshots - 成本快照表
-- ============================================================================
CREATE TABLE IF NOT EXISTS `costing_snapshots` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键',
  `trace_id` VARCHAR(64) NOT NULL COMMENT '追踪ID',

  -- SKU 信息
  `sku_id` BIGINT UNSIGNED NOT NULL COMMENT 'SKU ID',

  -- 成本信息
  `cost_type` ENUM('PURCHASE', 'LANDED', 'AVERAGE') NOT NULL COMMENT '成本类型: PURCHASE-采购成本, LANDED-到岸成本, AVERAGE-平均成本',
  `unit_cost` DECIMAL(15,4) NOT NULL COMMENT '单位成本',
  `currency` VARCHAR(10) NOT NULL DEFAULT 'CNY' COMMENT '货币',

  -- 有效期
  `effective_from` DATETIME NOT NULL COMMENT '生效日期',
  `effective_to` DATETIME NULL COMMENT '失效日期 (NULL表示当前有效)',

  -- 详细信息
  `notes` TEXT NULL COMMENT '备注',

  -- 审计字段
  `created_by` BIGINT UNSIGNED NOT NULL COMMENT '创建人',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',

  PRIMARY KEY (`id`),
  INDEX `idx_trace_id` (`trace_id`),
  INDEX `idx_sku_id` (`sku_id`),
  INDEX `idx_cost_type` (`cost_type`),
  INDEX `idx_sku_cost_from` (`sku_id`, `cost_type`, `effective_from`),
  INDEX `idx_sku_cost_to` (`sku_id`, `cost_type`, `effective_to`),
  INDEX `idx_created_by` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='成本快照表';

-- ============================================================================
-- Sample Data (Optional)
-- ============================================================================

-- 示例：插入一条采购成本记录
-- INSERT INTO `cash_ledger` (`trace_id`, `ledger_type`, `category`, `amount`, `currency`, `reference_type`, `reference_id`, `description`, `occurred_at`, `created_by`)
-- VALUES ('example-trace-001', 'EXPENSE', 'PURCHASE_COST', 1500.00, 'CNY', 'PURCHASE_ORDER', 1, '采购订单 PO-20260114-0001 成本', NOW(), 1);

-- 示例：插入一条 SKU 成本快照
-- INSERT INTO `costing_snapshots` (`trace_id`, `sku_id`, `cost_type`, `unit_cost`, `currency`, `effective_from`, `effective_to`, `notes`, `created_by`)
-- VALUES ('example-trace-002', 1, 'PURCHASE', 25.5000, 'CNY', NOW(), NULL, '最新采购单价', 1);
-- Packaging Module Tables
-- Created: 2026-01-14
-- Purpose: Packaging materials management and usage tracking

-- ============================================================================
-- 1. packaging_items - 包装材料主数据表
-- ============================================================================
CREATE TABLE IF NOT EXISTS `packaging_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键',
  `trace_id` VARCHAR(64) NOT NULL COMMENT '追踪ID',

  -- 基本信息
  `item_code` VARCHAR(50) NOT NULL COMMENT '物料编码',
  `item_name` VARCHAR(100) NOT NULL COMMENT '物料名称',
  `category` VARCHAR(50) NOT NULL COMMENT '类别: BOX(纸箱), BAG(包装袋), TAPE(胶带), LABEL(标签), BUBBLE_WRAP(气泡膜), FILLER(填充物), OTHER(其他)',
  `specification` VARCHAR(200) NULL COMMENT '规格描述',

  -- 成本信息
  `unit_cost` DECIMAL(10,4) NOT NULL DEFAULT 0.0000 COMMENT '单位成本',
  `currency` VARCHAR(10) NOT NULL DEFAULT 'CNY' COMMENT '货币',
  `unit` VARCHAR(20) NOT NULL DEFAULT 'PCS' COMMENT '单位: PCS(个), ROLL(卷), METER(米), KG(千克)等',

  -- 库存信息
  `quantity_on_hand` DECIMAL(15,4) NOT NULL DEFAULT 0.0000 COMMENT '库存数量',
  `reorder_point` DECIMAL(15,4) NULL COMMENT '补货点',
  `reorder_quantity` DECIMAL(15,4) NULL COMMENT '建议补货数量',

  -- 供应商信息
  `supplier_name` VARCHAR(100) NULL COMMENT '供应商名称',
  `supplier_contact` VARCHAR(100) NULL COMMENT '供应商联系方式',

  -- 状态
  `status` ENUM('ACTIVE', 'INACTIVE') NOT NULL DEFAULT 'ACTIVE' COMMENT '状态',
  `notes` TEXT NULL COMMENT '备注',

  -- 审计字段
  `created_by` BIGINT UNSIGNED NOT NULL COMMENT '创建人',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',

  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_item_code` (`item_code`),
  INDEX `idx_trace_id` (`trace_id`),
  INDEX `idx_category` (`category`),
  INDEX `idx_status` (`status`),
  INDEX `idx_item_name` (`item_name`),
  INDEX `idx_created_by` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='包装材料主数据表';

-- ============================================================================
-- 2. packaging_ledger - 包装材料流水表
-- ============================================================================
CREATE TABLE IF NOT EXISTS `packaging_ledger` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键',
  `trace_id` VARCHAR(64) NOT NULL COMMENT '追踪ID',

  -- 包装物料信息
  `packaging_item_id` BIGINT UNSIGNED NOT NULL COMMENT '包装物料ID',

  -- 流水信息
  `transaction_type` ENUM('IN', 'OUT', 'ADJUSTMENT') NOT NULL COMMENT '流水类型: IN-入库, OUT-出库, ADJUSTMENT-调整',
  `quantity` DECIMAL(15,4) NOT NULL COMMENT '数量（正数表示入库，负数表示出库）',
  `unit_cost` DECIMAL(10,4) NOT NULL DEFAULT 0.0000 COMMENT '单位成本',
  `total_cost` DECIMAL(15,2) GENERATED ALWAYS AS (ABS(quantity) * unit_cost) STORED COMMENT '总成本（自动计算）',

  -- 库存快照
  `quantity_before` DECIMAL(15,4) NOT NULL COMMENT '操作前库存',
  `quantity_after` DECIMAL(15,4) NOT NULL COMMENT '操作后库存',

  -- 关联单据
  `reference_type` VARCHAR(50) NULL COMMENT '关联单据类型: SHIPMENT(发货单), PURCHASE_ORDER(采购单), MANUAL(手工调整)等',
  `reference_id` BIGINT UNSIGNED NULL COMMENT '关联单据ID',

  -- 详细信息
  `occurred_at` DATETIME NOT NULL COMMENT '发生日期',
  `notes` TEXT NULL COMMENT '备注',

  -- 审计字段
  `created_by` BIGINT UNSIGNED NOT NULL COMMENT '创建人',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',

  PRIMARY KEY (`id`),
  INDEX `idx_trace_id` (`trace_id`),
  INDEX `idx_packaging_item_id` (`packaging_item_id`),
  INDEX `idx_transaction_type` (`transaction_type`),
  INDEX `idx_occurred_at` (`occurred_at`),
  INDEX `idx_reference` (`reference_type`, `reference_id`),
  INDEX `idx_created_by` (`created_by`),
  FOREIGN KEY (`packaging_item_id`) REFERENCES `packaging_items`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='包装材料流水表';

-- ============================================================================
-- Sample Data (Optional)
-- ============================================================================

-- 示例：插入包装材料
-- INSERT INTO `packaging_items` (`trace_id`, `item_code`, `item_name`, `category`, `specification`, `unit_cost`, `unit`, `quantity_on_hand`, `reorder_point`, `reorder_quantity`, `supplier_name`, `created_by`)
-- VALUES
-- ('PKG-20260114-0001', 'BOX-001', '小号纸箱', 'BOX', '20x15x10cm', 2.5000, 'PCS', 500.0000, 100.0000, 200.0000, '顺丰包装', 1),
-- ('PKG-20260114-0002', 'TAPE-001', '封箱胶带', 'TAPE', '48mm x 50m', 3.8000, 'ROLL', 100.0000, 20.0000, 50.0000, '3M', 1),
-- ('PKG-20260114-0003', 'BUBBLE-001', '气泡膜', 'BUBBLE_WRAP', '宽60cm', 15.0000, 'METER', 1000.0000, 200.0000, 500.0000, '顺丰包装', 1);

-- 示例：插入包装流水（入库）
-- INSERT INTO `packaging_ledger` (`trace_id`, `packaging_item_id`, `transaction_type`, `quantity`, `unit_cost`, `quantity_before`, `quantity_after`, `occurred_at`, `created_by`)
-- VALUES ('PKG-IN-20260114-0001', 1, 'IN', 200.0000, 2.5000, 500.0000, 700.0000, NOW(), 1);
-- Catalog Module Tables
-- 产品目录模块表
USE `am-erp`;

-- 供应商表
CREATE TABLE IF NOT EXISTS `suppliers` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT '供应商ID',
  `name` VARCHAR(200) NOT NULL COMMENT '供应商名称',
  `contact_person` VARCHAR(100) NULL COMMENT '联系人姓名',
  `phone` VARCHAR(50) NULL COMMENT '联系电话',
  `email` VARCHAR(100) NULL COMMENT '邮箱',
  `address` TEXT NULL COMMENT '地址',
  `status` ENUM('ACTIVE', 'DISABLED') NOT NULL DEFAULT 'ACTIVE' COMMENT '状态',
  `remark` TEXT NULL COMMENT '备注',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  INDEX `idx_name` (`name`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='供应商表';

-- SKU表
CREATE TABLE IF NOT EXISTS `skus` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT 'SKU ID',
  `seller_sku` VARCHAR(100) NOT NULL COMMENT '卖家SKU',
  `asin` VARCHAR(20) NOT NULL COMMENT 'ASIN',
  `title` VARCHAR(500) NOT NULL COMMENT '产品标题',
  `fnsku` VARCHAR(20) NULL COMMENT 'FNSKU',
  `marketplace` ENUM('US', 'CA', 'AU', 'UK', 'DE', 'JP') NOT NULL COMMENT '站点',
  `supplier_id` BIGINT UNSIGNED NULL COMMENT '供应商ID',
  `unit_cost` DECIMAL(15,4) NULL COMMENT '单位成本',
  `weight` DECIMAL(10,2) NULL COMMENT '重量(kg)',
  `dimensions` VARCHAR(100) NULL COMMENT '尺寸(LxWxH cm)',
  `status` ENUM('ACTIVE', 'INACTIVE', 'DISCONTINUED') NOT NULL DEFAULT 'ACTIVE' COMMENT '状态',
  `image_url` VARCHAR(500) NULL COMMENT '主图链接',
  `images` JSON NULL COMMENT '产品图片数组（JSON格式，最多10张）',
  `remark` TEXT NULL COMMENT '备注',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  UNIQUE KEY `uk_seller_sku_marketplace` (`seller_sku`, `marketplace`),
  INDEX `idx_asin` (`asin`),
  INDEX `idx_marketplace` (`marketplace`),
  INDEX `idx_supplier_id` (`supplier_id`),
  INDEX `idx_status` (`status`),
  CONSTRAINT `fk_skus_supplier_id` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='SKU表';

-- Listing表 (Parent ASIN / 父体)
CREATE TABLE IF NOT EXISTS `listings` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT '父体ID',
  `parent_asin` VARCHAR(20) NOT NULL COMMENT 'Parent ASIN',
  `title` VARCHAR(500) NOT NULL COMMENT '产品标题',
  `marketplace` ENUM('US', 'CA', 'AU', 'UK', 'DE', 'JP') NOT NULL COMMENT '站点',
  `brand` VARCHAR(100) NULL COMMENT '品牌',
  `category` VARCHAR(200) NULL COMMENT '类目',
  `status` ENUM('ACTIVE', 'INACTIVE', 'DISCONTINUED') NOT NULL DEFAULT 'ACTIVE' COMMENT '状态',
  `image_url` VARCHAR(500) NULL COMMENT '主图链接',
  `remark` TEXT NULL COMMENT '备注',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  UNIQUE KEY `uk_parent_asin_marketplace` (`parent_asin`, `marketplace`),
  INDEX `idx_marketplace` (`marketplace`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Listing表（父体）';
