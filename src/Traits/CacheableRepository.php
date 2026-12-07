<?php

namespace JoBins\LaravelRepository\Traits;

use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\AbstractPaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use JoBins\LaravelRepository\Cache\CacheKey;
use JoBins\LaravelRepository\Cache\RepositoryCache;
use JoBins\LaravelRepository\Exceptions\UnkeyableValueException;
use Throwable;

trait CacheableRepository
{
    protected bool $skipCache = false;

    public function skipCache(bool $status = true): self
    {
        $this->skipCache = $status;

        return $this;
    }

    public function flushCache(): bool
    {
        $modelClass = $this->model();
        $table = $this->resolveModelTable($modelClass);

        return $this->repositoryCache()->flushForModel($modelClass, $table);
    }

    public function getCacheMinutes(): int
    {
        $minutes = $this->readCacheProperty('cacheMinutes');

        if ($minutes !== null) {
            return (int) $minutes;
        }

        return $this->repositoryCache()->defaultMinutes();
    }

    public function getCacheKey(string $method, array $args = []): string
    {
        $originalModel = $this->model;
        $this->model = clone $this->model;

        try {
            $this->applyFilters();
            $this->applyScope();

            if (in_array($method, ['findByField', 'getByField'], true) && count($args) >= 2) {
                $this->model = $this->model->where($args[0], $args[1]);
                $args = [$args[2] ?? ['*']];
            } elseif ($method === 'getWhere' && count($args) >= 1 && is_array($args[0])) {
                $this->model = $this->model->where($args[0]);
                $args = [$args[1] ?? ['*']];
            }

            return $this->buildCacheKey($this->makeCacheKeyBuilder(), $method, $args);
        } finally {
            $this->model = $originalModel;
        }
    }

    protected function buildCacheKey(CacheKey $cacheKey, string $method, array $args = []): string
    {
        $cache = $this->repositoryCache();
        $columns = $this->extractColumnsFromArgs($method, $args);
        $differentiator = $this->buildKeyDifferentiator($cacheKey, $method, $args);
        $rawKey = $cacheKey->make($columns, null, $differentiator);

        if ($cache->supportsTags()) {
            return sprintf('%s:%s', $cache->prefix(), sha1($rawKey));
        }

        $version = $cache->versionSignature(
            $cacheKey->getInvolvedModels(),
            $cacheKey->getInvolvedTables()
        );

        return sprintf('%s:v%s:%s', $cache->prefix(), $version, sha1($rawKey));
    }

    public function all(array $columns = ['*']): Collection|array
    {
        if (! $this->shouldCache('all')) {
            $this->skipCache = false;

            return parent::all($columns);
        }

        return $this->rememberRead('all', [$columns], fn () => $this->model->get($columns));
    }

    public function paginate(?int $limit = null, array $columns = ['*']): AbstractPaginator|array
    {
        $resolvedLimit = $limit ?: config('repository.pagination.limit');

        if (! $this->shouldCache('paginate')) {
            $this->skipCache = false;

            return parent::paginate($limit, $columns);
        }

        return $this->rememberRead(
            'paginate',
            [$resolvedLimit, $columns],
            fn () => $this->model->paginate($resolvedLimit, $columns)
        );
    }

    public function find(int|string $modelId, array $columns = ['*']): Model|array
    {
        if (! $this->shouldCache('find')) {
            $this->skipCache = false;

            return parent::find($modelId, $columns);
        }

        return $this->rememberRead('find', [$modelId, $columns], fn () => $this->model->findOrFail($modelId, $columns));
    }

    public function findByField(string $field, mixed $value, array $columns = ['*']): Model|array
    {
        if (! $this->shouldCache('findByField')) {
            $this->skipCache = false;

            return parent::findByField($field, $value, $columns);
        }

        return $this->rememberRead(
            'findByField',
            [$columns],
            fn () => $this->model->firstOrFail($columns),
            function () use ($field, $value): void {
                $this->model = $this->model->where($field, $value);
            }
        );
    }

