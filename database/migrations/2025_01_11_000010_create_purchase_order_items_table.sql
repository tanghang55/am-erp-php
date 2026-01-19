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
