<?php

declare(strict_types=1);

namespace App\Identity\Model;

use Hyperf\DbConnection\Model\Model;

/**
 * @property int $id 日志ID
 * @property string $trace_id 追踪ID（全链路追踪）
 * @property int $user_id 操作人ID
 * @property string $username 操作人用户名（冗余，防止用户删除后无法追溯）
 * @property string $module 模块名（Catalog/Inventory/Procurement/Shipping/Packaging/Finance/Imports）
 * @property string $action 操作动作（CREATE/UPDATE/DELETE/IMPORT/BIND/RECEIVE等）
 * @property string $entity_type 实体类型（SKU/Listing/PO/Shipment/Movement等）
 * @property string $entity_id 实体ID
 * @property string $changes 变更内容（{"before": {...}, "after": {...}}）
 * @property string $ip_address IP地址（支持IPv4和IPv6）
 * @property string $user_agent User Agent
 * @property \\Carbon\\Carbon $created_at 操作时间
 * @property \\Carbon\\Carbon $updated_at 更新时间
 */
class AuditLog extends Model
{
    /**
     * The table associated with the model.
     */
    protected ?string $table = 'audit_logs';

    /**
     * The attributes that are mass assignable.
     */
    protected array $fillable = ['id', 'trace_id', 'user_id', 'username', 'module', 'action', 'entity_type', 'entity_id', 'changes', 'ip_address', 'user_agent', 'created_at', 'updated_at'];

    /**
     * The attributes that should be cast to native types.
     */
    protected array $casts = ['id' => 'integer', 'user_id' => 'integer', 'created_at' => 'datetime', 'updated_at' => 'datetime'];
}



