-- ============================================
-- 任务执行记录表
-- 遵循 erp-schema + erp-logging 规范
-- ============================================

CREATE TABLE IF NOT EXISTS job_runs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT '任务执行ID',
    trace_id VARCHAR(64) NOT NULL COMMENT '追踪ID（全链路追踪）',
    job_type VARCHAR(50) NOT NULL COMMENT '任务类型（IMPORT/RECONCILE/REPLENISH_CALC/COST_CALC等）',
    job_name VARCHAR(100) NOT NULL COMMENT '任务名称（描述性名称）',
    status ENUM('PENDING', 'RUNNING', 'SUCCESS', 'FAILED', 'CANCELLED') NOT NULL DEFAULT 'PENDING' COMMENT '执行状态',
    started_at DATETIME DEFAULT NULL COMMENT '开始时间',
    finished_at DATETIME DEFAULT NULL COMMENT '结束时间',
    duration_ms INT UNSIGNED DEFAULT NULL COMMENT '耗时（毫秒）',
    total_rows INT UNSIGNED DEFAULT NULL COMMENT '总行数',
    success_rows INT UNSIGNED DEFAULT NULL COMMENT '成功行数',
    failed_rows INT UNSIGNED DEFAULT NULL COMMENT '失败行数',
    input_summary JSON DEFAULT NULL COMMENT '输入摘要（文件名、参数、配置等）',
    output_summary JSON DEFAULT NULL COMMENT '输出摘要（结果统计、关键指标）',
    error_message TEXT DEFAULT NULL COMMENT '错误信息',
    created_by BIGINT UNSIGNED DEFAULT NULL COMMENT '创建人ID（手动触发时记录）',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',

    INDEX idx_trace_id (trace_id),
    INDEX idx_job_type (job_type),
    INDEX idx_status (status),
    INDEX idx_created_by (created_by),
    INDEX idx_created_at (created_at),
    INDEX idx_status_type (status, job_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='任务执行记录表（导入、对账、计算等长任务）';
