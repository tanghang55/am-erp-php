-- ============================================
-- Menus: add English title field
-- ============================================

ALTER TABLE `menus`
  ADD COLUMN `title_en` VARCHAR(100) NULL COMMENT '菜单英文标题' AFTER `title`;
