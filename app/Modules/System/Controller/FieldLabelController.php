<?php

declare(strict_types=1);

namespace App\Modules\System\Controller;

use App\Common\Response\ApiResponse;
use App\Modules\System\Service\FieldLabelService;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\DeleteMapping;
use Hyperf\HttpServer\Annotation\GetMapping;
use Hyperf\HttpServer\Annotation\PostMapping;
use Hyperf\HttpServer\Annotation\PutMapping;
use Hyperf\HttpServer\Contract\RequestInterface;
use Psr\Http\Message\ResponseInterface;

#[Controller(prefix: '/api/system/field-labels')]
class FieldLabelController
{
    public function __construct(private FieldLabelService $fieldLabelService)
    {
    }

    #[GetMapping('')]
    public function list(RequestInterface $request): ResponseInterface
    {
        $locale = (string) ($request->input('locale') ?: 'zh-CN');
        $labels = $this->fieldLabelService->getLabels($locale);

        return ApiResponse::success([
            'locale' => $locale,
            'labels' => $labels,
        ]);
    }

    /**
     * 管理端列表
     * GET /api/system/field-labels/manage
     */
    #[GetMapping('manage')]
    public function manageList(RequestInterface $request): ResponseInterface
    {
        $keyword = $request->input('keyword');
        $page = (int) $request->input('page', 1);
        $pageSize = (int) $request->input('page_size', 20);

        $list = $this->fieldLabelService->listLabels([
            'keyword' => $keyword,
            'page' => $page,
            'page_size' => $pageSize,
        ]);

        return ApiResponse::success($list);
    }

    /**
     * 创建标签
     * POST /api/system/field-labels
     */
    #[PostMapping('')]
    public function create(RequestInterface $request): ResponseInterface
    {
        $labelKey = strtoupper(trim((string) $request->input('label_key')));
        $labels = $request->input('labels', []);
        $operatorId = $request->input('operator_id');

        try {
            $result = $this->fieldLabelService->createLabel([
                'label_key' => $labelKey,
                'labels' => $labels,
            ], $operatorId ? (int) $operatorId : null);
        } catch (\RuntimeException $e) {
            return ApiResponse::error($e->getMessage(), 400);
        }

        return ApiResponse::success($result, 'Label created');
    }

    /**
     * 更新标签
     * PUT /api/system/field-labels/{id}
     */
    #[PutMapping('{id:\d+}')]
    public function update(int $id, RequestInterface $request): ResponseInterface
    {
        $labels = $request->input('labels', []);
        $operatorId = $request->input('operator_id');

        try {
            $result = $this->fieldLabelService->updateLabel($id, [
                'labels' => $labels,
            ], $operatorId ? (int) $operatorId : null);
        } catch (\RuntimeException $e) {
            return ApiResponse::error($e->getMessage(), 400);
        }

        if (!$result) {
            return ApiResponse::error('Label not found', 404);
        }

        return ApiResponse::success($result, 'Label updated');
    }

    /**
     * 删除标签
     * DELETE /api/system/field-labels/{id}
     */
    #[DeleteMapping('{id:\d+}')]
    public function delete(int $id, RequestInterface $request): ResponseInterface
    {
        $operatorId = $request->input('operator_id');
        $success = $this->fieldLabelService->deleteLabel($id, $operatorId ? (int) $operatorId : null);

        if (!$success) {
            return ApiResponse::error('Label not found', 404);
        }

        return ApiResponse::success(['id' => $id], 'Label deleted');
    }
}
