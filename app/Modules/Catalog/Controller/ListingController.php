<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Controller;

use App\Controller\AbstractController;
use App\Modules\Catalog\Service\ListingService;
use App\Common\Response\ApiResponse;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\GetMapping;
use Hyperf\HttpServer\Annotation\PostMapping;
use Hyperf\HttpServer\Annotation\PutMapping;
use Hyperf\HttpServer\Annotation\DeleteMapping;
use Psr\Http\Message\ResponseInterface;

#[Controller(prefix: '/api/catalog/listings')]
class ListingController extends AbstractController
{
    public function __construct(private ListingService $listingService) {}

    #[GetMapping('')]
    public function index(): ResponseInterface
    {
        $params = $this->request->all();
        $result = $this->listingService->getList($params);
        return ApiResponse::success($result);
    }

    #[GetMapping('{id:\d+}')]
    public function show(int $id): ResponseInterface
    {
        $listing = $this->listingService->getById($id);
        if (!$listing) {
            return ApiResponse::error('Listing not found', 404);
        }
        return ApiResponse::success($listing);
    }

    #[PostMapping('')]
    public function store(): ResponseInterface
    {
        $data = $this->request->all();
        $operatorId = $this->request->input('operator_id');
        $listing = $this->listingService->create($data, $operatorId ? (int) $operatorId : null);
        return ApiResponse::success($listing, 'Listing created successfully');
    }

    #[PutMapping('{id:\d+}')]
    public function update(int $id): ResponseInterface
    {
        $data = $this->request->all();
        $operatorId = $this->request->input('operator_id');
        $result = $this->listingService->update($id, $data, $operatorId ? (int) $operatorId : null);
        if (!$result) {
            return ApiResponse::error('Listing not found', 404);
        }
        return ApiResponse::success(null, 'Listing updated successfully');
    }

    #[DeleteMapping('{id:\d+}')]
    public function delete(int $id): ResponseInterface
    {
        $operatorId = $this->request->input('operator_id');
        $result = $this->listingService->delete($id, $operatorId ? (int) $operatorId : null);
        if (!$result) {
            return ApiResponse::error('Listing not found', 404);
        }
        return ApiResponse::success(null, 'Listing deleted successfully');
    }
}
