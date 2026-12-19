<?php
namespace Chupacabramiamor\Lead9Connect;

use JsonSerializable;

abstract class AbstractCommand implements JsonSerializable
{
    protected $sensitiveFields = ['password'];

    abstract public function payload(): array;

    public function getName(): string
    {
        $segments = explode("\\", static::class);
        return lcfirst(end($segments));
    }

    public function getMethod(): string
    {
        return "POST";
    }

    public function getResponseClass(): string
    {
        return BaseResponse::class;
    }

    public function jsonSerialize(): array
    {
        $payload = $this->payload();

        foreach ($this->sensitiveFields as $field) {
            if (array_key_exists($field, $payload)) {
                $payload[$field] = str_repeat('*', strlen($payload[$field]));
            }
        }

        return [
            'command' => $this->getName(),
            'payload' => $payload,
        ];
    }
}
