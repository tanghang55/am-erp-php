<?php

declare(strict_types=1);

namespace App\Modules\Packaging\Controller;

use App\Controller\AbstractController;
use App\Modules\Packaging\Service\PackagingLedgerService;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\GetMapping;
use Hyperf\HttpServer\Annotation\PostMapping;
use Psr\Http\Message\ResponseInterface;

#[Controller(prefix: '/api/packaging/ledger')]
class PackagingLedgerController extends AbstractController
{
    public function __construct(
        private PackagingLedgerService $packagingLedgerService
    ) {}

    /**
     * 获取包装材料流水列表
     */
    #[GetMapping('')]
    public function index(): ResponseInterface
    {
        $params = $this->request->all();
        $result = $this->packagingLedgerService->getList($params);

        return $this->response->json([
            'code' => 200,
            'message' => 'Success',
            'data' => $result,
        ]);
    }

    /**
     * 获取流水详情
     */
    #[GetMapping('{id:\d+}')]
    public function show(int $id): ResponseInterface
    {
        $ledger = $this->packagingLedgerService->getById($id);

        if (!$ledger) {
            return $this->response->json([
                'code' => 404,
                'message' => 'Packaging ledger not found',
                'data' => null,
            ]);
        }

        return $this->response->json([
            'code' => 200,
            'message' => 'Success',
            'data' => $ledger,
        ]);
    }

    /**
     * 创建流水（入库）
     */
    #[PostMapping('inbound')]
    public function createInbound(): ResponseInterface
    {
        $data = $this->request->all();

        // 验证必填字段
        $required = ['packaging_item_id', 'quantity'];
        foreach ($required as $field) {
            if (!isset($data[$field])) {
                return $this->response->json([
                    'code' => 400,
                    'message' => "Missing required field: {$field}",
                    'data' => null,
                ]);
            }
        }

        try {
            $ledger = $this->packagingLedgerService->createInbound($data);

            return $this->response->json([
                'code' => 200,
                'message' => 'Inbound transaction created successfully',
                'data' => $ledger,
            ]);
        } catch (\Exception $e) {
            return $this->response->json([
                'code' => 500,
                'message' => 'Failed to create inbound transaction: ' . $e->getMessage(),
                'data' => null,
            ]);
        }
    }

    /**
     * 创建流水（出库）
     */
    #[PostMapping('outbound')]
    public function createOutbound(): ResponseInterface
    {
        $data = $this->request->all();

        // 验证必填字段
        $required = ['packaging_item_id', 'quantity'];
        foreach ($required as $field) {
            if (!isset($data[$field])) {
                return $this->response->json([
                    'code' => 400,
                    'message' => "Missing required field: {$field}",
                    'data' => null,
                ]);
            }
        }

        try {
            $ledger = $this->packagingLedgerService->createOutbound($data);

            return $this->response->json([
                'code' => 200,
                'message' => 'Outbound transaction created successfully',
                'data' => $ledger,
            ]);
        } catch (\Exception $e) {
            return $this->response->json([
                'code' => 500,
                'message' => 'Failed to create outbound transaction: ' . $e->getMessage(),
                'data' => null,
            ]);
        }
    }

    /**
     * 创建流水（调整）
     */
    #[PostMapping('adjustment')]
    public function createAdjustment(): ResponseInterface
    {
        $data = $this->request->all();

        // 验证必填字段
        $required = ['packaging_item_id', 'quantity'];
        foreach ($required as $field) {
            if (!isset($data[$field])) {
                return $this->response->json([
                    'code' => 400,
                    'message' => "Missing required field: {$field}",
                    'data' => null,
                ]);
            }
        }

        try {
            $ledger = $this->packagingLedgerService->createAdjustment($data);

            return $this->response->json([
                'code' => 200,
                'message' => 'Adjustment transaction created successfully',
                'data' => $ledger,
            ]);
        } catch (\Exception $e) {
            return $this->response->json([
                'code' => 500,
                'message' => 'Failed to create adjustment transaction: ' . $e->getMessage(),
                'data' => null,
            ]);
        }
    }

    /**
     * 获取使用情况统计
     */
    #[GetMapping('usage-summary')]
    public function usageSummary(): ResponseInterface
    {
        $params = $this->request->all();
        $summary = $this->packagingLedgerService->getUsageSummary($params);

        return $this->response->json([
            'code' => 200,
            'message' => 'Success',
            'data' => $summary,
        ]);
    }
}
