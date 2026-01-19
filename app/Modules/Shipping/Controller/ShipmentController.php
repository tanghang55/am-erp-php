<?php

declare(strict_types=1);

namespace App\Shipping\Controller;

use App\Shipping\Service\ShipmentService;
use App\Common\Response\ApiResponse;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\GetMapping;
use Hyperf\HttpServer\Annotation\PostMapping;
use Hyperf\HttpServer\Annotation\PutMapping;
use Hyperf\HttpServer\Contract\RequestInterface;
use Psr\Http\Message\ResponseInterface;

#[Controller(prefix: '/api/shipping/shipments')]
class ShipmentController
{
    public function __construct(private ShipmentService $shipmentService)
    {
    }

    /**
     * 获取发货单列表
     * GET /api/shipping/shipments?page=1&page_size=20&status=PENDING
     */
    #[GetMapping('')]
    public function list(RequestInterface $request): ResponseInterface
    {
        $page = (int) ($request->input('page', 1));
        $pageSize = (int) ($request->input('page_size', 20));
        $filters = [
            'status' => $request->input('status'),
            'warehouse_id' => $request->input('warehouse_id'),
            'marketplace' => $request->input('marketplace'),
            'keyword' => $request->input('keyword'),
        ];

        $result = $this->shipmentService->list($page, $pageSize, $filters);
        return ApiResponse::success($result);
    }

    /**
     * 获取发货单详情
     * GET /api/shipping/shipments/{id}
     */
    #[GetMapping('{id:\d+}')]
    public function detail(int $id): ResponseInterface
    {
        $result = $this->shipmentService->getDetail($id);
        return ApiResponse::success($result);
    }

    /**
     * 创建发货单
     * POST /api/shipping/shipments
     * 自动创建销售出库流水
     */
    #[PostMapping('')]
    public function create(RequestInterface $request): ResponseInterface
    {
        $data = $request->all();

        if (empty($data['items'])) {
            return ApiResponse::error('items is required', 400);
        }

        if (empty($data['warehouse_id'])) {
            return ApiResponse::error('warehouse_id is required', 400);
        }

        $operatorId = $request->input('operator_id');
        $result = $this->shipmentService->create($data, $operatorId);
        return ApiResponse::success($result, 'Shipment created successfully and inventory updated');
    }

    /**
     * 更新发货单
     * PUT /api/shipping/shipments/{id}
     */
    #[PutMapping('{id:\d+}')]
    public function update(int $id, RequestInterface $request): ResponseInterface
    {
        $data = $request->all();
        $operatorId = $request->input('operator_id');
        $result = $this->shipmentService->update($id, $data, $operatorId);
        return ApiResponse::success($result, 'Shipment updated successfully');
    }

    /**
     * 标记发货
     * POST /api/shipping/shipments/{id}/ship
     */
    #[PostMapping('{id:\d+}/ship')]
    public function markShipped(int $id, RequestInterface $request): ResponseInterface
    {
        $operatorId = $request->input('operator_id');
        $result = $this->shipmentService->markShipped($id, $operatorId);
        return ApiResponse::success($result, 'Shipment marked as shipped');
    }

    /**
     * 标记签收
     * POST /api/shipping/shipments/{id}/deliver
     */
    #[PostMapping('{id:\d+}/deliver')]
    public function markDelivered(int $id, RequestInterface $request): ResponseInterface
    {
        $operatorId = $request->input('operator_id');
        $result = $this->shipmentService->markDelivered($id, $operatorId);
        return ApiResponse::success($result, 'Shipment marked as delivered');
    }

    /**
     * 取消发货单
     * POST /api/shipping/shipments/{id}/cancel
     */
    #[PostMapping('{id:\d+}/cancel')]
    public function cancel(int $id, RequestInterface $request): ResponseInterface
    {
        $operatorId = $request->input('operator_id');
        $result = $this->shipmentService->cancel($id, $operatorId);
        return ApiResponse::success($result, 'Shipment cancelled successfully');
    }
}
