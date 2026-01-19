-- 为skus表添加多图片支持
-- 添加images JSON字段存储多个图片URL数组
-- 保留image_url作为主图（向后兼容）

USE `am-erp`;

ALTER TABLE `skus`
ADD COLUMN `images` JSON NULL COMMENT '产品图片数组（JSON格式，最多10张）' AFTER `image_url`;

-- 为JSON字段添加注释说明
-- images字段格式示例: ["http://xxx.com/img1.jpg", "http://xxx.com/img2.jpg"]
-- 业务规则：
-- 1. 最多存储10张图片
-- 2. images[0] 应该与 image_url 保持同步（主图）
-- 3. 前端展示时优先使用 images 数组，兼容旧数据使用 image_url
