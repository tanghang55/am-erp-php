<?php

declare(strict_types=1);

namespace App\Identity\Controller;

use App\Identity\Model\Menu;
use App\Common\Response\ApiResponse;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\GetMapping;
use Hyperf\HttpServer\Contract\RequestInterface;
use Psr\Http\Message\ResponseInterface;

#[Controller(prefix: '/api/menus')]
class MenuController
{
    /**
     * 获取菜单树（2级结构）
     * GET /api/menus
     */
    #[GetMapping('')]
    public function list(RequestInterface $request): ResponseInterface
    {
        // 获取所有菜单
        $allMenus = Menu::where('status', 'ACTIVE')
            ->orderBy('sort_order', 'asc')
            ->get()
            ->toArray();

        // 构建树形结构
        $tree = [];
        $menuMap = [];

        // 先构建映射
        foreach ($allMenus as $menu) {
            $menuMap[$menu['id']] = $menu;
            $menuMap[$menu['id']]['children'] = [];
        }

        // 构建树形
        foreach ($menuMap as $menu) {
            if ($menu['parent_id'] === 0 || $menu['parent_id'] === null) {
                // 一级菜单
                $tree[] = &$menuMap[$menu['id']];
            } else {
                // 二级菜单
                if (isset($menuMap[$menu['parent_id']])) {
                    $menuMap[$menu['parent_id']]['children'][] = &$menuMap[$menu['id']];
                }
            }
        }

        return ApiResponse::success($tree);
    }
}
