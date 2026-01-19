<?php

declare(strict_types=1);

namespace App\Identity\Model;

use Hyperf\DbConnection\Model\Model;

/**
 * @property int $id 用户ID
 * @property string $username 用户名（登录名）
 * @property string $password_hash 密码哈希（bcrypt）
 * @property string $real_name 真实姓名
 * @property string $email 邮箱
 * @property string $phone 手机号
 * @property string $status 状态：ACTIVE=启用 DISABLED=禁用
 * @property string $last_login_at 最后登录时间
 * @property \\Carbon\\Carbon $created_at 创建时间
 * @property \\Carbon\\Carbon $updated_at 更新时间
 */
class User extends Model
{
    /**
     * The table associated with the model.
     */
    protected ?string $table = 'users';

    /**
     * The attributes that are mass assignable.
     */
    protected array $fillable = ['id', 'username', 'password_hash', 'real_name', 'email', 'phone', 'status', 'last_login_at', 'created_at', 'updated_at'];

    /**
     * The attributes that should be cast to native types.
     */
    protected array $casts = ['id' => 'integer', 'created_at' => 'datetime', 'updated_at' => 'datetime'];
}



