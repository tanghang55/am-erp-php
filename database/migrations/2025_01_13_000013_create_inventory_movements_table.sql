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
