<?php

declare(strict_types=1);

namespace App\Modules\System\Controller;

use App\Common\Response\ApiResponse;
use App\Modules\System\Model\Setting;
use App\Modules\System\Service\SettingService;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\GetMapping;
use Hyperf\HttpServer\Annotation\PostMapping;
use Hyperf\HttpServer\Annotation\PutMapping;
use Hyperf\HttpServer\Contract\RequestInterface;
use Psr\Http\Message\ResponseInterface;

#[Controller(prefix: '/api/system/settings')]
class SettingController
{
    public function __construct(private SettingService $settingService)
    {
    }

    /**
     * 获取系统配置（默认全局）
     * GET /api/system/settings
     */
    #[GetMapping('')]
    public function list(RequestInterface $request): ResponseInterface
    {
        $scopeType = strtoupper((string) $request->input('scope_type', Setting::SCOPE_GLOBAL));
        $scopeId = (int) $request->input('scope_id', 0);
        $keyword = $request->input('keyword');
        $page = (int) $request->input('page', 1);
        $pageSize = (int) $request->input('page_size', 20);

        if (!in_array($scopeType, Setting::SCOPE_TYPES, true)) {
            return ApiResponse::error('Invalid scope_type', 400);
        }

        $list = $this->settingService->listSettings([
            'scope_type' => $scopeType,
            'scope_id' => $scopeId,
            'keyword' => $keyword,
            'page' => $page,
            'page_size' => $pageSize,
        ]);

        $result = [
            'scope_type' => $scopeType,
            'scope_id' => $scopeId,
            'catalog' => $this->settingService->getCatalog(),
        ] + $list;

        return ApiResponse::success($result);
    }

    /**
     * 新增/覆盖系统配置
     * POST /api/system/settings
     */
    #[PostMapping('')]
    public function create(RequestInterface $request): ResponseInterface
    {
        $scopeType = strtoupper((string) $request->input('scope_type', Setting::SCOPE_GLOBAL));
        $scopeId = (int) $request->input('scope_id', 0);
        $settingKey = trim((string) $request->input('setting_key'));
        $value = $request->input('value');
        $description = $request->input('description');
        $settingType = strtoupper((string) $request->input('setting_type', Setting::TYPE_CUSTOM));
        $operatorId = $request->input('operator_id');

        if (!in_array($scopeType, Setting::SCOPE_TYPES, true)) {
            return ApiResponse::error('Invalid scope_type', 400);
        }

        if (!in_array($settingType, Setting::TYPES, true)) {
            return ApiResponse::error('Invalid setting_type', 400);
        }

        if ($settingKey === '') {
            return ApiResponse::error('setting_key is required', 400);
        }

        if ($value === null || $value === '') {
            return ApiResponse::error('value is required', 400);
        }

        try {
            $result = $this->settingService->upsertSetting([
                'scope_type' => $scopeType,
                'scope_id' => $scopeId,
                'setting_key' => $settingKey,
                'setting_type' => $settingType,
                'value' => $value,
                'description' => $description,
            ], $operatorId ? (int) $operatorId : null);
        } catch (\RuntimeException $e) {
            return ApiResponse::error($e->getMessage(), 400);
        }

        return ApiResponse::success($result, 'Setting saved');
    }

    /**
     * 更新系统配置（默认全局）
     * PUT /api/system/settings
     */
    #[PutMapping('')]
    public function update(RequestInterface $request): ResponseInterface
    {
        $scopeType = strtoupper((string) $request->input('scope_type', Setting::SCOPE_GLOBAL));
        $scopeId = (int) $request->input('scope_id', 0);
        $settings = $request->input('settings', []);
        $operatorId = $request->input('operator_id');

        if (!in_array($scopeType, Setting::SCOPE_TYPES, true)) {
            return ApiResponse::error('Invalid scope_type', 400);
        }

        if (empty($settings) || !is_array($settings)) {
            return ApiResponse::error('settings is required', 400);
        }

        $result = $this->settingService->updateSettings($settings, $scopeType, $scopeId, $operatorId ? (int) $operatorId : null);
        return ApiResponse::success($result, 'Settings updated');
    }

    /**
     * 更新系统配置
     * PUT /api/system/settings/{id}
     */
    #[PutMapping('{id:\d+}')]
    public function updateOne(int $id, RequestInterface $request): ResponseInterface
    {
        $value = $request->input('value');
        $description = $request->input('description');
        $operatorId = $request->input('operator_id');

        if ($value === null || $value === '') {
            return ApiResponse::error('value is required', 400);
        }

        try {
            $result = $this->settingService->updateSettingById($id, [
                'value' => $value,
                'description' => $description,
            ], $operatorId ? (int) $operatorId : null);
        } catch (\RuntimeException $e) {
            return ApiResponse::error($e->getMessage(), 400);
        }

        if (!$result) {
            return ApiResponse::error('Setting not found', 404);
        }

        return ApiResponse::success($result, 'Setting updated');
    }
}
