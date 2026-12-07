<?php

namespace JoBins\LaravelRepository\Cache;

use BackedEnum;
use Closure;
use DateTimeInterface;
use Illuminate\Contracts\Database\Eloquent\Builder as BuilderContract;
use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Str;
use JoBins\LaravelRepository\Exceptions\UnkeyableValueException;
use SplObjectStorage;
use Throwable;
use UnitEnum;

class CacheKey
{
    protected QueryBuilder $query;

    protected ?Model $model = null;

    /**
     * @var array<string, Closure>
     */
    protected array $eagerLoads = [];

    protected string $prefix;

    protected ?string $unkeyableMarker = null;

    protected bool $hasUnkeyableValue = false;

    public function __construct(
        BuilderContract $builder,
        protected string $modelClass,
        protected string $repositoryClass,
        ?string $prefix = null,
    ) {
        $this->prefix = $prefix ?? (string) config('repository.cache.prefix', 'laravel-repository');

        if ($builder instanceof Relation) {
            $eloquentBuilder = (clone $builder->getQuery())->applyScopes();
        } else {
            /** @var EloquentBuilder $builder */
            $eloquentBuilder = (clone $builder)->applyScopes();
        }

        $this->query = $eloquentBuilder->getQuery();
        $this->model = $eloquentBuilder->getModel();
        $this->eagerLoads = $eloquentBuilder->getEagerLoads();
    }

    public function make(
        array $columns = ['*'],
        ?string $idColumn = null,
        string $keyDifferentiator = ''
    ): string {
        $this->hasUnkeyableValue = false;

        $key = $this->getCachePrefix();
        $key .= $this->getTableSlug();
        $key .= $this->getModelSlug();
        $key .= $this->getIdColumn($idColumn ?? '');
        $key .= $this->getQueryColumns($columns);
        $key .= $this->getDistinctClause();
        $key .= $this->getJoinClauses();
        $key .= $this->getWhereClauses();
        $key .= $this->getGroupByClauses();
        $key .= $this->getHavingClauses();
        $key .= $this->getWithModels();
        $key .= $this->getOrderByClauses();
        $key .= $this->getOffsetClause();
        $key .= $this->getLimitClause();
        $key .= $this->getUnionClauses();
        $key .= $this->getBindingsSlug();
        $key .= $this->getDeferredCallbacksSlug();
        $key .= $this->getUnkeyedQueryPropertiesSlug();
        $key .= $keyDifferentiator;

        if ($this->hasUnkeyableSegment($key)) {
            throw new UnkeyableValueException('Unable to build deterministic cache key for query.');
        }

        return $key;
    }

    /**
     * @return array<int, string>
     */
    public function getInvolvedModels(): array
    {
        $models = [$this->modelClass];

        if ($this->model === null) {
            return $models;
        }

        foreach (array_keys($this->eagerLoads) as $relationPath) {
            $current = $this->model;

            foreach (explode('.', $relationPath) as $segment) {
                if (! method_exists($current, $segment)) {
                    break;
                }

                try {
                    $relation = Relation::noConstraints(
                        static fn () => $current->newInstance()->{$segment}()
                    );
                } catch (Throwable) {
                    break;
                }

                if (! $relation instanceof Relation || $relation instanceof MorphTo) {
                    break;
                }

                $related = $relation->getRelated();
                $models[] = $related::class;
                $current = $related;
            }
        }

        return array_values(array_unique($models));
    }

    /**
     * @return array<int, string>
     */
    public function getInvolvedTables(): array
    {
        $tables = [];

        if ($this->model !== null) {
            $tables[] = $this->model->getTable();
        }

        $tables = array_merge($tables, $this->extractTablesFromQuery($this->query));

        foreach ($this->getInvolvedModels() as $modelClass) {
            if ($modelClass === $this->modelClass && $this->model !== null) {
                continue;
            }

            if (is_subclass_of($modelClass, Model::class)) {
                $tables[] = (new $modelClass())->getTable();
            }
        }

        return array_values(array_unique(array_filter($tables)));
    }

    public function normalizeForKey(mixed $value): mixed
    {
        $this->hasUnkeyableValue = false;
        $normalized = $this->normalizeValue($value);

        if ($this->hasUnkeyableValue) {
            throw new UnkeyableValueException('Unable to build deterministic cache key for value.');
        }

        return $normalized;
    }

    protected function getCachePrefix(): string
    {
        return sprintf('%s:', $this->prefix);
    }

    protected function getTableSlug(): string
    {
        $connection = $this->model?->getConnectionName() ?? 'default';
        $table = $this->model?->getTable() ?? (is_string($this->query->from) ? $this->query->from : 'unknown');

        return sprintf('%s:%s:', $connection, Str::slug($table));
    }

