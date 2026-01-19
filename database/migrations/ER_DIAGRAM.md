# 数据库 ER 图

## 表关系概览

```
┌─────────────────────────────────────────────────────────────────┐
│                        Identity & Auth                          │
└─────────────────────────────────────────────────────────────────┘

         ┌──────────┐
         │  users   │
         │----------|
         │ id (PK)  │
         │ username │
         │ password │
         │ status   │
         └────┬─────┘
              │
              │ 1:N
              │
         ┌────▼──────────┐
         │  user_roles   │
         │---------------|
         │ id (PK)       │
         │ user_id (FK)  │───┐
         │ role_id (FK)  │   │
         └───────────────┘   │
              │              │
              │ N:1          │
              │              │
         ┌────▼─────┐        │
         │  roles   │        │
         │----------|        │
         │ id (PK)  │        │
         │ name     │        │
         └──────────┘        │
                             │
┌────────────────────────────┼────────────────────────────────────┐
│                  Observability & Logging                        │
└────────────────────────────┼────────────────────────────────────┘
                             │
         ┌───────────────────┘
         │
         │ user_id (FK, optional)
         │
    ┌────▼─────────────┐
    │   audit_logs     │  ← 记录"谁做了什么"
    │------------------|
    │ id (PK)          │
    │ trace_id         │
    │ user_id (FK)     │
    │ module           │
    │ action           │
    │ entity_type      │
    │ entity_id        │
    │ changes (JSON)   │
    └──────────────────┘

    ┌──────────────────┐
    │  system_logs     │  ← 记录"系统错误/警告"
    │------------------|
    │ id (PK)          │
    │ trace_id         │
    │ level            │
    │ module           │
    │ message          │
    │ context (JSON)   │
    │ exception        │
    └──────────────────┘

    ┌──────────────────┐
    │   job_runs       │  ← 记录"任务执行"
    │------------------|
    │ id (PK)          │
    │ trace_id         │
    │ job_type         │
    │ status           │
    │ total_rows       │
    │ success_rows     │
    │ failed_rows      │
    │ created_by (FK)  │───────┐
    └────┬─────────────┘        │
         │                      │
         │ 1:N                  │
         │                      │
    ┌────▼──────────────┐       │
    │ job_run_items     │       │
    │-------------------|       │
    │ id (PK)           │       │
    │ job_run_id (FK)   │       │
    │ row_number        │       │
    │ status            │       │
    │ error_message     │       │
    └───────────────────┘       │
                                │
                         ┌──────┘
                         │
                    (refers to users.id)
```

## 表详情

### 1️⃣ Identity & Auth 模块

#### `users` - 用户表
- **主键**: `id`
- **唯一键**: `username`
- **索引**: `email`, `status`, `created_at`
- **关联**:
  - 通过 `user_roles` 与 `roles` 多对多关联
  - 被 `audit_logs.user_id` 引用（可选）
  - 被 `job_runs.created_by` 引用（可选）

#### `roles` - 角色表
- **主键**: `id`
- **唯一键**: `name`
- **默认角色**: ADMIN, OPERATOR, VIEWER
- **关联**: 通过 `user_roles` 与 `users` 多对多关联

#### `user_roles` - 用户角色关联表
- **主键**: `id`
- **唯一键**: `(user_id, role_id)` 组合
- **外键**:
  - `user_id` → `users.id` (CASCADE DELETE)
  - `role_id` → `roles.id` (CASCADE DELETE)

---

### 2️⃣ Observability 模块

#### `audit_logs` - 审计日志表
- **主键**: `id`
- **索引**:
  - `trace_id` - 全链路追踪
  - `user_id` - 操作人
  - `module` - 业务模块
  - `(entity_type, entity_id)` - 实体定位
  - `created_at` - 时间范围查询
- **外键**: `user_id` → `users.id` (可为 NULL)
- **用途**: 记录所有重要业务操作（创建、修改、删除、导入等）

#### `system_logs` - 系统日志表
- **主键**: `id`
- **索引**:
  - `trace_id` - 全链路追踪
  - `level` - 日志级别筛选
  - `module` - 模块筛选
  - `created_at` - 时间范围
  - `(level, created_at)` - 组合查询（查错误日志）
- **用途**: 记录系统级错误、警告、调试信息
- **注意**: 数据量大，需定期清理

#### `job_runs` - 任务执行记录表
- **主键**: `id`
- **索引**:
  - `trace_id` - 全链路追踪
  - `job_type` - 任务类型
  - `status` - 任务状态
  - `created_by` - 执行人
  - `(status, job_type)` - 组合查询
- **关联**:
  - 被 `job_run_items` 引用（1:N）
  - 引用 `users.created_by`（可选）
