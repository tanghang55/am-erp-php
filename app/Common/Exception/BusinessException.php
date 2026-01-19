<?php

declare(strict_types=1);

namespace App\Common\Exception;

use RuntimeException;

final class BusinessException extends RuntimeException
{
    public function __construct(
        string $message,
        private int $errorCode = 400,
        private int $httpStatus = 400,
        private mixed $data = null
    ) {
        parent::__construct($message, $errorCode);
    }

    public function getErrorCode(): int
    {
        return $this->errorCode;
    }

    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }

    public function getData(): mixed
    {
        return $this->data;
    }
}
