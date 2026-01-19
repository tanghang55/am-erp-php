<?php

declare(strict_types=1);

namespace App\Identity\Service;

use App\Common\Exception\BusinessException;
use App\Identity\Model\User;
use App\Identity\Model\AuditLog;
use App\Identity\Model\UserRole;
use Hyperf\Context\Context;

/**
 * 用户服务
 * 合并了Repository层，直接操作Model
 */
class UserService
{
    // 用户状态常量
    public const STATUS_ACTIVE = 'ACTIVE';
    public const STATUS_DISABLED = 'DISABLED';

    /**
     * 获取用户列表（带分页和筛选）
     */
    public function list(int $page = 1, int $pageSize = 20, array $filters = []): array
    {
        $query = User::query();

        // 筛选条件
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['keyword'])) {
            $keyword = $filters['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('username', 'like', "%{$keyword}%")
                    ->orWhere('real_name', 'like', "%{$keyword}%")
                    ->orWhere('email', 'like', "%{$keyword}%");
            });
        }

        $total = $query->count();
        $users = $query->orderBy('id', 'desc')
            ->offset(($page - 1) * $pageSize)
            ->limit($pageSize)
            ->get();

        return [
            'total' => $total,
            'page' => $page,
            'page_size' => $pageSize,
            'data' => $users,
        ];
    }

    /**
     * 获取用户详情（包含角色和权限）
     */
    public function getDetail(int $id): array
    {
        $user = User::find($id);
        if (!$user) {
            throw new BusinessException('User not found', 404, 404);
        }

        $roles = $this->getUserRoles($id);
        $permissions = $this->getUserPermissions($id);

        return [
            'user' => $user->toArray(),
            'roles' => $roles,
            'permissions' => $permissions,
        ];
    }

    /**
     * 创建用户
     */
    public function create(array $data, ?int $operatorId = null): array
    {
        // 业务校验：用户名格式
        if (!$this->validateUsername($data['username'])) {
            throw new BusinessException('Invalid username format (4-50 chars, letters/numbers/underscore only)', 400, 400);
        }

        // 业务校验：邮箱格式
        if (isset($data['email']) && !$this->validateEmail($data['email'])) {
            throw new BusinessException('Invalid email format', 400, 400);
        }

        // 业务校验：用户名唯一性
        if (User::where('username', $data['username'])->exists()) {
            throw new BusinessException('Username already exists', 400, 400);
        }

        // 业务校验：邮箱唯一性
        if (isset($data['email']) && User::where('email', $data['email'])->exists()) {
            throw new BusinessException('Email already exists', 400, 400);
        }

        // 业务校验：密码长度
        if (!isset($data['password']) || strlen($data['password']) < 8) {
            throw new BusinessException('Password must be at least 8 characters', 400, 400);
        }

        // 哈希密码
        $passwordHash = password_hash($data['password'], PASSWORD_BCRYPT);

        // 创建用户
        $user = User::create([
            'username' => $data['username'],
            'password_hash' => $passwordHash,
            'email' => $data['email'] ?? null,
            'real_name' => $data['real_name'] ?? null,
            'phone' => $data['phone'] ?? null,
            'status' => self::STATUS_ACTIVE,
        ]);

        // 写审计日志
        $this->writeAuditLog('Identity', 'CREATE', 'user', (string) $user->id, [
            'after' => $user->toArray(),
        ], $operatorId);

        return $user->toArray();
    }

    /**
     * 更新用户
     */
    public function update(int $id, array $data, ?int $operatorId = null): array
    {
        $user = User::find($id);
        if (!$user) {
            throw new BusinessException('User not found', 404, 404);
        }

        $beforeData = $user->toArray();

        // 如果更新邮箱，检查格式和唯一性
        if (isset($data['email']) && $data['email'] !== $user->email) {
            if (!$this->validateEmail($data['email'])) {
                throw new BusinessException('Invalid email format', 400, 400);
            }
            if (User::where('email', $data['email'])->where('id', '!=', $id)->exists()) {
                throw new BusinessException('Email already exists', 400, 400);
            }
        }

        // 如果更新密码，进行哈希
        if (isset($data['password'])) {
            if (strlen($data['password']) < 8) {
                throw new BusinessException('Password must be at least 8 characters', 400, 400);
            }
            $data['password_hash'] = password_hash($data['password'], PASSWORD_BCRYPT);
            unset($data['password']);
        }

        $user->update($data);
        $user->refresh();

        // 写审计日志
        $this->writeAuditLog('Identity', 'UPDATE', 'user', (string) $id, [
            'before' => $beforeData,
            'after' => $user->toArray(),
        ], $operatorId);

        return $user->toArray();
    }

    /**
     * 删除用户（软删除：改状态为DISABLED）
     */
    public function delete(int $id, ?int $operatorId = null): array
    {
        $user = User::find($id);
        if (!$user) {
            throw new BusinessException('User not found', 404, 404);
        }

        $beforeData = $user->toArray();
        $user->update(['status' => self::STATUS_DISABLED]);

        // 写审计日志
        $this->writeAuditLog('Identity', 'DELETE', 'user', (string) $id, [
            'before' => $beforeData,
        ], $operatorId);

        return ['message' => 'User deleted successfully'];
    }

    /**
     * 用户登录
     */
    public function login(string $username, string $password, string $ip): array
    {
        $user = User::where('username', $username)->first();
        if (!$user) {
            throw new BusinessException('Invalid username or password', 401, 401);
        }

        if ($user->status !== self::STATUS_ACTIVE) {
            throw new BusinessException('User is disabled', 403, 403);
        }

        if (!password_verify($password, $user->password_hash)) {
            throw new BusinessException('Invalid username or password', 401, 401);
        }

        // 更新最后登录时间
        $user->update([
            'last_login_at' => date('Y-m-d H:i:s'),
            'last_login_ip' => $ip,
        ]);

        // 获取角色和权限
        $roles = $this->getUserRoles($user->id);
        $permissions = $this->getUserPermissions($user->id);

        return [
            'user' => [
                'id' => $user->id,
                'username' => $user->username,
                'real_name' => $user->real_name,
                'email' => $user->email,
            ],
            'roles' => $roles,
            'permissions' => array_column($permissions, 'name'),
        ];
    }

    /**
     * 为用户分配角色
     */
    public function assignRoles(int $userId, array $roleIds, ?int $operatorId = null): array
    {
        $user = User::find($userId);
        if (!$user) {
            throw new BusinessException('User not found', 404, 404);
        }

        $beforeRoles = $this->getUserRoles($userId);

        // 删除旧角色
        UserRole::where('user_id', $userId)->delete();

        // 添加新角色
        foreach ($roleIds as $roleId) {
            UserRole::create([
                'user_id' => $userId,
                'role_id' => $roleId,
            ]);
        }

        $afterRoles = $this->getUserRoles($userId);

        // 写审计日志
        $this->writeAuditLog('Identity', 'ASSIGN_ROLE', 'user', (string) $userId, [
            'before' => ['roles' => $beforeRoles],
            'after' => ['roles' => $afterRoles],
        ], $operatorId);

        return ['message' => 'Roles assigned successfully'];
    }

    /**
     * 获取用户的角色列表
     */
    public function getUserRoles(int $userId): array
    {
        return User::find($userId)?->roles?->toArray() ?? [];
    }

    /**
     * 获取用户的权限列表
     */
    public function getUserPermissions(int $userId): array
    {
        $user = User::with(['roles.permissions'])->find($userId);
        if (!$user) {
            return [];
        }

        $permissions = [];
        foreach ($user->roles as $role) {
            foreach ($role->permissions as $permission) {
                $permissions[$permission->id] = $permission->toArray();
            }
        }

        return array_values($permissions);
    }

    /**
     * 验证用户名格式
     */
    private function validateUsername(string $username): bool
    {
        return preg_match('/^[a-zA-Z0-9_]{4,50}$/', $username) === 1;
    }

    /**
     * 验证邮箱格式
     */
    private function validateEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * 写审计日志
     */
    private function writeAuditLog(string $module, string $action, string $entityType, string $entityId, array $changes, ?int $userId = null): void
    {
        AuditLog::create([
            'user_id' => $userId,
            'module' => $module,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'changes' => json_encode($changes),
        ]);
    }
}
