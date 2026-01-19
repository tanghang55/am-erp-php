# 数据库迁移执行指南

## ⚠️ 重要提醒

**MySQL数据库运行在本机Windows，不在Docker容器内！**

请在**本机Windows**上执行所有数据库迁移命令。

## 数据库连接信息

- **主机**: localhost (本机)
- **端口**: 3306
- **数据库**: am-erp
- **用户名**: root
- **密码**: 321456

## 执行迁移

### 方式一：使用MySQL命令行（推荐）

在Windows命令提示符或PowerShell中执行：

```bash
# 进入迁移文件目录
cd D:\work\docker-compose-php\app\erp\am-erp-php\database\migrations

# 执行完整迁移（创建所有表）
mysql -u root -p321456 am-erp < all_migrations.sql

# 或者单独执行Shipping模块的迁移
mysql -u root -p321456 am-erp < 2026_01_13_000015_create_shipments_table.sql
mysql -u root -p321456 am-erp < 2026_01_13_000016_create_shipment_items_table.sql
```

### 方式二：使用MySQL Workbench

1. 打开 MySQL Workbench
2. 连接到本地数据库（root/321456）
3. 选择 `am-erp` 数据库
4. 打开SQL文件：
   - `File` → `Open SQL Script`
   - 选择 `all_migrations.sql`
5. 点击执行按钮（闪电图标）

### 方式三：使用phpMyAdmin

1. 访问 phpMyAdmin
2. 选择 `am-erp` 数据库
3. 点击 `SQL` 选项卡
4. 复制粘贴迁移文件内容或导入文件
5. 点击执行

## 验证迁移成功

执行以下SQL查询验证表是否创建成功：

```sql
-- 查看所有表
SHOW TABLES;

-- 查看shipments表结构
DESCRIBE shipments;

-- 查看shipment_items表结构
DESCRIBE shipment_items;
```

应该能看到以下表：
- ✅ users
- ✅ roles
- ✅ user_roles
- ✅ audit_logs
- ✅ system_logs
- ✅ job_runs
- ✅ job_run_items
- ✅ purchase_orders
- ✅ purchase_order_items
- ✅ warehouses
- ✅ inventory_balances
- ✅ inventory_movements
- ✅ shipments
- ✅ shipment_items
- ✅ skus
- ✅ suppliers
- ✅ listings
- ✅ listing_sku_bindings

## 迁移文件说明

| 文件 | 说明 | 状态 |
|------|------|------|
| `all_migrations.sql` | 包含所有表的完整迁移 | 推荐使用 |
| `2025_01_11_000001_create_users_table.sql` | 用户表 | ✅ |
| `2025_01_11_000002_create_roles_table.sql` | 角色表 | ✅ |
| ... | ... | ... |
| `2026_01_13_000015_create_shipments_table.sql` | 发货单表 | ⚠️ 最新 |
| `2026_01_13_000016_create_shipment_items_table.sql` | 发货单明细表 | ⚠️ 最新 |

## 常见问题

### Q: 提示"Access denied"
A: 检查密码是否正确（321456），确保MySQL服务正在运行

### Q: 提示"Database not found"
A: 先创建数据库：
```sql
CREATE DATABASE IF NOT EXISTS `am-erp` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### Q: 表已存在错误
A: 使用 `DROP TABLE IF EXISTS` 或手动删除表后重新执行

### Q: 如何回滚迁移？
A: 手动删除表：
```sql
DROP TABLE IF EXISTS shipment_items;
DROP TABLE IF EXISTS shipments;
```

## 联系方式

如有问题，请查看项目文档：
- `ERP_PROJECT_GUIDE.md` - 完整项目指南
- `CLAUDE.md` - 开发说明
