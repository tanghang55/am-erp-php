<?php

declare(strict_types=1);

namespace App\Modules\System\Service;

use App\Identity\Service\AuditLogService;
use App\Modules\System\Model\Setting;
use Hyperf\DbConnection\Db;
use Hyperf\Context\ApplicationContext;

/**
 * 系统配置服务
 */
class SettingService
{
    /**
     * 默认配置值
     */
    private array $defaultValues = [
        'default_currency' => 'USD',
        'default_language' => 'zh-CN',
    ];

    /**
     * 配置说明
     */
    private array $descriptions = [
        'default_currency' => '系统默认币种（全局）',
        'default_language' => '系统默认语言（全局）',
    ];

    /**
     * 配置目录（默认值 + 业务已使用的 key）
     */
    public function getCatalog(): array
    {
        $catalog = [];

        foreach ($this->defaultValues as $key => $defaultValue) {
            $catalog[$key] = [
                'key' => $key,
                'default_value' => (string) $defaultValue,
                'description' => $this->descriptions[$key] ?? null,
                'setting_type' => Setting::TYPE_CUSTOM,
            ];
        }

        $existingKeys = Setting::query()
            ->select('setting_key', 'description')
            ->orderBy('setting_key')
            ->get();

        foreach ($existingKeys as $record) {
            $key = (string) $record->setting_key;
            if (!isset($catalog[$key])) {
                $catalog[$key] = [
                    'key' => $key,
                    'default_value' => null,
                    'description' => $record->description ? (string) $record->description : null,
                    'setting_type' => (string) $record->setting_type,
                ];
            }
        }

        return array_values($catalog);
    }

