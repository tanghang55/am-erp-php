-- ============================================
-- 补充状态值标签（用于日志/提示显示）
-- ============================================

INSERT INTO field_labels (label_key, labels) VALUES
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
