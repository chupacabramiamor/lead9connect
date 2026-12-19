<?php

namespace Chupacabramiamor\Lead9Connect\Concerns;

use Chupacabramiamor\Lead9Connect\BaseResponse;
use Chupacabramiamor\Lead9Connect\Client;

trait ExecutesCommand
{
    public static function call(array $params = [], bool $forceCacheRefresh = false): BaseResponse
    {
        $command = new static(...$params);

        /**
         * @var Client $client
         */
        $client = app(Client::class);

        return $client->call($command, $forceCacheRefresh);
    }
}
