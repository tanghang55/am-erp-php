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
