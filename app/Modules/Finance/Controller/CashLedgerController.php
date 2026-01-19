<?php

declare(strict_types=1);

namespace App\Modules\Finance\Controller;

use App\Controller\AbstractController;
use App\Modules\Finance\Service\CashLedgerService;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\GetMapping;
use Hyperf\HttpServer\Annotation\PostMapping;
use Hyperf\HttpServer\Annotation\PutMapping;
use Hyperf\HttpServer\Annotation\DeleteMapping;
use Psr\Http\Message\ResponseInterface;

#[Controller(prefix: '/api/finance/cash-ledger')]
class CashLedgerController extends AbstractController
{
    public function __construct(
        private CashLedgerService $cashLedgerService
    ) {}

    /**
     * 获取现金流水列表
     */
    #[GetMapping('')]
    public function index(): ResponseInterface
    {
        $params = $this->request->all();
        $result = $this->cashLedgerService->getList($params);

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
        $ledger = $this->cashLedgerService->getById($id);

        if (!$ledger) {
            return $this->response->json([
                'code' => 404,
                'message' => 'Cash ledger not found',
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
     * 创建流水
     */
    #[PostMapping('')]
    public function store(): ResponseInterface
    {
        $data = $this->request->all();

        // 验证必填字段
        $required = ['ledger_type', 'category', 'amount'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return $this->response->json([
                    'code' => 400,
                    'message' => "Missing required field: {$field}",
                    'data' => null,
                ]);
            }
        }

        try {
            $ledger = $this->cashLedgerService->create($data);

            return $this->response->json([
                'code' => 200,
                'message' => 'Cash ledger created successfully',
                'data' => $ledger,
            ]);
        } catch (\Exception $e) {
            return $this->response->json([
                'code' => 500,
                'message' => 'Failed to create cash ledger: ' . $e->getMessage(),
                'data' => null,
            ]);
        }
    }

    /**
     * 更新流水
     */
    #[PutMapping('{id:\d+}')]
    public function update(int $id): ResponseInterface
    {
        $data = $this->request->all();

        try {
            $result = $this->cashLedgerService->update($id, $data);

            if (!$result) {
                return $this->response->json([
                    'code' => 404,
                    'message' => 'Cash ledger not found',
                    'data' => null,
                ]);
            }

            return $this->response->json([
                'code' => 200,
                'message' => 'Cash ledger updated successfully',
                'data' => null,
            ]);
        } catch (\Exception $e) {
            return $this->response->json([
                'code' => 500,
                'message' => 'Failed to update cash ledger: ' . $e->getMessage(),
                'data' => null,
            ]);
        }
    }

    /**
     * 删除流水
     */
    #[DeleteMapping('{id:\d+}')]
    public function delete(int $id): ResponseInterface
    {
        try {
            $result = $this->cashLedgerService->delete($id);

            if (!$result) {
                return $this->response->json([
                    'code' => 404,
                    'message' => 'Cash ledger not found',
                    'data' => null,
                ]);
            }

            return $this->response->json([
                'code' => 200,
                'message' => 'Cash ledger deleted successfully',
                'data' => null,
            ]);
        } catch (\Exception $e) {
            return $this->response->json([
                'code' => 500,
                'message' => 'Failed to delete cash ledger: ' . $e->getMessage(),
                'data' => null,
            ]);
        }
    }

    /**
     * 获取汇总统计
     */
    #[GetMapping('summary')]
    public function summary(): ResponseInterface
    {
        $params = $this->request->all();
        $summary = $this->cashLedgerService->getSummary($params);

        return $this->response->json([
            'code' => 200,
            'message' => 'Success',
            'data' => $summary,
        ]);
    }

    /**
     * 按类别统计
     */
    #[GetMapping('summary-by-category')]
    public function summaryByCategory(): ResponseInterface
    {
        $params = $this->request->all();
        $summary = $this->cashLedgerService->getSummaryByCategory($params);

        return $this->response->json([
            'code' => 200,
            'message' => 'Success',
            'data' => $summary,
        ]);
    }
}
