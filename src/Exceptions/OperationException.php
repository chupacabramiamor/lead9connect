<?php

namespace Chupacabramiamor\Lead9Connect\Exceptions;

use Exception;

class OperationException extends Exception
{
    public function __construct(
        string|null $message = null,
        protected string $requestId = 'NONE',
    ) {
        $this->message = $message ?: "Невдається закінчити закінчити цю операцію.";
    }

    public function getRequestId(): ?string
    {
        return $this->requestId;
    }
}
