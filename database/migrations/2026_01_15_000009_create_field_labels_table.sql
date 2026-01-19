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
