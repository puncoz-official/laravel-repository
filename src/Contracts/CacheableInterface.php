<?php

namespace JoBins\LaravelRepository\Contracts;

interface CacheableInterface
{
    public function skipCache(bool $status = true): self;

    public function flushCache(): bool;

    public function getCacheMinutes(): int;

    public function getCacheKey(string $method, array $args = []): string;
}
