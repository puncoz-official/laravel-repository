<?php

namespace JoBins\LaravelRepository\Cache;

use Closure;
use Illuminate\Cache\Repository as LaravelCacheRepository;
use Illuminate\Cache\TaggableStore;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;

class RepositoryCache
{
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

    public function currentVersion(string $modelClass): int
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
        $store = $this->store();
        $ttlSeconds = max(0, $minutes * 60);

        if ($store instanceof LaravelCacheRepository && $store->getStore() instanceof TaggableStore) {
            return $store->tags($this->tagsFor($models, $tables))->remember($key, $ttlSeconds, $callback);
        }

        return $store->remember($key, $ttlSeconds, $callback);
    }

    public function flushForModel(string $modelClass, ?string $table = null, bool $onlyIfTracked = false): bool
    {
        $store = $this->store();

        if ($store instanceof LaravelCacheRepository && $store->getStore() instanceof TaggableStore) {
            $tags = [$this->tagForModel($modelClass)];

            if ($table !== null && $table !== '') {
                $tags[] = $this->tagForTable($table);
            }

            $flushed = true;

            foreach ($tags as $tag) {
                $flushed = $store->tags([$tag])->flush() && $flushed;
            }

            return $flushed;
        }

        $flushed = $this->bumpVersionKey($this->versionKeyForModel($modelClass), $onlyIfTracked);

        if ($table !== null && $table !== '') {
            $flushed = $this->bumpVersionKey($this->versionKeyForTable($table), $onlyIfTracked) || $flushed;
        }

        return $flushed;
    }

    protected function readOrInitializeVersion(string $versionKey): int
    {
        $store = $this->store();
        $version = $store->get($versionKey);

        if ($version === null) {
            $store->forever($versionKey, 1);

            return 1;
        }

        return (int) $version;
    }

    protected function bumpVersionKey(string $versionKey, bool $onlyIfTracked): bool
    {
        $store = $this->store();
        $current = $store->get($versionKey);

        if ($onlyIfTracked && $current === null) {
            return false;
        }

        return $store->forever($versionKey, ((int) $current) + 1);
    }
}
