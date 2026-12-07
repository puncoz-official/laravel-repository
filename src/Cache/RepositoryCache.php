<?php

namespace JoBins\LaravelRepository\Cache;

use Closure;
use Illuminate\Cache\Repository as LaravelCacheRepository;
use Illuminate\Cache\TaggableStore;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class RepositoryCache
{
    private const VERSION_TTL_SECONDS = 315360000;

    /**
     * @var array<string, bool>
     */
    protected static array $trackedModels = [];

    /**
     * @var array<string, bool>
     */
    protected static array $trackedTables = [];

    /**
     * @param array<int, string> $models
     * @param array<int, string> $tables
     */
    public static function registerTracked(array $models, array $tables = []): void
    {
        foreach ($models as $modelClass) {
            if ($modelClass !== '') {
                self::$trackedModels[$modelClass] = true;
            }
        }

        foreach ($tables as $table) {
            if ($table !== '') {
                self::$trackedTables[$table] = true;
            }
        }
    }

    public static function isTracked(string $modelClass, ?string $table = null): bool
    {
        if (isset(self::$trackedModels[$modelClass])) {
            return true;
        }

        return $table !== null && $table !== '' && isset(self::$trackedTables[$table]);
    }

    public static function resetTracked(): void
    {
        self::$trackedModels = [];
        self::$trackedTables = [];
    }

    public function isEnabled(): bool
    {
        return (bool) config('repository.cache.enabled', true);
    }

    public function defaultMinutes(): int
    {
        return (int) config('repository.cache.minutes', 60);
    }

    public function prefix(): string
    {
        return (string) config('repository.cache.prefix', 'laravel-repository');
    }

    public function store(): CacheRepository
    {
        /** @var string|null $storeName */
        $storeName = config('repository.cache.store');

        return Cache::store($storeName);
    }

    public function supportsTags(?CacheRepository $store = null): bool
    {
        $store ??= $this->store();

        return $store instanceof LaravelCacheRepository
            && $store->getStore() instanceof TaggableStore;
    }

    public function tagForModel(string $modelClass): string
    {
        return sprintf('%s:model:%s', $this->prefix(), $modelClass);
    }

    public function tagForTable(string $table): string
    {
        return sprintf('%s:table:%s', $this->prefix(), $table);
    }

    /**
     * @param array<int, string> $models
     * @param array<int, string> $tables
     *
     * @return array<int, string>
     */
    public function tagsFor(array $models, array $tables = []): array
    {
        $tags = [];

        foreach ($models as $modelClass) {
            $tags[] = $this->tagForModel($modelClass);
        }

        foreach ($tables as $table) {
            $tags[] = $this->tagForTable($table);
        }

        return array_values(array_unique($tags));
    }

    public function versionKeyForModel(string $modelClass): string
    {
        return sprintf('%s:version:model:%s', $this->prefix(), sha1($modelClass));
    }

    public function versionKeyForTable(string $table): string
    {
        return sprintf('%s:version:table:%s', $this->prefix(), sha1($table));
    }

    public function trackedKeyForModel(string $modelClass): string
    {
        return sprintf('%s:tracked:model:%s', $this->prefix(), sha1($modelClass));
    }

    public function trackedKeyForTable(string $table): string
    {
        return sprintf('%s:tracked:table:%s', $this->prefix(), sha1($table));
    }

    public function currentVersion(string $modelClass): string
    {
        return $this->readOrInitializeVersion($this->versionKeyForModel($modelClass));
    }

    /**
     * @param array<int, string> $models
     * @param array<int, string> $tables
     */
    public function versionSignature(array $models, array $tables = []): string
    {
        $parts = [];

        foreach (array_unique($models) as $modelClass) {
            $parts[] = 'm' . $this->readOrInitializeVersion($this->versionKeyForModel($modelClass));
        }

        foreach (array_unique($tables) as $table) {
            $parts[] = 't' . $this->readOrInitializeVersion($this->versionKeyForTable($table));
        }

        return implode('_', $parts);
    }

    /**
     * @param array<int, string> $models
     * @param array<int, string> $tables
     */
    public function remember(
        array $models,
        array $tables,
        string $key,
        int $minutes,
        Closure $callback
    ): mixed {
        self::registerTracked($models, $tables);

        $store = $this->store();
        $ttlSeconds = max(0, $minutes * 60);

        if ($store instanceof LaravelCacheRepository && $store->getStore() instanceof TaggableStore) {
            $this->markTracked($store, $models, $tables);
            $tagged = $store->tags($this->tagsFor($models, $tables));
            $cached = $tagged->get($key);

            if ($cached !== null) {
                return $cached;
            }

            $versionBefore = $this->versionSignature($models, $tables);
            $value = $callback();

            if ($this->versionSignature($models, $tables) === $versionBefore) {
                $tagged->put($key, $value, $ttlSeconds);
            }

            return $value;
        }

        return $store->remember($key, $ttlSeconds, $callback);
    }

    public function flushAfterCommit(
        string $modelClass,
        ?string $table = null,
        bool $onlyIfTracked = false,
        ?Connection $connection = null
    ): bool {
        if ($connection !== null && $connection->transactionLevel() > 0) {
            $connection->afterCommit(function () use ($modelClass, $table, $onlyIfTracked): void {
                $this->flushForModel($modelClass, $table, $onlyIfTracked);
            });

            return true;
        }

        return $this->flushForModel($modelClass, $table, $onlyIfTracked);
    }

    public function flushForModel(string $modelClass, ?string $table = null, bool $onlyIfTracked = false): bool
    {
        try {
            $store = $this->store();

            if ($store instanceof LaravelCacheRepository && $store->getStore() instanceof TaggableStore) {
                $flushModel = ! $onlyIfTracked || $store->has($this->trackedKeyForModel($modelClass));
                $flushTable = $table !== null
                    && $table !== ''
                    && (! $onlyIfTracked || $store->has($this->trackedKeyForTable($table)));

                if (! $flushModel && ! $flushTable) {
                    return false;
                }

                $flushed = true;

                if ($flushModel) {
                    $flushed = $store->tags([$this->tagForModel($modelClass)])->flush();
                    $this->bumpVersionKey($this->versionKeyForModel($modelClass), false);
                }

                if ($flushTable) {
                    $flushed = $store->tags([$this->tagForTable($table)])->flush() && $flushed;
                    $this->bumpVersionKey($this->versionKeyForTable($table), false);
                }

                return $flushed;
            }

            $flushed = $this->bumpVersionKey($this->versionKeyForModel($modelClass), $onlyIfTracked);

            if ($table !== null && $table !== '') {
                $flushed = $this->bumpVersionKey($this->versionKeyForTable($table), $onlyIfTracked) || $flushed;
            }

            return $flushed;
        } catch (Throwable $exception) {
            Log::warning('Failed to invalidate repository cache.', [
                'model' => $modelClass,
                'table' => $table,
                'exception' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * @param array<int, string> $models
     * @param array<int, string> $tables
     */
    protected function markTracked(CacheRepository $store, array $models, array $tables): void
    {
        foreach (array_unique($models) as $modelClass) {
            $store->add($this->trackedKeyForModel($modelClass), true, self::VERSION_TTL_SECONDS);
        }

        foreach (array_unique($tables) as $table) {
            $store->add($this->trackedKeyForTable($table), true, self::VERSION_TTL_SECONDS);
        }
    }

    protected function readOrInitializeVersion(string $versionKey): string
    {
        $store = $this->store();
        $version = $store->get($versionKey);

        if ($version !== null) {
            return (string) $version;
        }

        $token = $this->generateVersionToken();
        $store->add($versionKey, $token, self::VERSION_TTL_SECONDS);

        return (string) ($store->get($versionKey) ?? $token);
    }

    protected function bumpVersionKey(string $versionKey, bool $onlyIfTracked): bool
    {
        $store = $this->store();

        if ($onlyIfTracked && $store->get($versionKey) === null) {
            return false;
        }

        return $store->forever($versionKey, $this->generateVersionToken());
    }

    protected function generateVersionToken(): string
    {
        return bin2hex(random_bytes(16));
    }
}
