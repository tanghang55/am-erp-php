<?php

declare(strict_types=1);

namespace App\Identity\Controller;

use App\Identity\Service\UserService;
use App\Common\Response\ApiResponse;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\DeleteMapping;
use Hyperf\HttpServer\Annotation\GetMapping;
use Hyperf\HttpServer\Annotation\PostMapping;
use Hyperf\HttpServer\Annotation\PutMapping;
use Hyperf\HttpServer\Contract\RequestInterface;
use Psr\Http\Message\ResponseInterface;

#[Controller(prefix: '/api/users')]
class UserController
{
    public function __construct(private UserService $userService)
    {
    }

    /**
     * 获取用户列表
     * GET /api/users?page=1&page_size=20&status=ACTIVE&keyword=john
     */
    #[GetMapping('')]
    public function list(RequestInterface $request): ResponseInterface
    {
        $page = (int) ($request->input('page', 1));
        $pageSize = (int) ($request->input('page_size', 20));
        $filters = [
            'status' => $request->input('status'),
            'keyword' => $request->input('keyword'),
        ];

        $result = $this->userService->list($page, $pageSize, $filters);
        return ApiResponse::success($result);
    }

    /**
     * 获取用户详情
     * GET /api/users/{id}
     */
    #[GetMapping('{id:\d+}')]
    public function detail(int $id): ResponseInterface
    {
        $result = $this->userService->getDetail($id);
        return ApiResponse::success($result);
    }

    /**
     * 创建用户
     * POST /api/users
     */
    #[PostMapping('')]
    public function create(RequestInterface $request): ResponseInterface
    {
        $data = $request->all();

        if (empty($data['username']) || empty($data['password'])) {
            return ApiResponse::error('Username and password are required', 400);
        }

        $operatorId = $request->input('operator_id');
        $result = $this->userService->create($data, $operatorId);
        return ApiResponse::success($result, 'User created successfully');
    }

    /**
     * 更新用户
     * PUT /api/users/{id}
     */
    #[PutMapping('{id:\d+}')]
    public function update(int $id, RequestInterface $request): ResponseInterface
    {
        $data = $request->all();
        $operatorId = $request->input('operator_id');
        $result = $this->userService->update($id, $data, $operatorId);
        return ApiResponse::success($result, 'User updated successfully');
    }

    /**
     * 删除用户（禁用）
     * DELETE /api/users/{id}
     */
    #[DeleteMapping('{id:\d+}')]
    public function delete(int $id, RequestInterface $request): ResponseInterface
    {
        $operatorId = $request->input('operator_id');
        $result = $this->userService->delete($id, $operatorId);
        return ApiResponse::success($result);
    }

    /**
     * 为用户分配角色
     * POST /api/users/{id}/roles
     * Body: {"role_ids": [1, 2, 3]}
     */
    #[PostMapping('{id:\d+}/roles')]
    public function assignRoles(int $id, RequestInterface $request): ResponseInterface
    {
        $roleIds = $request->input('role_ids', []);
        if (!is_array($roleIds)) {
            return ApiResponse::error('role_ids must be an array', 400);
        }

        $operatorId = $request->input('operator_id');
        $result = $this->userService->assignRoles($id, $roleIds, $operatorId);
        return ApiResponse::success($result);
    }

    /**
     * 用户登录
     * POST /api/users/login
     * Body: {"username": "admin", "password": "password123"}
     */
    #[PostMapping('login')]
    public function login(RequestInterface $request): ResponseInterface
    {
        $username = $request->input('username');
        $password = $request->input('password');

        if (empty($username) || empty($password)) {
            return ApiResponse::error('Username and password are required', 400);
        }

        $ip = $request->getHeaderLine('x-real-ip') ?: ($request->getServerParams()['remote_addr'] ?? '');
        $result = $this->userService->login($username, $password, $ip);
        return ApiResponse::success($result, 'Login successful');
    }
}