- **用途**: 记录导入、对账、计算等长任务的执行情况

#### `job_run_items` - 任务执行明细表
- **主键**: `id`
- **索引**:
  - `job_run_id` - 所属任务
  - `status` - 处理状态
  - `(job_run_id, status)` - 组合查询
- **外键**: `job_run_id` → `job_runs.id` (CASCADE DELETE)
- **用途**: 记录任务的失败行、错误行详情
- **优化**: 建议只记录失败/跳过行，成功行不记录

---

## 核心设计原则

### 1. trace_id 全链路追踪
所有日志表都有 `trace_id` 字段，用于关联：
- 一个用户请求
- 触发的审计日志
- 产生的系统日志
- 执行的任务

**示例流程**:
```
User Request (trace_id: abc-123)
    │
    ├─> audit_logs (trace_id: abc-123) - 记录用户导入操作
    │
    ├─> job_runs (trace_id: abc-123) - 记录导入任务启动
    │       │
    │       └─> job_run_items - 记录失败行
    │
    └─> system_logs (trace_id: abc-123) - 记录错误日志
```

### 2. 可追溯性
- **业务追溯**: `audit_logs` 记录谁改了什么
- **技术追溯**: `system_logs` 记录系统错误
- **任务追溯**: `job_runs` + `job_run_items` 记录长任务执行

### 3. 性能考虑
- 所有高频查询字段都有索引
- 大表（`system_logs`、`job_run_items`）建议分区或定期清理
- JSON 字段用于存储非结构化数据，避免表结构频繁变更

### 4. 数据完整性
- 外键约束确保引用完整性
- 用户删除时，`user_roles` 自动级联删除
- 任务删除时，`job_run_items` 自动级联删除
- `audit_logs` 的 `username` 冗余存储，防止用户删除后无法追溯

---

## 查询示例

### 查询用户及其角色
```sql
SELECT
    u.id,
    u.username,
    u.real_name,
    GROUP_CONCAT(r.name) AS roles
FROM users u
LEFT JOIN user_roles ur ON u.id = ur.user_id
LEFT JOIN roles r ON ur.role_id = r.id
WHERE u.status = 'ACTIVE'
GROUP BY u.id;
```

### 查询某用户的操作历史
```sql
SELECT
    created_at,
    module,
    action,
    entity_type,
    entity_id,
    changes
FROM audit_logs
WHERE user_id = 1
ORDER BY created_at DESC
LIMIT 100;
```

### 查询某个 trace_id 的完整链路
```sql
-- 审计日志
SELECT 'audit' AS type, created_at, module, action, changes
FROM audit_logs WHERE trace_id = 'abc-123'

UNION ALL

-- 系统日志
SELECT 'system' AS type, created_at, module, message, context
FROM system_logs WHERE trace_id = 'abc-123'

UNION ALL

-- 任务执行
SELECT 'job' AS type, created_at, job_type, status, output_summary
FROM job_runs WHERE trace_id = 'abc-123'

ORDER BY created_at;
```

### 查询最近失败的任务
```sql
SELECT
    jr.id,
    jr.job_type,
    jr.job_name,
    jr.started_at,
    jr.finished_at,
    jr.error_message,
    COUNT(jri.id) AS failed_items
FROM job_runs jr
LEFT JOIN job_run_items jri ON jr.id = jri.job_run_id AND jri.status = 'FAILED'
WHERE jr.status = 'FAILED'
GROUP BY jr.id
ORDER BY jr.finished_at DESC
LIMIT 20;
```

### 查询系统错误（最近24小时）
```sql
SELECT
    created_at,
    module,
    message,
    exception
FROM system_logs
WHERE level = 'ERROR'
  AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
ORDER BY created_at DESC;
```

---

## 扩展建议

### 下一步要添加的表

1. **配置表** (`settings`)
   - 系统配置（erp-config Skill）
   - 覆盖优先级：SKU > LISTING > SITE > GLOBAL

2. **业务表**（按 DDD 模块）:
   - **Catalog**: `sites`, `listings`, `skus`, `listing_skus`, `suppliers`
   - **Inventory**: `inventory_balances`, `inventory_movements`
   - **Procurement**: `purchase_orders`, `purchase_order_items`
   - **Shipping**: `shipments`, `shipment_items`, `shipment_events`
   - **Packaging**: `packaging_items`, `packaging_ledger`
   - **Finance**: `cash_ledger`, `costing_snapshots`
   - **Imports**: `report_imports`, `import_errors`

所有业务表都应该关联到这些基础表：
- `created_by` / `updated_by` → `users.id`
- 重要操作写 `audit_logs`
- 长任务写 `job_runs`
- 错误写 `system_logs`
