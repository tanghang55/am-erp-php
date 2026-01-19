-- ============================================
-- 系统设置菜单
-- ============================================

INSERT INTO menus (
    parent_id,
    name,
    title,
    title_en,
    path,
    icon,
    sort_order,
    permission_name,
    status,
    created_at,
    updated_at
)
SELECT
    parent.id,
    'system-settings',
    '系统设置',
    'System Settings',
    '/system/settings',
    'Setting',
    20,
    NULL,
    'ACTIVE',
    NOW(),
    NOW()
FROM menus parent
WHERE parent.name = 'system'
  AND NOT EXISTS (SELECT 1 FROM menus WHERE name = 'system-settings')
LIMIT 1;