    public function getByField(string $field, mixed $value, array $columns = ['*']): Collection|array
    {
        if (! $this->shouldCache('getByField')) {
            $this->skipCache = false;

            return parent::getByField($field, $value, $columns);
        }

        return $this->rememberRead(
            'getByField',
            [$columns],
            fn () => $this->model->get($columns),
            function () use ($field, $value): void {
                $this->model = $this->model->where($field, $value);
            }
        );
    }

    public function getWhere(array $conditions, array $columns = ['*']): Collection|array
    {
        if (! $this->shouldCache('getWhere')) {
            $this->skipCache = false;

            return parent::getWhere($conditions, $columns);
        }

        return $this->rememberRead(
            'getWhere',
            [$columns],
            fn () => $this->model->get($columns),
            function () use ($conditions): void {
                $this->model = $this->model->where($conditions);
            }
        );
    }

    public function getWhereIn(string $field, array $values, array $columns = ['*']): Collection|array
    {
        if (! $this->shouldCache('getWhereIn')) {
            $this->skipCache = false;

            return parent::getWhereIn($field, $values, $columns);
        }

        return $this->rememberRead(
            'getWhereIn',
            [$field, $values, $columns],
            fn () => $this->model->whereIn($field, $values)->get($columns)
        );
    }

    public function getWhereNotIn(string $field, array $values, array $columns = ['*']): Collection|array
    {
        if (! $this->shouldCache('getWhereNotIn')) {
            $this->skipCache = false;

            return parent::getWhereNotIn($field, $values, $columns);
        }

        return $this->rememberRead(
            'getWhereNotIn',
            [$field, $values, $columns],
            fn () => $this->model->whereNotIn($field, $values)->get($columns)
        );
    }

    public function getWhereBetween(string $field, array $values, array $columns = ['*']): Collection|array
    {
        if (! $this->shouldCache('getWhereBetween')) {
            $this->skipCache = false;

            return parent::getWhereBetween($field, $values, $columns);
        }

        return $this->rememberRead(
            'getWhereBetween',
            [$field, $values, $columns],
            fn () => $this->model->whereBetween($field, $values)->get($columns)
        );
    }

    public function create(array $data): Model|array
    {
        try {
            $result = parent::create($data);
            $this->flushCacheOnWrite();

            return $result;
        } finally {
            $this->skipCache = false;
        }
    }

    public function update(array $data, int|string $modelId): Model|array
    {
        try {
            $result = parent::update($data, $modelId);
            $this->flushCacheOnWrite();

            return $result;
        } finally {
            $this->skipCache = false;
        }
    }

    public function updateOrCreate(array $queries, array $values = []): Model|array
    {
        try {
            $result = parent::updateOrCreate($queries, $values);
            $this->flushCacheOnWrite();

            return $result;
        } finally {
            $this->skipCache = false;
        }
    }

    public function delete(int|string $modelId): void
    {
        try {
            parent::delete($modelId);
            $this->flushCacheOnWrite();
        } finally {
            $this->skipCache = false;
        }
    }

    public function deleteWhere(array $where): void
    {
        try {
            parent::deleteWhere($where);
            $this->flushCacheOnWrite();
        } finally {
            $this->skipCache = false;
        }
    }

    public function deleteWhereIn(string $column, array $values): void
    {
        try {
            parent::deleteWhereIn($column, $values);
            $this->flushCacheOnWrite();
        } finally {
            $this->skipCache = false;
        }
    }

    public function deleteWhereNotIn(string $column, array $values): void
    {
        try {
            parent::deleteWhereNotIn($column, $values);
            $this->flushCacheOnWrite();
        } finally {
            $this->skipCache = false;
        }
    }

    protected function rememberRead(
        string $method,
        array $args,
        Closure $query,
        ?Closure $prepareQuery = null
    ): mixed {
        try {
            $this->applyFilters();
            $this->applyScope();

            if ($prepareQuery !== null) {
                $prepareQuery();
            }

            $cacheKeyBuilder = $this->makeCacheKeyBuilder();
            $key = $this->buildCacheKey($cacheKeyBuilder, $method, $args);
            $minutes = $this->getCacheMinutes();

            return $this->repositoryCache()->remember(
                $cacheKeyBuilder->getInvolvedModels(),
                $cacheKeyBuilder->getInvolvedTables(),
                $key,
                $minutes,
                fn () => $this->present($query())
            );
        } catch (UnkeyableValueException) {
            return $this->present($query());
        } finally {
            $this->resetModel();
            $this->resetScope();
            $this->skipCache = false;
        }
    }

