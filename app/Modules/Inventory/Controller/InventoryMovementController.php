<?php

declare(strict_types=1);

namespace App\Inventory\Controller;

use App\Common\Response\ApiResponse;
use App\Inventory\Service\InventoryMovementService;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\GetMapping;
use Hyperf\HttpServer\Annotation\PostMapping;
use Hyperf\HttpServer\Contract\RequestInterface;
use Psr\Http\Message\ResponseInterface;

#[Controller(prefix: '/api/inventory/movements')]
class InventoryMovementController
{
    public function __construct(private InventoryMovementService $movementService)
    {
    }

    /**
     * 获取库存流水列表
     * GET /api/inventory/movements?page=1&page_size=20&sku_id=5&warehouse_id=1&movement_type=PURCHASE_RECEIPT&date_from=2025-01-01&date_to=2025-01-13
     */
    #[GetMapping('')]
    public function list(RequestInterface $request): ResponseInterface
    {
        $page = (int) ($request->input('page', 1));
        $pageSize = (int) ($request->input('page_size', 20));
        $filters = [
            'sku_id' => $request->input('sku_id') ? (int) $request->input('sku_id') : null,
            'warehouse_id' => $request->input('warehouse_id') ? (int) $request->input('warehouse_id') : null,
            'movement_type' => $request->input('movement_type'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
        ];

        $result = $this->movementService->list($page, $pageSize, $filters);
        return ApiResponse::success($result);
    }

    /**
     * 获取流水详情
     * GET /api/inventory/movements/{id}
     */
    #[GetMapping('{id:\d+}')]
    public function detail(int $id): ResponseInterface
    {
        $result = $this->movementService->getDetail($id);
        return ApiResponse::success($result);
    }

    /**
     * 记录采购入库
     * POST /api/inventory/movements/purchase-receipt
     */
    #[PostMapping('purchase-receipt')]
    public function purchaseReceipt(RequestInterface $request): ResponseInterface
    {
        $data = $request->all();

        if (empty($data['sku_id']) || empty($data['warehouse_id']) || empty($data['quantity'])) {
            return ApiResponse::error('sku_id, warehouse_id, and quantity are required', 400);
        }

        $operatorId = $request->input('operator_id');
        $result = $this->movementService->recordPurchaseReceipt($data, $operatorId);
        return ApiResponse::success($result, 'Purchase receipt recorded successfully');
    }

    /**
     * 记录销售出库
     * POST /api/inventory/movements/sales-shipment
     */
    #[PostMapping('sales-shipment')]
    public function salesShipment(RequestInterface $request): ResponseInterface
    {
        $data = $request->all();

        if (empty($data['sku_id']) || empty($data['warehouse_id']) || empty($data['quantity'])) {
            return ApiResponse::error('sku_id, warehouse_id, and quantity are required', 400);
        }

        $operatorId = $request->input('operator_id');
        $result = $this->movementService->recordSalesShipment($data, $operatorId);
        return ApiResponse::success($result, 'Sales shipment recorded successfully');
    }

    /**
     * 记录盘点调整
     * POST /api/inventory/movements/stock-take
     */
    #[PostMapping('stock-take')]
    public function stockTake(RequestInterface $request): ResponseInterface
    {
        $data = $request->all();

        if (empty($data['sku_id']) || empty($data['warehouse_id']) || !isset($data['quantity'])) {
            return ApiResponse::error('sku_id, warehouse_id, and quantity are required', 400);
        }

        $operatorId = $request->input('operator_id');
        $result = $this->movementService->recordStockTakeAdjustment($data, $operatorId);
        return ApiResponse::success($result, 'Stock take adjustment recorded successfully');
    }

    /**
     * 记录手工调整
     * POST /api/inventory/movements/manual-adjustment
     */
    #[PostMapping('manual-adjustment')]
    public function manualAdjustment(RequestInterface $request): ResponseInterface
    {
        $data = $request->all();

        if (empty($data['sku_id']) || empty($data['warehouse_id']) || !isset($data['quantity'])) {
            return ApiResponse::error('sku_id, warehouse_id, and quantity are required', 400);
        }

        $operatorId = $request->input('operator_id');
        $result = $this->movementService->recordManualAdjustment($data, $operatorId);
        return ApiResponse::success($result, 'Manual adjustment recorded successfully');
    }

    /**
     * 记录损坏报损
     * POST /api/inventory/movements/damage-write-off
     */
    #[PostMapping('damage-write-off')]
    public function damageWriteOff(RequestInterface $request): ResponseInterface
    {
        $data = $request->all();

        if (empty($data['sku_id']) || empty($data['warehouse_id']) || empty($data['quantity'])) {
            return ApiResponse::error('sku_id, warehouse_id, and quantity are required', 400);
        }

        $operatorId = $request->input('operator_id');
        $result = $this->movementService->recordDamageWriteOff($data, $operatorId);
        return ApiResponse::success($result, 'Damage write-off recorded successfully');
    }

    /**
     * 记录退货入库
     * POST /api/inventory/movements/return-receipt
     */
    #[PostMapping('return-receipt')]
    public function returnReceipt(RequestInterface $request): ResponseInterface
    {
        $data = $request->all();

        if (empty($data['sku_id']) || empty($data['warehouse_id']) || empty($data['quantity'])) {
            return ApiResponse::error('sku_id, warehouse_id, and quantity are required', 400);
        }

        $operatorId = $request->input('operator_id');
        $result = $this->movementService->recordReturnReceipt($data, $operatorId);
        return ApiResponse::success($result, 'Return receipt recorded successfully');
    }

    /**
     * 记录仓库调拨
     * POST /api/inventory/movements/transfer
     */
    #[PostMapping('transfer')]
    public function transfer(RequestInterface $request): ResponseInterface
    {
        $data = $request->all();

        if (empty($data['sku_id']) || empty($data['from_warehouse_id']) || empty($data['to_warehouse_id']) || empty($data['quantity'])) {
            return ApiResponse::error('sku_id, from_warehouse_id, to_warehouse_id, and quantity are required', 400);
        }

        $operatorId = $request->input('operator_id');
        $result = $this->movementService->recordTransfer($data, $operatorId);
        return ApiResponse::success($result, 'Transfer recorded successfully');
    }
}
