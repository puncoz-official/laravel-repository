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

    public function versionKeyForModel(string $modelClass): string
    {
        return sprintf('%s:version:%s', $this->prefix(), sha1($modelClass));
    }

    public function currentVersion(string $modelClass): int
    {
        $store = $this->store();
        $versionKey = $this->versionKeyForModel($modelClass);
        $version = $store->get($versionKey);

        if ($version === null) {
            $store->forever($versionKey, 1);

            return 1;
        }

        return (int) $version;
    }

    public function remember(string $modelClass, string $key, int $minutes, Closure $callback): mixed
    {
        $store = $this->store();
        $ttlSeconds = max(0, $minutes * 60);

        if ($store instanceof LaravelCacheRepository && $store->getStore() instanceof TaggableStore) {
            return $store->tags([$this->tagForModel($modelClass)])->remember($key, $ttlSeconds, $callback);
        }

        return $store->remember($key, $ttlSeconds, $callback);
    }

    public function flushForModel(string $modelClass, bool $onlyIfTracked = false): bool
    {
        $store = $this->store();

        if ($store instanceof LaravelCacheRepository && $store->getStore() instanceof TaggableStore) {
            return $store->tags([$this->tagForModel($modelClass)])->flush();
        }

        $versionKey = $this->versionKeyForModel($modelClass);
        $current = $store->get($versionKey);

        if ($onlyIfTracked && $current === null) {
            return false;
        }

        return $store->forever($versionKey, ((int) $current) + 1);
    }
}
