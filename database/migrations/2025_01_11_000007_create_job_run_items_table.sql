-- ============================================
-- 任务执行明细表
-- 遵循 erp-schema + erp-logging 规范
-- ============================================

CREATE TABLE IF NOT EXISTS job_run_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT '明细ID',
    job_run_id BIGINT UNSIGNED NOT NULL COMMENT '任务执行ID',
    `row_number` INT UNSIGNED DEFAULT NULL COMMENT '行号（CSV行号、数据行号等）',
    status ENUM('SUCCESS', 'FAILED', 'SKIPPED') NOT NULL COMMENT '处理状态',
    item_data JSON DEFAULT NULL COMMENT '行数据摘要（关键字段，不存完整数据）',
    error_message TEXT DEFAULT NULL COMMENT '错误信息',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',

    INDEX idx_job_run_id (job_run_id),
    INDEX idx_status (status),
    INDEX idx_job_status (job_run_id, status),
    INDEX idx_created_at (created_at),

    CONSTRAINT fk_job_run_items_job_run_id FOREIGN KEY (job_run_id) REFERENCES job_runs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='任务执行明细表（失败行、错误行、跳过行记录）';

-- 注意：此表可能数据量较大（每次导入可能产生数千条），建议：
-- 1. 只记录失败/跳过行（成功行不记录）
-- 2. 定期清理历史任务的明细