    protected function getModelSlug(): string
    {
        return sprintf('%s:%s', Str::slug($this->repositoryClass), Str::slug($this->modelClass));
    }

    protected function getIdColumn(string $idColumn): string
    {
        return $idColumn !== '' ? ":{$idColumn}" : '';
    }

    protected function getQueryColumns(array $columns): string
    {
        $resolved = $this->query->columns ?: $columns;

        if ($resolved === ['*'] || $resolved === []) {
            return '';
        }

        return '-columns:' . $this->encodeSegment($resolved);
    }

    protected function getDistinctClause(): string
    {
        if (! $this->query->distinct) {
            return '';
        }

        return '-distinct:' . $this->encodeSegment($this->query->distinct);
    }

    protected function getJoinClauses(): string
    {
        if (empty($this->query->joins)) {
            return '';
        }

        $joins = [];

        foreach ($this->query->joins as $join) {
            $joins[] = [
                'type' => $join->type,
                'table' => $this->normalizeValue($join->table),
                'wheres' => $this->normalizeValue($join->wheres),
            ];
        }

        return '-joins:' . $this->encodeSegment($joins);
    }

    protected function getWhereClauses(): string
    {
        if (empty($this->query->wheres)) {
            return '';
        }

        return '-wheres:' . $this->encodeSegment($this->query->wheres);
    }

    protected function getGroupByClauses(): string
    {
        if (empty($this->query->groups)) {
            return '';
        }

        return '-groups:' . $this->encodeSegment($this->query->groups);
    }

    protected function getHavingClauses(): string
    {
        if (empty($this->query->havings)) {
            return '';
        }

        return '-havings:' . $this->encodeSegment($this->query->havings);
    }

    protected function getWithModels(): string
    {
        if ($this->eagerLoads === []) {
            return '';
        }

        if ($this->model === null) {
            return $this->markUnkeyable();
        }

        $with = $this->describeEagerLoads($this->model, $this->eagerLoads);

        if ($this->hasUnkeyableValue) {
            return $this->markUnkeyable();
        }

        return '-with:' . $this->encodeSegment($with);
    }

    /**
     * @param array<string, Closure> $eagerLoads
     * @return array<string, mixed>
     */
    protected function describeEagerLoads(Model $rootModel, array $eagerLoads): array
    {
        $described = [];

        foreach ($eagerLoads as $relationPath => $constraint) {
            $baseline = $this->resolveRelation($rootModel, $relationPath);
            $constrained = $this->resolveRelation($rootModel, $relationPath);

            if ($baseline === null || $constrained === null) {
                $this->markUnkeyable();

                return [];
            }

            $described[$relationPath] = $this->describeRelationConstraint($baseline, $constrained, $constraint);

            if ($this->hasUnkeyableValue) {
                return [];
            }
        }

        return $described;
    }

    protected function resolveRelation(Model $rootModel, string $relationPath): ?Relation
    {
        $current = $rootModel;
        $relation = null;

        foreach (explode('.', $relationPath) as $segment) {
            if ($segment === '') {
                return null;
            }

            try {
                $resolved = Relation::noConstraints(
                    static fn () => $current->newInstance()->{$segment}()
                );
            } catch (Throwable) {
                return null;
            }

            if (! $resolved instanceof Relation || $resolved instanceof MorphTo) {
                return null;
            }

            $relation = $resolved;
            $current = $resolved->getRelated();
        }

        return $relation;
    }