    /**
     * 列表（分页）
     */
    public function listSettings(array $params): array
    {
        $scopeType = $params['scope_type'] ?? Setting::SCOPE_GLOBAL;
        $scopeId = (int) ($params['scope_id'] ?? 0);
        $keyword = $params['keyword'] ?? null;

        $query = Setting::query()
            ->where('scope_type', $scopeType)
            ->where('scope_id', $scopeId);

        if (!empty($keyword)) {
            $query->where(function ($query) use ($keyword) {
                $query->where('setting_key', 'like', '%' . $keyword . '%')
                    ->orWhere('description', 'like', '%' . $keyword . '%');
            });
        }

        $page = (int) ($params['page'] ?? 1);
        $pageSize = (int) ($params['page_size'] ?? 20);

        $total = $query->count();
        $items = $query->orderBy('setting_key', 'asc')
            ->orderBy('id', 'desc')
            ->offset(($page - 1) * $pageSize)
            ->limit($pageSize)
            ->get()
            ->toArray();

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'page_size' => $pageSize,
        ];
    }

    /**
     * 获取配置列表（带默认值回填）
     */
    public function getSettings(string $scopeType = Setting::SCOPE_GLOBAL, int $scopeId = 0): array
    {
        $keys = array_keys($this->defaultValues);
        $existing = Setting::query()
            ->where('scope_type', $scopeType)
            ->where('scope_id', $scopeId)
            ->whereIn('setting_key', $keys)
            ->get()
            ->keyBy('setting_key');

        $items = [];
        foreach ($this->defaultValues as $key => $defaultValue) {
            $record = $existing->get($key);
            $items[] = [
                'key' => $key,
                'value' => $record ? (string) $record->value : (string) $defaultValue,
                'description' => $this->descriptions[$key] ?? null,
                'is_default' => $record === null,
            ];
        }

        return [
            'scope_type' => $scopeType,
            'scope_id' => $scopeId,
            'items' => $items,
        ];
    }

    /**
     * 新增/覆盖配置
     */
    public function upsertSetting(array $data, ?int $operatorId = null): array
    {
        $scopeType = $data['scope_type'] ?? Setting::SCOPE_GLOBAL;
        $scopeId = (int) ($data['scope_id'] ?? 0);
        $settingKey = (string) $data['setting_key'];
        $value = (string) $data['value'];
        $description = $data['description'] ?? null;
        $settingType = $data['setting_type'] ?? Setting::TYPE_CUSTOM;

        if (!$description && isset($this->descriptions[$settingKey])) {
            $description = $this->descriptions[$settingKey];
        }

        $record = Setting::query()
            ->where('scope_type', $scopeType)
            ->where('scope_id', $scopeId)
            ->where('setting_key', $settingKey)
            ->first();

        if ($record) {
            if ($record->setting_type === Setting::TYPE_SYSTEM) {
                throw new \RuntimeException('System setting cannot be modified');
            }

            $beforeData = $record->toArray();
            $record->update([
                'value' => $value,
                'description' => $description,
                'updated_by' => $operatorId,
            ]);

            $this->writeAuditLog('System', 'UPDATE', 'setting', (string) $record->id, [
                'before' => $beforeData,
                'after' => $record->toArray(),
            ], $operatorId);
        } else {
            $record = Setting::create([
                'scope_type' => $scopeType,
                'scope_id' => $scopeId,
                'setting_key' => $settingKey,
                'setting_type' => $settingType,
                'value' => $value,
                'description' => $description,
                'created_by' => $operatorId,
                'updated_by' => $operatorId,
            ]);

            $this->writeAuditLog('System', 'CREATE', 'setting', (string) $record->id, [
                'after' => $record->toArray(),
            ], $operatorId);
        }

        return $record->toArray();
    }

    /**
     * 更新配置
     */
    public function updateSettingById(int $id, array $data, ?int $operatorId = null): ?array
    {
        $record = Setting::find($id);
        if (!$record) {
            return null;
        }

        if ($record->setting_type === Setting::TYPE_SYSTEM) {
            throw new \RuntimeException('System setting cannot be modified');
        }

        $beforeData = $record->toArray();
        $updateData = [];
        if (array_key_exists('value', $data)) {
            $updateData['value'] = (string) $data['value'];
        }
        if (array_key_exists('description', $data)) {
            $updateData['description'] = $data['description'];
        }
        if (!empty($updateData)) {
            $updateData['updated_by'] = $operatorId;
            $record->update($updateData);

            $this->writeAuditLog('System', 'UPDATE', 'setting', (string) $record->id, [
                'before' => $beforeData,
                'after' => $record->toArray(),
            ], $operatorId);
        }

        return $record->toArray();
    }

    /**
     * 更新配置（仅允许预置 key）
     */
    public function updateSettings(array $settings, string $scopeType = Setting::SCOPE_GLOBAL, int $scopeId = 0, ?int $operatorId = null): array
    {
        $allowedKeys = array_keys($this->defaultValues);
        $allowedMap = array_flip($allowedKeys);
        $validSettings = array_intersect_key($settings, $allowedMap);

        if (empty($validSettings)) {
            return $this->getSettings($scopeType, $scopeId);
        }

        Db::beginTransaction();
        try {
            foreach ($validSettings as $key => $value) {
                $record = Setting::query()
                    ->where('scope_type', $scopeType)
                    ->where('scope_id', $scopeId)
                    ->where('setting_key', $key)
                    ->first();

                if ($record) {
                    $record->update([
                        'value' => (string) $value,
                        'updated_by' => $operatorId,
                    ]);
                } else {
                    Setting::create([
                        'scope_type' => $scopeType,
                        'scope_id' => $scopeId,
                        'setting_key' => $key,
                        'value' => (string) $value,
                        'description' => $this->descriptions[$key] ?? null,
                        'created_by' => $operatorId,
                        'updated_by' => $operatorId,
                    ]);
                }
            }
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollBack();
            throw $e;
        }

        return $this->getSettings($scopeType, $scopeId);
    }

    private function writeAuditLog(
        string $module,
        string $action,
        string $entityType,
        string $entityId,
        array $changes,
        ?int $userId = null
    ): void {
        try {
            $service = ApplicationContext::getContainer()->get(AuditLogService::class);
            $service->record($module, $action, $entityType, $entityId, $changes, $userId);
        } catch (\Throwable $e) {
            // 避免审计日志失败影响主流程
        }
    }
}
