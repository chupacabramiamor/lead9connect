<?php

namespace Chupacabramiamor\Lead9Connect;

use Chupacabramiamor\Lead9Connect\BaseResponse;
use Chupacabramiamor\Lead9Connect\Contracts\UseCache;
use Chupacabramiamor\Lead9Connect\Exceptions\OperationException;
use GuzzleHttp\Client as GuzzleHttpClient;
use GuzzleHttp\Psr7\Request;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;

class Client
{
    public function __construct(
        private string $baseUrl,
        private ?string $apiToken,
        private LoggerInterface $logger,
        private CacheInterface $cache,
    ) {}

    public function call(AbstractCommand $command, bool $forceCacheRefresh = false): BaseResponse
    {
        $contents = null;

        if ($command instanceof UseCache) {
            if ($forceCacheRefresh) {
                $this->logger->info('Invalidating cache', ['cache_key' => $command->getCacheKey()]);
                $this->invalidateCache($command);
            } else {
                $contents = $this->cache->get($command->getCacheKey());

                if ($contents) {
                    $this->logger->info('Cache hit', ['command' => $command->getName(), 'cache_key' => $command->getCacheKey()]);
                } else {
                    $this->logger->debug('Cache miss', ['command' => $command->getName(), 'cache_key' => $command->getCacheKey()]);
                }
            }
        }

        /** @var class-string<BaseResponse> $responseClass */
        $responseClass = $command->getResponseClass();

        if ($contents) {
            $this->logger->info('Command executed successfully', ['class' => $command->getName()]);
            return new $responseClass($contents);
        }

        $client = new GuzzleHttpClient([
            'timeout'  => 15,
            'base_uri' => $this->baseUrl,
            'verify'   => false,
        ]);

        $this->logger->debug('Making API request', ['request' => json_encode($command)]);

        $response = $client->send($this->makeRequest($command, $command->payload()));

        /** @var mixed $contents Decoded JSON response body. */
        $contents = trim($response->getBody()->getContents());

        if (!$contents) {
            $this->logger->error('Command execution failed', ['command' => $command->getName(), 'request_id' => $response->getHeaderLine('X-Request-Id')]);
            throw new OperationException(null, $response->getHeaderLine('X-Request-Id'));
        }

        $data = json_decode($contents);

        if (empty($data->success)) {
            $this->logger->error('Command execution failed', ['command' => $command->getName(), 'response' => $contents, 'request_id' => $response->getHeaderLine('X-Request-Id')]);
            throw new OperationException(
                $data->error ?? $data->message ?? null,
                $response->getHeaderLine('X-Request-Id'),
            );
        }

        if ($command instanceof UseCache) {
            $this->cache->set($command->getCacheKey(), $data, $command->getCacheTtl());
            $this->logger->debug('Cached response', ['class' => $command->getName(), 'cache_key' => $command->getCacheKey(), 'ttl' => $command->getCacheTtl()]);
        }

        return new $responseClass($data);
    }

    public function invalidateCache(UseCache $command): void
    {
        $this->cache->delete($command->getCacheKey());
    }

    private function makeRequest(AbstractCommand $command, array $payload = []): Request
    {
        $query = array_merge($payload, [
            'ip' => static::getRemoteIp() ?: 'UNKNOWN',
            'comment' => $payload['comment'] ?? $payload['os'] ?? '',
        ]);

        $headers = [
            'Content-Type' => 'application/x-www-form-urlencoded',
            'X-Api-Token' => $this->apiToken,
        ];

        return new Request(
            $command->getMethod(),
            "?command={$command->getName()}",
            array_filter($headers),
            urldecode(http_build_query($query))
        );
    }

    private static function getRemoteIp(): ?string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? getenv('REMOTE_ADDR') ?: null;

        return is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP)
            ? $ip
            : null;
    }
}
