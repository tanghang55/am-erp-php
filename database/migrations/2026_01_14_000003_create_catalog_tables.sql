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
