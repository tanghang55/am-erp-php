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
