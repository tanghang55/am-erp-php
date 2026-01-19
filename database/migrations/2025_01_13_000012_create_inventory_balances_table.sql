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
