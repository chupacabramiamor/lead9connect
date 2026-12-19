<?php

namespace Chupacabramiamor\Lead9Connect;

use Illuminate\Support\Arr;

class BaseResponse
{
    public function __construct(protected array|object $data) {}

    public function get(string $key, mixed $default = null): mixed
    {
        return Arr::get((array) $this->data, $key, $default);
    }

    public function contents(): array|object
    {
        return $this->data;
    }
}