    protected function flushCacheOnWrite(): void
    {
        $cache = $this->repositoryCache();

        if (! $cache->isEnabled()) {
            return;
        }

        $modelClass = $this->model();
        $table = $this->resolveModelTable($modelClass);
        $connection = $this->resolveModelConnection($modelClass);

        $cache->flushAfterCommit($modelClass, $table, false, $connection);
    }

    protected function shouldCache(string $method): bool
    {
        if ($this->skipCache || ! $this->repositoryCache()->isEnabled() || $this->inTransaction()) {
            return false;
        }

        $cacheOnly = $this->readCacheListProperty('cacheOnly');

        if ($cacheOnly !== []) {
            return in_array($method, $cacheOnly, true);
        }

        $cacheExcept = $this->readCacheListProperty('cacheExcept');

        if ($cacheExcept !== []) {
            return ! in_array($method, $cacheExcept, true);
        }

        return true;
    }

    protected function inTransaction(): bool
    {
        $connection = $this->resolveModelConnection($this->model());

        return $connection !== null && $connection->transactionLevel() > 0;
    }

    protected function makeCacheKeyBuilder(): CacheKey
    {
        return new CacheKey(
            $this->model,
            $this->model(),
            static::class,
            $this->repositoryCache()->prefix()
        );
    }

    protected function repositoryCache(): RepositoryCache
    {
        return new RepositoryCache();
    }

    protected function buildKeyDifferentiator(CacheKey $cacheKey, string $method, array $args): string
    {
        $payload = [
            'method' => $method,
            'args' => $cacheKey->normalizeForKey($args),
            'page' => $method === 'paginate' ? Paginator::resolveCurrentPage() : null,
            'path' => $method === 'paginate' ? Paginator::resolveCurrentPath() : null,
            'transformer' => [
                'skip' => $this->skipTransformer,
                'transformer' => $this->describeTransformer(),
                'includes' => $this->includes,
            ],
        ];

        try {
            return '-meta:' . sha1(serialize($payload));
        } catch (Throwable) {
            throw new UnkeyableValueException('Unable to serialize cache key arguments.');
        }
    }

    protected function describeTransformer(): ?array
    {
        if ($this->transformer === null) {
            return null;
        }

        try {
            return [
                'class' => $this->transformer::class,
                'state' => sha1(serialize($this->transformer)),
            ];
        } catch (Throwable) {
            return [
                'class' => $this->transformer::class,
                'state' => spl_object_id($this->transformer),
            ];
        }
    }

    protected function extractColumnsFromArgs(string $method, array $args): array
    {
        $last = $args !== [] ? $args[array_key_last($args)] : null;

        if (is_array($last) && in_array($method, [
            'all',
            'paginate',
            'find',
            'findByField',
            'getByField',
            'getWhere',
            'getWhereIn',
            'getWhereNotIn',
            'getWhereBetween',
        ], true)) {
            return $last;
        }

        return ['*'];
    }

    protected function resolveModelTable(string $modelClass): ?string
    {
        return $this->resolveModelInstance($modelClass)?->getTable();
    }

    protected function resolveModelConnection(string $modelClass): ?Connection
    {
        $connection = $this->resolveModelInstance($modelClass)?->getConnection();

        return $connection instanceof Connection ? $connection : null;
    }

    protected function resolveModelInstance(string $modelClass): ?Model
    {
        if (isset($this->model) && ($this->model instanceof EloquentBuilder || $this->model instanceof Relation)) {
            return $this->model->getModel();
        }

        if (! is_subclass_of($modelClass, Model::class)) {
            return null;
        }

        return new $modelClass();
    }

    protected function readCacheProperty(string $property): mixed
    {
        $properties = get_object_vars($this);

        return $properties[$property] ?? null;
    }

    /**
     * @return array<int, string>
     */
    protected function readCacheListProperty(string $property): array
    {
        $value = $this->readCacheProperty($property);

        return is_array($value) ? array_values($value) : [];
    }
}
