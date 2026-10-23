<?php

namespace App\Helpers;

use Exception;

class ApiException extends Exception
{
    public function __construct(
        string $message,
        private readonly int $status = 500,
        private readonly mixed $data = null
    ) {
        parent::__construct($message);
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    public function getData(): mixed
    {
        return $this->data;
    }
}
