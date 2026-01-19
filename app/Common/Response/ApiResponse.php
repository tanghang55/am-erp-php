<?php

declare(strict_types=1);

namespace App\Common\Response;

use Hyperf\Context\ApplicationContext;
use Hyperf\HttpServer\Contract\ResponseInterface;
use Psr\Http\Message\ResponseInterface as PsrResponseInterface;

final class ApiResponse
{
    public static function success(mixed $data = null, string $message = 'OK'): PsrResponseInterface
    {
        return self::response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ]);
    }

    public static function error(string $message, int $code = 400, mixed $data = null): PsrResponseInterface
    {
        return self::response()->json([
            'success' => false,
            'message' => $message,
            'code' => $code,
            'data' => $data,
        ])->withStatus($code >= 400 && $code < 600 ? $code : 400);
    }

    private static function response(): ResponseInterface
    {
        return ApplicationContext::getContainer()->get(ResponseInterface::class);
    }
}