    /**
     * @return array<string, mixed>
     */
    protected function describeRelationConstraint(
        Relation $baseline,
        Relation $constrained,
        Closure $constraint
    ): array {
        try {
            $beforeState = $this->extractRelationState($baseline);

            $constraint($constrained);

            $afterState = $this->extractRelationState($constrained);
            $stateDiff = $this->diffRelationState($beforeState, $afterState);

            $query = (clone $constrained->getQuery())->applyScopes();
            $baseQuery = clone $query->getQuery();

            if (! empty($baseQuery->beforeQueryCallbacks)) {
                $baseQuery->applyBeforeQueryCallbacks();
            }

            $described = [
                'sql' => $baseQuery->toSql(),
                'bindings' => $this->normalizeValue($baseQuery->getBindings()),
            ];

            if ($stateDiff !== []) {
                $described['relationState'] = $stateDiff;
            }

            $nestedEagerLoads = $query->getEagerLoads();

            if ($nestedEagerLoads !== []) {
                $described['with'] = $this->describeEagerLoads($query->getModel(), $nestedEagerLoads);
            }

            return $described;
        } catch (Throwable) {
            $this->markUnkeyable();

            return [];
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function extractRelationState(Relation $relation): array
    {
        $state = [];

        foreach (get_mangled_object_vars($relation) as $mangledName => $value) {
            $name = str_contains($mangledName, "\0")
                ? substr($mangledName, strrpos($mangledName, "\0") + 1)
                : $mangledName;

            if (in_array($name, ['query', 'parent', 'related', 'child', 'farParent', 'throughParent'], true)) {
                continue;
            }

            if ($value instanceof EloquentBuilder || $value instanceof QueryBuilder || $value instanceof Model) {
                continue;
            }

            $state[$name] = $value;
        }

        return $state;
    }

    /**
     * @param array<string, mixed> $before
     * @param array<string, mixed> $after
     * @return array<string, mixed>
     */
    protected function diffRelationState(array $before, array $after): array
    {
        $diff = [];

        foreach (array_unique(array_merge(array_keys($before), array_keys($after))) as $key) {
            if (! array_key_exists($key, $before) || ! array_key_exists($key, $after) || $before[$key] !== $after[$key]) {
                $diff[$key] = $this->normalizeValue($after[$key] ?? null);
            }
        }

        return $diff;
    }

    protected function getOrderByClauses(): string
    {
        if (empty($this->query->orders)) {
            return '';
        }

        return '-orders:' . $this->encodeSegment($this->query->orders);
    }

    protected function getOffsetClause(): string
    {
        if ($this->query->offset === null) {
            return '';
        }

        return '-offset:' . $this->query->offset;
    }

    protected function getLimitClause(): string
    {
        if ($this->query->limit === null) {
            return '';
        }

        return '-limit:' . $this->query->limit;
    }

    protected function getUnionClauses(): string
    {
        if (empty($this->query->unions)) {
            return '';
        }

        $unions = [];

        foreach ($this->query->unions as $union) {
            $query = $union['query'] ?? null;
            $unions[] = [
                'all' => $union['all'] ?? false,
                'sql' => $query instanceof QueryBuilder || $query instanceof EloquentBuilder ? $query->toSql() : '',
                'bindings' => $query instanceof QueryBuilder || $query instanceof EloquentBuilder ? $query->getBindings() : [],
            ];
        }

        return '-unions:' . $this->encodeSegment($unions);
    }

    protected function getBindingsSlug(): string
    {
        $bindings = $this->query->getBindings();

        if ($bindings === []) {
            return '';
        }

        return '-bindings:' . $this->encodeSegment($bindings);
    }

    protected function getDeferredCallbacksSlug(): string
    {
        if (empty($this->query->beforeQueryCallbacks)) {
            return '';
        }

        try {
            $cloned = clone $this->query;
            $cloned->applyBeforeQueryCallbacks();

            return '-beforeQuery:' . $this->encodeSegment([
                'sql' => $cloned->toSql(),
                'bindings' => $cloned->getBindings(),
            ]);
        } catch (Throwable) {
            return $this->markUnkeyable();
        }
    }

    protected function getUnkeyedQueryPropertiesSlug(): string
    {
        $extra = [
            'sql' => $this->query->toSql(),
            'unionLimit' => $this->query->unionLimit,
            'unionOffset' => $this->query->unionOffset,
            'unionOrders' => $this->query->unionOrders,
            'lock' => $this->query->lock,
            'aggregate' => $this->query->aggregate,
        ];

        return '-sql:' . $this->encodeSegment($extra);
    }

    protected function markUnkeyable(): string
    {
        $this->hasUnkeyableValue = true;

        return $this->unkeyableMarker ??= '__unkeyable_' . bin2hex(random_bytes(12)) . '__';
    }

    protected function hasUnkeyableSegment(string $key): bool
    {
        return $this->hasUnkeyableValue
            || ($this->unkeyableMarker !== null && str_contains($key, $this->unkeyableMarker));
    }

    protected function encodeSegment(mixed $value): string
    {
        $normalized = $this->normalizeValue($value);

        if ($this->hasUnkeyableValue) {
            return $this->markUnkeyable();
        }

        try {
            return sha1(serialize($normalized));
        } catch (Throwable) {
            return $this->markUnkeyable();
        }
    }

    protected function normalizeValue(mixed $value): mixed
    {
        if ($value instanceof Expression) {
            return 'expr:' . $value->getValue($this->query->getGrammar());
        }

        if ($value instanceof DateTimeInterface) {
            return 'date:' . $value->format('Y-m-d H:i:s.u e');
        }

        if ($value instanceof BackedEnum) {
            return 'enum:' . $value::class . ':' . $value->value;
        }

        if ($value instanceof UnitEnum) {
            return 'enum:' . $value::class . ':' . $value->name;
        }

        if ($value instanceof Closure) {
            return $this->markUnkeyable();
        }

        if ($value instanceof QueryBuilder || $value instanceof EloquentBuilder) {
            return [
                'sql' => $value->toSql(),
                'bindings' => $this->normalizeValue($value->getBindings()),
            ];
        }

        if (is_array($value)) {
            $normalized = [];

            foreach ($value as $k => $v) {
                $normalized[$k] = $this->normalizeValue($v);
            }

            return $normalized;
        }

        if (is_resource($value)) {
            return $this->markUnkeyable();
        }

        if (is_object($value)) {
            if ($this->holdsResource($value, new SplObjectStorage())) {
                return $this->markUnkeyable();
            }

            try {
                serialize($value);

                return $value;
            } catch (Throwable) {
                return $this->markUnkeyable();
            }
        }

        return $value;
    }

    protected function holdsResource(mixed $value, SplObjectStorage $seen): bool
    {
        if (is_resource($value)) {
            return true;
        }

        if (is_array($value)) {
            foreach ($value as $item) {
                if ($this->holdsResource($item, $seen)) {
                    return true;
                }
            }

            return false;
        }

        if (is_object($value)) {
            if ($seen->offsetExists($value)) {
                return false;
            }

            $seen->offsetSet($value);

            foreach (get_mangled_object_vars($value) as $property) {
                if ($this->holdsResource($property, $seen)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    protected function extractTablesFromQuery(QueryBuilder $query): array
    {
        $tables = [];

        if (is_string($query->from) && $query->from !== '') {
            $tables[] = $this->stripTableAlias($query->from);
        } elseif ($query->from instanceof Expression) {
            $tables = array_merge($tables, $this->extractTablesFromExpression($query->from));
        }

        foreach ($query->joins ?? [] as $join) {
            if (! $join instanceof JoinClause) {
                continue;
            }

            if (is_string($join->table) && $join->table !== '') {
                $tables[] = $this->stripTableAlias($join->table);
            } elseif ($join->table instanceof Expression) {
                $tables = array_merge($tables, $this->extractTablesFromExpression($join->table));
            }

            $tables = array_merge($tables, $this->extractTablesFromWheres($join->wheres));
        }

        foreach ($query->columns ?? [] as $column) {
            if ($column instanceof Expression) {
                $tables = array_merge($tables, $this->extractTablesFromExpression($column));
            }
        }

        $tables = array_merge($tables, $this->extractTablesFromWheres($query->wheres));

        foreach ($query->unions ?? [] as $union) {
            $unionQuery = $union['query'] ?? null;

            if ($unionQuery instanceof EloquentBuilder) {
                $tables = array_merge($tables, $this->extractTablesFromQuery($unionQuery->getQuery()));
            } elseif ($unionQuery instanceof QueryBuilder) {
                $tables = array_merge($tables, $this->extractTablesFromQuery($unionQuery));
            }
        }

        return $tables;
    }

    /**
     * @return array<int, string>
     */
    protected function extractTablesFromWheres(array $wheres): array
    {
        $tables = [];

        foreach ($wheres as $where) {
            if (! is_array($where)) {
                continue;
            }

            $nested = $where['query'] ?? null;

            if ($nested instanceof EloquentBuilder) {
                $tables = array_merge($tables, $this->extractTablesFromQuery($nested->getQuery()));
            } elseif ($nested instanceof QueryBuilder) {
                $tables = array_merge($tables, $this->extractTablesFromQuery($nested));
            }

            if (($where['column'] ?? null) instanceof Expression) {
                $tables = array_merge($tables, $this->extractTablesFromExpression($where['column']));
            }

            if (($where['sql'] ?? null) instanceof Expression) {
                $tables = array_merge($tables, $this->extractTablesFromExpression($where['sql']));
            }
        }

        return $tables;
    }

    /**
     * @return array<int, string>
     */
    protected function extractTablesFromExpression(Expression $expression): array
    {
        $raw = trim((string) $expression->getValue($this->query->getGrammar()));

        if ($raw === '') {
            return [];
        }

        $tables = [];

        if (preg_match_all('/\b(?:from|join)\s+[`"\[]?([a-zA-Z0-9_.]+)[`"\]]?/i', $raw, $matches)) {
            foreach ($matches[1] as $match) {
                $tables[] = $this->stripTableAlias($match);
            }
        }

        if ($tables === [] && ! str_contains($raw, '(') && ! str_contains($raw, ')')) {
            $tables[] = $this->stripTableAlias($raw);
        }

        return $tables;
    }

    protected function stripTableAlias(string $table): string
    {
        $parts = preg_split('/\s+/', trim($table));
        $name = trim($parts[0] ?? $table, '`"[]');

        if (str_contains($name, '.')) {
            $segments = explode('.', $name);
            $name = trim(end($segments), '`"[]');
        }

        return $name;
    }
}
