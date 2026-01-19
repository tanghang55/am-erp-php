-- ============================================
-- 初始化数据
-- 默认角色 + 管理员用户
-- ============================================

-- 插入默认角色
INSERT INTO roles (name, display_name, description) VALUES
('ADMIN', '管理员', '系统管理员，拥有所有权限'),
('OPERATOR', '操作员', '日常操作人员，可执行导入、采购、发货等操作'),
('VIEWER', '查看者', '只读权限，可查看报表和数据')
ON DUPLICATE KEY UPDATE
    display_name = VALUES(display_name),
    description = VALUES(description);

-- 插入默认管理员用户
-- 密码：admin123
-- bcrypt hash（PHP: password_hash('admin123', PASSWORD_BCRYPT)）
INSERT INTO users (username, password_hash, real_name, email, status) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '系统管理员', 'admin@example.com', 'ACTIVE')
ON DUPLICATE KEY UPDATE
    real_name = VALUES(real_name),
    email = VALUES(email);

-- 关联管理员角色
-- 使用子查询确保角色存在
INSERT INTO user_roles (user_id, role_id)
SELECT u.id, r.id
FROM users u
CROSS JOIN roles r
WHERE u.username = 'admin' AND r.name = 'ADMIN'
ON DUPLICATE KEY UPDATE user_id = VALUES(user_id);

-- 写入审计日志（记录初始化操作）
INSERT INTO audit_logs (
    trace_id,
    user_id,
    username,
    module,
    action,
    entity_type,
    entity_id,
    changes
) VALUES (
    UUID(),
    NULL,
    'SYSTEM',
    'Identity',
    'INIT',
    'User',
    '1',
    JSON_OBJECT('message', 'System initialized with default admin user')
);
