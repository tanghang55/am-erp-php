# Database Migrations

## 概述

本目录包含 ERP 系统的数据库迁移 SQL 文件（用户、权限、审计、日志）。

## 执行方式（推荐：原生 SQL）

按照 **erp-evolution** 的 **Framework First Rule**，数据库迁移有两种正确方式：

### ✅ 方式一：原生 SQL（推荐）

直接使用 MySQL 客户端执行 SQL 文件。

#### 从宿主机执行（Windows）

```bash
# 单个文件
mysql -h127.0.0.1 -uroot -p321456 am-erp < 2025_01_11_000001_create_users_table.sql

# 所有文件（合并版）
mysql -h127.0.0.1 -uroot -p321456 am-erp < all_migrations.sql

# 按顺序执行所有文件
for %f in (2025_01_11_*.sql) do mysql -h127.0.0.1 -uroot -p321456 am-erp < %f
```

#### 从 Linux/Mac 执行

```bash
# 单个文件
mysql -h127.0.0.1 -uroot -p321456 am-erp < 2025_01_11_000001_create_users_table.sql

# 所有文件（合并版）
mysql -h127.0.0.1 -uroot -p321456 am-erp < all_migrations.sql

# 按顺序执行所有文件
for file in 2025_01_11_*.sql; do
  mysql -h127.0.0.1 -uroot -p321456 am-erp < "$file"
done
```

#### 使用 MySQL 客户端工具

在 Navicat、HeidiSQL、phpMyAdmin、DBeaver 等工具中：
1. 连接到数据库 `am-erp`
2. 打开 `all_migrations.sql` 文件
3. 执行 SQL

---

### ✅ 方式二：Hyperf 框架迁移

使用 Hyperf 的官方迁移系统（需要先转换 SQL 为 PHP 迁移类）。

```bash
# 1. 初始化迁移系统
php bin/hyperf.php migrate:install

# 2. 生成迁移文件
php bin/hyperf.php gen:migration create_users_table

# 3. 编辑生成的迁移文件（migrations/xxxx_create_users_table.php）

# 4. 执行迁移
php bin/hyperf.php migrate

# 5. 查看迁移状态
php bin/hyperf.php migrate:status

# 6. 回滚迁移
php bin/hyperf.php migrate:rollback
```

**注意**：当前 SQL 文件是原生格式，如需使用 Hyperf 迁移，需手动转换为 PHP 类。

---

## ❌ 禁止的方式

根据 **erp-evolution** 规则，以下方式是**禁止**的：

- ❌ 不要写 PHP/Python/Node.js 脚本来执行 SQL
- ❌ 不要写自己的迁移工具/包装器
- ❌ 不要为了执行 SQL 创建中间层

**原则：要么用框架，要么用原生工具，不要自己造轮子。**

---

## 迁移文件列表

| 文件 | 说明 |
|------|------|
| `2025_01_11_000001_create_users_table.sql` | 用户表 |
| `2025_01_11_000002_create_roles_table.sql` | 角色表 |
| `2025_01_11_000003_create_user_roles_table.sql` | 用户角色关联表 |
| `2025_01_11_000004_create_audit_logs_table.sql` | 审计日志表 |
| `2025_01_11_000005_create_system_logs_table.sql` | 系统日志表 |
| `2025_01_11_000006_create_job_runs_table.sql` | 任务执行记录表 |
| `2025_01_11_000007_create_job_run_items_table.sql` | 任务执行明细表 |
| `2025_01_11_000008_insert_initial_data.sql` | 初始化数据 |
| `all_migrations.sql` | **所有迁移合并文件（推荐使用）** |

---

## 数据库连接信息

从 **erp-schema SKILL.md** 获取：

```
Host: 127.0.0.1
Port: 3306
Database: am-erp
Username: root
Password: 321456
```

---

## 验证迁移结果

### 方式一：原生 SQL 查询

```bash
# 查看所有表
mysql -h127.0.0.1 -uroot -p321456 am-erp -e "SHOW TABLES;"

# 查看用户数据
mysql -h127.0.0.1 -uroot -p321456 am-erp -e "SELECT * FROM users;"

# 查看角色数据
mysql -h127.0.0.1 -uroot -p321456 am-erp -e "SELECT * FROM roles;"
```

### 方式二：在 MySQL 客户端工具中

执行以下查询：

```sql
-- 查看表
SHOW TABLES;

-- 查看角色（应该有 3 条）
SELECT * FROM roles;

-- 查看管理员用户（应该有 1 条）
SELECT * FROM users WHERE username = 'admin';

-- 查看用户角色关联
SELECT u.username, r.name as role_name
FROM user_roles ur
JOIN users u ON ur.user_id = u.id
JOIN roles r ON ur.role_id = r.id;
```

### 预期结果

```
✓ 7 张表创建成功
✓ 3 个角色：ADMIN, OPERATOR, VIEWER
✓ 1 个管理员用户：admin (密码: admin123)
✓ admin 用户已关联 ADMIN 角色
```

---

## 初始化数据

迁移完成后，系统会自动创建：

### 默认角色

- **ADMIN** - 管理员（所有权限）
- **OPERATOR** - 操作员（日常操作）
- **VIEWER** - 查看者（只读）

### 默认用户

- **用户名**: `admin`
- **密码**: `admin123`（bcrypt hash）
- **角色**: ADMIN

⚠️ **重要**: 首次登录后请立即修改默认密码！

---

## 设计规范

所有表遵循 **erp-schema** 规范：

- ✅ 所有表都有 `id` / `created_at` / `updated_at`
- ✅ 金额字段使用 `DECIMAL(12,4)`
- ✅ 数量字段使用 `INT`
- ✅ 状态字段使用 `ENUM`
- ✅ 所有字段都有 `COMMENT`
- ✅ 表名：`snake_case` 复数
- ✅ 外键：`xxx_id`
- ✅ 字符集：`utf8mb4`

---

## 故障排查

### 错误：Access denied

```bash
# 检查数据库配置
# 确认 erp-schema SKILL.md 中的连接信息
```

### 错误：Table already exists

```bash
# 删除已存在的表（谨慎！）
mysql -h127.0.0.1 -uroot -p321456 am-erp -e "DROP TABLE IF EXISTS job_run_items, job_runs, system_logs, audit_logs, user_roles, roles, users;"

# 重新执行迁移
mysql -h127.0.0.1 -uroot -p321456 am-erp < all_migrations.sql
```

### 错误：Unknown database 'am-erp'

```bash
# 创建数据库
mysql -h127.0.0.1 -uroot -p321456 -e "CREATE DATABASE IF NOT EXISTS \`am-erp\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

---

## 参考文档

- [erp-schema Skill](../../.claude/skills/amazon-local-erp/erp-schema/SKILL.md) - 数据库设计规范
- [erp-users Skill](../../.claude/skills/amazon-local-erp/erp-users/SKILL.md) - 用户权限规范
- [erp-logging Skill](../../.claude/skills/amazon-local-erp/erp-logging/SKILL.md) - 日志规范
- [erp-evolution Skill](../../.claude/skills/amazon-local-erp/erp-evolution/SKILL.md) - 项目约束规则
- [ER_DIAGRAM.md](./ER_DIAGRAM.md) - 数据库 ER 图
