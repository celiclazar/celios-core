<?php

namespace Celios\Core\Services\Queue\Drivers;

use Carbon\Carbon;
use Celios\Core\Services\Queue\Contracts\QueueDriverInspectorInterface;
use Illuminate\Redis\Connections\Connection;
use Illuminate\Redis\Connections\PredisConnection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Redis;
use Throwable;

class RedisQueueInspector implements QueueDriverInspectorInterface
{
    protected string $connectionName;

    public function __construct(?string $connectionName = null)
    {
        $this->connectionName = $connectionName
            ?? config('queue.connections.redis.connection', 'default');
    }

    public function getDriverName(): string
    {
        return 'redis';
    }

    public function isAvailable(): bool
    {
        try {
            $redis = Redis::connection($this->connectionName);
            $pong = $redis->ping();

            if ($pong === true) {
                return true;
            }

            if (is_object($pong) && method_exists($pong, '__toString')) {
                $pong = (string) $pong;
            }

            return is_string($pong) && strtoupper(ltrim($pong, '+')) === 'PONG';
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Resolve the Redis key for a queue, adding Cluster hash tags when required.
     */
    protected function queueKey(mixed $redis, string $queue): string
    {
        $isCluster = is_object($redis) && method_exists($redis, 'isCluster') && $redis->isCluster();

        if ($isCluster && ! Connection::hasHashTag($queue)) {
            return "queues:{{$queue}}";
        }

        return "queues:{$queue}";
    }

    /**
     * Execute zrangebyscore in a client-agnostic way across PhpRedis and Predis.
     *
     * @return array<int|string, mixed>
     */
    protected function zrangeByScore(mixed $redis, string $key, int $limit, bool $withScores = false): array
    {
        $options = $redis instanceof PredisConnection
            ? ['limit' => ['offset' => 0, 'count' => $limit]]
            : ['limit' => [0, $limit]];

        if ($withScores) {
            $options['withscores'] = true;
        }

        $result = $redis->zrangebyscore($key, '-inf', '+inf', $options);

        return is_array($result) ? $result : [];
    }

    public function getDiagnostics(): array
    {
        $connected = $this->isAvailable();
        $host = config('database.redis.default.host', '127.0.0.1');
        $port = config('database.redis.default.port', '6379');
        $client = config('database.redis.client', 'phpredis');

        return [
            'driver' => 'redis',
            'connected' => $connected,
            'client' => $client,
            'host' => "{$host}:{$port}",
            'connection_name' => $this->connectionName,
            'message' => $connected ? "Redis connected ({$client})" : "Cannot connect to Redis at {$host}:{$port}",
        ];
    }

    public function getPendingJobs(string $queue = 'default', int $limit = 50): Collection
    {
        if (! $this->isAvailable()) {
            return collect();
        }

        try {
            $redis = Redis::connection($this->connectionName);
            $baseKey = $this->queueKey($redis, $queue);
            $jobs = collect();

            // 1. Reserved jobs (in flight) from Sorted Set
            $reservedRaw = $this->zrangeByScore($redis, "{$baseKey}:reserved", $limit, withScores: true);

            foreach ($reservedRaw as $rawPayload => $score) {
                $payload = json_decode((string) $rawPayload, true) ?: [];
                $jobs->push($this->formatRedisJob(
                    id: $payload['id'] ?? md5((string) $rawPayload),
                    queue: $queue,
                    payload: $payload,
                    rawPayload: (string) $rawPayload,
                    isReserved: true,
                    reservedAt: (int) $score
                ));
            }

            // 2. Immediate waiting jobs from List
            $remainingLimit = max(0, $limit - $jobs->count());
            if ($remainingLimit > 0) {
                $rawList = $redis->lrange($baseKey, 0, $remainingLimit - 1);
                if (is_array($rawList)) {
                    foreach ($rawList as $rawPayload) {
                        $payload = json_decode((string) $rawPayload, true) ?: [];
                        $jobs->push($this->formatRedisJob(
                            id: $payload['id'] ?? md5((string) $rawPayload),
                            queue: $queue,
                            payload: $payload,
                            rawPayload: (string) $rawPayload,
                            isReserved: false
                        ));
                    }
                }
            }

            // 3. Delayed jobs from Sorted Set
            $remainingDelayedLimit = max(0, $limit - $jobs->count());
            if ($remainingDelayedLimit > 0) {
                $delayedRaw = $this->zrangeByScore($redis, "{$baseKey}:delayed", $remainingDelayedLimit, withScores: true);

                foreach ($delayedRaw as $rawPayload => $score) {
                    $payload = json_decode((string) $rawPayload, true) ?: [];
                    $jobs->push($this->formatRedisJob(
                        id: $payload['id'] ?? md5((string) $rawPayload),
                        queue: $queue,
                        payload: $payload,
                        rawPayload: (string) $rawPayload,
                        isReserved: false,
                        availableAt: (int) $score
                    ));
                }
            }

            return $jobs;
        } catch (Throwable) {
            return collect();
        }
    }

    protected const MAX_DELETE_SCAN_ITEMS = 1000;

    public function deletePendingJob(string|int $id, string $queue = 'default'): bool
    {
        if (! $this->isAvailable()) {
            return false;
        }

        try {
            $redis = Redis::connection($this->connectionName);
            $baseKey = $this->queueKey($redis, $queue);

            // Search in active list (bounded scan to prevent Redis stalls / PHP OOM on large queues)
            $listItems = $redis->lrange($baseKey, 0, self::MAX_DELETE_SCAN_ITEMS - 1);
            if (is_array($listItems)) {
                foreach ($listItems as $item) {
                    $decoded = json_decode((string) $item, true);
                    if (($decoded['id'] ?? null) == $id) {
                        $redis->lrem($baseKey, 1, $item);

                        return true;
                    }
                }
            }

            // Search in delayed zset (bounded)
            $delayedItems = $this->zrangeByScore($redis, "{$baseKey}:delayed", self::MAX_DELETE_SCAN_ITEMS);
            foreach ($delayedItems as $item) {
                $decoded = json_decode((string) $item, true);
                if (($decoded['id'] ?? null) == $id) {
                    $redis->zrem("{$baseKey}:delayed", $item);

                    return true;
                }
            }

            // Search in reserved zset (bounded)
            $reservedItems = $this->zrangeByScore($redis, "{$baseKey}:reserved", self::MAX_DELETE_SCAN_ITEMS);
            foreach ($reservedItems as $item) {
                $decoded = json_decode((string) $item, true);
                if (($decoded['id'] ?? null) == $id) {
                    $redis->zrem("{$baseKey}:reserved", $item);

                    return true;
                }
            }

            return false;
        } catch (Throwable) {
            return false;
        }
    }

    public function getQueueSize(string $queue = 'default'): int
    {
        if (! $this->isAvailable()) {
            return 0;
        }

        try {
            $redis = Redis::connection($this->connectionName);
            $baseKey = $this->queueKey($redis, $queue);
            $size = (int) $redis->llen($baseKey);
            $delayed = (int) $redis->zcard("{$baseKey}:delayed");
            $reserved = (int) $redis->zcard("{$baseKey}:reserved");

            return $size + $delayed + $reserved;
        } catch (Throwable) {
            return 0;
        }
    }

    public function getQueueNames(): array
    {
        $configured = config('queue.connections.redis.queues', []);
        $defaultQueue = (string) config('queue.connections.redis.queue', 'default');

        $queues = array_merge([$defaultQueue, 'default'], is_array($configured) ? $configured : []);

        return array_values(array_unique(array_filter($queues, fn ($q) => is_string($q) && $q !== '')));
    }

    protected function formatRedisJob(
        string $id,
        string $queue,
        array $payload,
        string $rawPayload,
        bool $isReserved = false,
        ?int $reservedAt = null,
        ?int $availableAt = null
    ): array {
        $jobName = $payload['displayName']
            ?? $payload['data']['commandName']
            ?? 'Unknown Job';

        return [
            'id' => $id,
            'queue' => $queue,
            'job_name' => $jobName,
            'attempts' => $payload['attempts'] ?? 0,
            'is_reserved' => $isReserved,
            'reserved_at' => $reservedAt ? Carbon::createFromTimestamp($reservedAt)->toDateTimeString() : null,
            'available_at' => $availableAt ? Carbon::createFromTimestamp($availableAt)->toDateTimeString() : null,
            'created_at' => null,
            'payload' => $payload,
            'formatted_payload' => json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
        ];
    }
}
