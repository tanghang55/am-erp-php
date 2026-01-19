<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Controller;

use App\Controller\AbstractController;
use App\Modules\Catalog\Service\SupplierService;
use App\Common\Response\ApiResponse;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\GetMapping;
use Hyperf\HttpServer\Annotation\PostMapping;
use Hyperf\HttpServer\Annotation\PutMapping;
use Hyperf\HttpServer\Annotation\DeleteMapping;
use Psr\Http\Message\ResponseInterface;

#[Controller(prefix: '/api/catalog/suppliers')]
class SupplierController extends AbstractController
{
    public function __construct(private SupplierService $supplierService) {}

    #[GetMapping('')]
    public function index(): ResponseInterface
    {
        $params = $this->request->all();
        $result = $this->supplierService->getList($params);
        return ApiResponse::success($result);
    }

    #[GetMapping('{id:\d+}')]
    public function show(int $id): ResponseInterface
    {
        $supplier = $this->supplierService->getById($id);
        if (!$supplier) {
            return ApiResponse::error('Supplier not found', 404);
        }
        return ApiResponse::success($supplier);
    }

    #[PostMapping('')]
    public function store(): ResponseInterface
    {
        $data = $this->request->all();
        $operatorId = $this->request->input('operator_id');
        $supplier = $this->supplierService->create($data, $operatorId ? (int) $operatorId : null);
        return ApiResponse::success($supplier, 'Supplier created successfully');
    }

    #[PutMapping('{id:\d+}')]
    public function update(int $id): ResponseInterface
    {
        $data = $this->request->all();
        $operatorId = $this->request->input('operator_id');
        $result = $this->supplierService->update($id, $data, $operatorId ? (int) $operatorId : null);
        if (!$result) {
            return ApiResponse::error('Supplier not found', 404);
        }
        return ApiResponse::success(null, 'Supplier updated successfully');
    }

    #[DeleteMapping('{id:\d+}')]
    public function delete(int $id): ResponseInterface
    {
        $operatorId = $this->request->input('operator_id');
        $result = $this->supplierService->delete($id, $operatorId ? (int) $operatorId : null);
        if (!$result) {
            return ApiResponse::error('Supplier not found', 404);
        }
        return ApiResponse::success(null, 'Supplier deleted successfully');
    }
}
