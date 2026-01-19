<?php

declare(strict_types=1);

namespace App\Middleware;

use Hyperf\HttpMessage\Stream\SwooleStream;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class CorsMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        // 处理预检请求（OPTIONS）
        if ($request->getMethod() === 'OPTIONS') {
            return $this->buildResponse()
                ->withStatus(200);
        }

        // 处理实际请求
        $response = $handler->handle($request);
        return $this->addCorsHeaders($response);
    }

    private function buildResponse(): ResponseInterface
    {
        return (new \Hyperf\HttpMessage\Base\Response())
            ->withBody(new SwooleStream(''))
            ->withAddedHeader('Access-Control-Allow-Origin', '*')
            ->withAddedHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
            ->withAddedHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With')
            ->withAddedHeader('Access-Control-Max-Age', '86400');
    }

    private function addCorsHeaders(ResponseInterface $response): ResponseInterface
    {
        return $response
            ->withHeader('Access-Control-Allow-Origin', '*')
            ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
            ->withHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With')
            ->withHeader('Access-Control-Max-Age', '86400');
    }
}
