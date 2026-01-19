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
