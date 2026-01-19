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
