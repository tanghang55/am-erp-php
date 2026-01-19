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
