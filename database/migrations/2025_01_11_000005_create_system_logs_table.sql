-- ============================================
-- 系统日志表（技术日志）
-- 遵循 erp-schema + erp-logging 规范
-- ============================================

CREATE TABLE IF NOT EXISTS system_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT '日志ID',
    trace_id VARCHAR(64) NOT NULL COMMENT '追踪ID（全链路追踪，必填）',
    level ENUM('DEBUG', 'INFO', 'WARN', 'ERROR') NOT NULL DEFAULT 'INFO' COMMENT '日志级别',
    module VARCHAR(50) NOT NULL COMMENT '模块名（与审计日志保持一致）',
    message TEXT NOT NULL COMMENT '日志消息',
    context JSON DEFAULT NULL COMMENT '上下文数据（请求参数、中间结果、变量状态等）',
    exception TEXT DEFAULT NULL COMMENT '异常堆栈（ERROR级别时记录）',
    file VARCHAR(255) DEFAULT NULL COMMENT '触发日志的文件路径',
    line INT DEFAULT NULL COMMENT '触发日志的行号',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '日志时间',
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',

    INDEX idx_trace_id (trace_id),
    INDEX idx_level (level),
    INDEX idx_module (module),
    INDEX idx_created_at (created_at),
    INDEX idx_level_created (level, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='系统日志表（错误、警告、调试信息）';

-- 注意：此表数据量可能很大，建议定期清理或分区
-- 清理策略示例：DELETE FROM system_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY);
