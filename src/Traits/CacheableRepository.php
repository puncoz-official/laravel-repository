<?php

namespace JoBins\LaravelRepository\Traits;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\AbstractPaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use JoBins\LaravelRepository\Cache\RepositoryCache;
use ReflectionFunction;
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
        return $this->repositoryCache()->flushForModel($this->model());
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
        $cache = $this->repositoryCache();
        $payload = [
            'repository' => static::class,
            'model' => $this->model(),
            'method' => $method,
            'args' => $this->normalizeValue($args),
            'query' => $this->extractQuerySignature(),
            'page' => $method === 'paginate' ? Paginator::resolveCurrentPage() : null,
            'transformer' => $this->extractTransformerSignature(),
        ];

        $hash = sha1(serialize($payload));
        $prefix = $cache->prefix();

        if ($cache->supportsTags()) {
            return sprintf('%s:%s', $prefix, $hash);
        }

        $version = $cache->currentVersion($this->model());

        return sprintf('%s:v%d:%s', $prefix, $version, $hash);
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
            [$field, $value, $columns],
            fn () => $this->model->where($field, $value)->firstOrFail($columns)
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
            [$field, $value, $columns],
            fn () => $this->model->where($field, $value)->get($columns)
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
            [$conditions, $columns],
            fn () => $this->model->where($conditions)->get($columns)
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
        $result = parent::create($data);
        $this->flushCache();

        return $result;
    }

    public function update(array $data, int|string $modelId): Model|array
    {
        $result = parent::update($data, $modelId);
        $this->flushCache();

        return $result;
    }

    public function updateOrCreate(array $queries, array $values = []): Model|array
    {
        $result = parent::updateOrCreate($queries, $values);
        $this->flushCache();

        return $result;
    }

    public function delete(int|string $modelId): void
    {
        parent::delete($modelId);
        $this->flushCache();
    }

    public function deleteWhere(array $where): void
    {
        parent::deleteWhere($where);
        $this->flushCache();
    }

    public function deleteWhereIn(string $column, array $values): void
    {
        parent::deleteWhereIn($column, $values);
        $this->flushCache();
    }

    public function deleteWhereNotIn(string $column, array $values): void
    {
        parent::deleteWhereNotIn($column, $values);
        $this->flushCache();
    }

    protected function rememberRead(string $method, array $args, Closure $query): mixed
    {
        $this->applyFilters();
        $this->applyScope();

        $key = $this->getCacheKey($method, $args);
        $minutes = $this->getCacheMinutes();

        try {
            return $this->repositoryCache()->remember(
                $this->model(),
                $key,
                $minutes,
                fn () => $this->present($query())
            );
        } finally {
            $this->resetModel();
            $this->resetScope();
            $this->skipCache = false;
        }
    }

    protected function shouldCache(string $method): bool
    {
        if ($this->skipCache || ! $this->repositoryCache()->isEnabled()) {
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

    protected function repositoryCache(): RepositoryCache
    {
        return new RepositoryCache();
    }

    protected function extractQuerySignature(): array
    {
        $eagerLoads = [];

        foreach ($this->model->getEagerLoads() as $relation => $constraint) {
            $eagerLoads[$relation] = $this->describeClosure($constraint);
        }

        return [
            'sql' => $this->model->toSql(),
            'bindings' => $this->normalizeValue($this->model->getBindings()),
            'eagerLoads' => $eagerLoads,
        ];
    }

    protected function extractTransformerSignature(): array
    {
        return [
            'skip' => $this->skipTransformer,
            'transformer' => $this->transformer !== null ? $this->transformer::class : null,
            'includes' => $this->includes,
        ];
    }

    protected function describeClosure(Closure $closure): array
    {
        $reflection = new ReflectionFunction($closure);

        return [
            'file' => $reflection->getFileName(),
            'start' => $reflection->getStartLine(),
            'end' => $reflection->getEndLine(),
            'uses' => $this->normalizeValue($reflection->getStaticVariables()),
        ];
    }

    protected function normalizeValue(mixed $value): mixed
    {
        if ($value instanceof Closure) {
            return $this->describeClosure($value);
        }

        if (is_array($value)) {
            $normalized = [];

            foreach ($value as $key => $item) {
                $normalized[$key] = $this->normalizeValue($item);
            }

            return $normalized;
        }

        if (is_object($value)) {
            try {
                serialize($value);

                return $value;
            } catch (Throwable) {
                return $value::class . '#' . spl_object_id($value);
            }
        }

        return $value;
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
