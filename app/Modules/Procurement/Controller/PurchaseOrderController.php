<?php

declare(strict_types=1);

namespace App\Procurement\Controller;

use App\Procurement\Service\PurchaseOrderService;
use App\Common\Response\ApiResponse;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\DeleteMapping;
use Hyperf\HttpServer\Annotation\GetMapping;
use Hyperf\HttpServer\Annotation\PostMapping;
use Hyperf\HttpServer\Annotation\PutMapping;
use Hyperf\HttpServer\Contract\RequestInterface;
use Psr\Http\Message\ResponseInterface;

#[Controller(prefix: '/api/procurement/purchase-orders')]
class PurchaseOrderController
{
    public function __construct(private PurchaseOrderService $purchaseOrderService)
    {
    }

    /**
     * 获取采购单列表
     * GET /api/procurement/purchase-orders?page=1&page_size=20&status=DRAFT
     */
    #[GetMapping('')]
    public function list(RequestInterface $request): ResponseInterface
    {
        $page = (int) ($request->input('page', 1));
        $pageSize = (int) ($request->input('page_size', 20));
        $filters = [
            'status' => $request->input('status'),
            'supplier_id' => $request->input('supplier_id'),
            'marketplace' => $request->input('marketplace'),
            'keyword' => $request->input('keyword'),
        ];

        $result = $this->purchaseOrderService->list($page, $pageSize, $filters);
        return ApiResponse::success($result);
    }

    /**
     * 获取采购单详情
     * GET /api/procurement/purchase-orders/{id}
     */
    #[GetMapping('{id:\d+}')]
    public function detail(int $id): ResponseInterface
    {
        $result = $this->purchaseOrderService->getDetail($id);
        return ApiResponse::success($result);
    }

    /**
     * 创建采购单
     * POST /api/procurement/purchase-orders
     */
    #[PostMapping('')]
    public function create(RequestInterface $request): ResponseInterface
    {
        $data = $request->all();

        if (empty($data['items'])) {
            return ApiResponse::error('items is required', 400);
        }

        $operatorId = $request->input('operator_id');
        $result = $this->purchaseOrderService->create($data, $operatorId);
        return ApiResponse::success($result, 'Purchase order created successfully');
    }

    /**
     * 更新采购单
     * PUT /api/procurement/purchase-orders/{id}
     */
    #[PutMapping('{id:\d+}')]
    public function update(int $id, RequestInterface $request): ResponseInterface
    {
        $data = $request->all();
        $operatorId = $request->input('operator_id');
        $result = $this->purchaseOrderService->update($id, $data, $operatorId);
        return ApiResponse::success($result, 'Purchase order updated successfully');
    }

    /**
     * 删除采购单
     * DELETE /api/procurement/purchase-orders/{id}
     */
    #[DeleteMapping('{id:\d+}')]
    public function delete(int $id, RequestInterface $request): ResponseInterface
    {
        $operatorId = $request->input('operator_id');
        $result = $this->purchaseOrderService->delete($id, $operatorId);
        return ApiResponse::success($result);
    }

    /**
     * 提交采购单
     * POST /api/procurement/purchase-orders/{id}/submit
     */
    #[PostMapping('{id:\d+}/submit')]
    public function submit(int $id, RequestInterface $request): ResponseInterface
    {
        $operatorId = $request->input('operator_id');
        $result = $this->purchaseOrderService->submit($id, $operatorId);
        return ApiResponse::success($result, 'Purchase order submitted successfully');
    }

    /**
     * 标记发货
     * POST /api/procurement/purchase-orders/{id}/ship
     */
    #[PostMapping('{id:\d+}/ship')]
    public function markShipped(int $id, RequestInterface $request): ResponseInterface
    {
        $operatorId = $request->input('operator_id');
        $result = $this->purchaseOrderService->markShipped($id, $operatorId);
        return ApiResponse::success($result, 'Purchase order marked as shipped');
    }

    /**
     * 到货验收
     * POST /api/procurement/purchase-orders/{id}/receive
     * Body: { "received_qties": { "1": 100, "2": 50 }, "warehouse_id": 1 }
     */
    #[PostMapping('{id:\d+}/receive')]
    public function markReceived(int $id, RequestInterface $request): ResponseInterface
    {
        $receivedQties = $request->input('received_qties', []);
        $warehouseId = (int) $request->input('warehouse_id');
        $operatorId = $request->input('operator_id');

        if (empty($warehouseId)) {
            return ApiResponse::error('warehouse_id is required', 400);
        }

        $result = $this->purchaseOrderService->markReceived($id, $receivedQties, $warehouseId, $operatorId);
        return ApiResponse::success($result, 'Purchase order marked as received and inventory updated');
    }

    /**
     * 关闭采购单
     * POST /api/procurement/purchase-orders/{id}/close
     */
    #[PostMapping('{id:\d+}/close')]
    public function close(int $id, RequestInterface $request): ResponseInterface
    {
        $operatorId = $request->input('operator_id');
        $result = $this->purchaseOrderService->close($id, $operatorId);
        return ApiResponse::success($result, 'Purchase order closed successfully');
    }
}
