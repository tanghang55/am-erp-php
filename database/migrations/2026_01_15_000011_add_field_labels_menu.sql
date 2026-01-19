-- ============================================
-- 标签配置菜单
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
    'system-field-labels',
    '标签配置',
    'Label Config',
    '/system/field-labels',
    'Tickets',
    30,
    NULL,
    'ACTIVE',
    NOW(),
    NOW()
FROM menus parent
WHERE parent.name = 'system'
  AND NOT EXISTS (SELECT 1 FROM menus WHERE name = 'system-field-labels')
LIMIT 1;
