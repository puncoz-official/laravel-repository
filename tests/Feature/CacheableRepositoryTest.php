<?php

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Events\KeyForgotten;
use Illuminate\Cache\Events\KeyWritten;
use Illuminate\Cache\TaggedCache;
use Illuminate\Cache\TagSet;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use JoBins\LaravelRepository\Cache\RepositoryCache;
use JoBins\LaravelRepository\Contracts\CacheableInterface;
use JoBins\LaravelRepository\LaravelRepository;
use JoBins\LaravelRepository\Tests\Fixtures\Filters\PostListFilter;
use JoBins\LaravelRepository\Tests\Fixtures\Filters\PublishedFilter;
use JoBins\LaravelRepository\Tests\Fixtures\Models\Comment;
use JoBins\LaravelRepository\Tests\Fixtures\Models\Post;
use JoBins\LaravelRepository\Tests\Fixtures\Repositories\CacheableCommentRepository;
use JoBins\LaravelRepository\Tests\Fixtures\Repositories\CacheablePostRepository;
use JoBins\LaravelRepository\Tests\Fixtures\Repositories\PostRepository;
use JoBins\LaravelRepository\Tests\Fixtures\Transformers\PostTransformer;
use JoBins\LaravelRepository\Traits\CacheableRepository;
use League\Fractal\TransformerAbstract;

beforeEach(function () {
    $this->createBlogSchema();

    config()->set('cache.default', 'array');
    config()->set('repository.cache.enabled', true);
    config()->set('repository.cache.minutes', 60);
    config()->set('repository.cache.store', null);
    config()->set('repository.cache.prefix', 'laravel-repository');

    Cache::store('array')->flush();

    $this->first = Post::create(['title' => 'first', 'status' => 'published', 'views' => 10]);
    $this->second = Post::create(['title' => 'second', 'status' => 'draft', 'views' => 20]);
    $this->third = Post::create(['title' => 'third', 'status' => 'published', 'views' => 30]);

    $this->repository = $this->app->make(CacheablePostRepository::class);
    $this->fileCachePath = null;
});

afterEach(function () {
    Paginator::currentPageResolver(fn () => 1);
    Paginator::currentPathResolver(fn () => '/');
    Carbon::setTestNow();

    if ($this->fileCachePath !== null) {
        (new Filesystem())->deleteDirectory($this->fileCachePath);
        $this->fileCachePath = null;
    }
});

function countQueries(callable $callback): array
{
    $queries = 0;

    DB::listen(function () use (&$queries) {
        $queries++;
    });

    $result = $callback();

    return [$result, $queries];
}

function configureFileCacheStore(object $test): string
{
    $path = sys_get_temp_dir() . '/laravel-repository-cache-' . bin2hex(random_bytes(6));
    mkdir($path, 0755, true);
    $test->fileCachePath = $path;

    config()->set('cache.stores.file_test', [
        'driver' => 'file',
        'path' => $path,
    ]);
    config()->set('repository.cache.store', 'file_test');

    return $path;
}

it('caches all read methods on the second identical call with zero database queries', function (string $method, callable $invoke) {
    [$firstResult, $firstQueries] = countQueries(fn () => $invoke($this->repository, $this->first->id));
    [$secondResult, $secondQueries] = countQueries(fn () => $invoke($this->repository, $this->first->id));

    expect($firstQueries)->toBeGreaterThan(0)
        ->and($secondQueries)->toBe(0)
        ->and($secondResult)->toEqual($firstResult);
})->with([
    'all' => ['all', fn ($repo) => $repo->all()],
    'paginate' => ['paginate', fn ($repo) => $repo->paginate(2)],
    'find' => ['find', fn ($repo, $firstId) => $repo->find($firstId)],
    'findByField' => ['findByField', fn ($repo) => $repo->findByField('title', 'second')],
    'getByField' => ['getByField', fn ($repo) => $repo->getByField('status', 'published')],
    'getWhere' => ['getWhere', fn ($repo) => $repo->getWhere(['status' => 'published'])],
    'getWhereIn' => ['getWhereIn', fn ($repo) => $repo->getWhereIn('status', ['published'])],
    'getWhereNotIn' => ['getWhereNotIn', fn ($repo) => $repo->getWhereNotIn('status', ['draft'])],
    'getWhereBetween' => ['getWhereBetween', fn ($repo) => $repo->getWhereBetween('views', [10, 25])],
]);

it('does not collide cache keys across different arguments, filters, scopes, ordering, eager loads, pages, or transformers', function () {
    Comment::create(['post_id' => $this->first->id, 'body' => 'hello']);

    $idOnly = $this->repository->all(['id']);
    $allCols = $this->repository->all(['*']);
    expect($idOnly->first()->title)->toBeNull()
        ->and($allCols->first()->title)->toBe('first');

    $asc = $this->repository->orderBy('views', 'asc')->all();
    $desc = $this->repository->orderBy('views', 'desc')->all();
    expect($asc->pluck('title')->all())->toBe(['first', 'second', 'third'])
        ->and($desc->pluck('title')->all())->toBe(['third', 'second', 'first']);

    $withoutComments = $this->repository->all();
    $withComments = $this->repository->with('comments')->all();
    expect($withoutComments->first()->relationLoaded('comments'))->toBeFalse()
        ->and($withComments->first()->relationLoaded('comments'))->toBeTrue();

    $published = $this->repository->filter(new PublishedFilter())->all();
    $filtered = $this->repository->resetFilters()->filter(new PostListFilter(['title' => 'sec']))->all();
    $skipped = $this->repository->skipFilters()->all();
    $this->repository->skipFilters(false)->resetFilters();
    expect($published->pluck('title')->all())->toBe(['first', 'third'])
        ->and($filtered->pluck('title')->all())->toBe(['second'])
        ->and($skipped->pluck('title')->all())->toBe(['first', 'second', 'third']);

    $highViews = $this->repository->scopeQuery(fn (Builder $q) => $q->where('views', '>', 15))->all();
    $lowViews = $this->repository->scopeQuery(fn (Builder $q) => $q->where('views', '<', 15))->all();
    expect($highViews->pluck('title')->all())->toBe(['second', 'third'])
        ->and($lowViews->pluck('title')->all())->toBe(['first']);

    Paginator::currentPageResolver(fn () => 1);
    $page1 = $this->repository->paginate(2);
    Paginator::currentPageResolver(fn () => 2);
    $page2 = $this->repository->paginate(2);
    expect($page1->pluck('title')->all())->toBe(['first', 'second'])
        ->and($page2->pluck('title')->all())->toBe(['third']);

    [, $page2RepeatQueries] = countQueries(fn () => $this->repository->paginate(2));
    expect($page2RepeatQueries)->toBe(0);

    $raw = $this->repository->find($this->first->id);
    $transformed = $this->repository->setTransformer(new PostTransformer())->find($this->first->id);
    $withIncludes = $this->repository->setIncludes('comments')->find($this->first->id);
    expect($raw)->toBeInstanceOf(Post::class)
        ->and($transformed)->toBe(['id' => $this->first->id, 'title' => 'FIRST'])
        ->and($withIncludes)->toHaveKey('comments');
});

it('differentiates soft deleted scopes in the cache key', function () {
    $this->first->delete();

    $active = $this->repository->all();
    $withTrashed = $this->repository->withTrashed()->all();
    $onlyTrashed = $this->repository->onlyTrashed()->all();

    expect($active->pluck('title')->all())->toBe(['second', 'third'])
        ->and($withTrashed->pluck('title')->all())->toBe(['first', 'second', 'third'])
        ->and($onlyTrashed->pluck('title')->all())->toBe(['first']);
});

it('supports scopeQuery returning a relation when cached', function () {
    $this->first->comments()->create(['body' => 'on first']);
    $this->second->comments()->create(['body' => 'on second']);

    $commentRepo = $this->app->make(CacheableCommentRepository::class);

    [$firstComments, $firstQueries] = countQueries(
        fn () => $commentRepo->scopeQuery(fn () => $this->first->comments())->all()
    );
    [$cachedFirstComments, $secondQueries] = countQueries(
        fn () => $commentRepo->scopeQuery(fn () => $this->first->comments())->all()
    );
    $secondComments = $commentRepo->scopeQuery(fn () => $this->second->comments())->all();

    expect($firstQueries)->toBeGreaterThan(0)
        ->and($secondQueries)->toBe(0)
        ->and($firstComments->pluck('body')->all())->toBe(['on first'])
        ->and($cachedFirstComments->pluck('body')->all())->toBe(['on first'])
        ->and($secondComments->pluck('body')->all())->toBe(['on second']);
});

it('restricts caching to methods listed in $cacheOnly', function () {
    $repo = new class ($this->app) extends LaravelRepository implements CacheableInterface {
        use CacheableRepository;

        protected $cacheOnly = ['all'];

        public function model(): string
        {
            return Post::class;
        }
    };

    $repo->all();
    [, $allSecondQueries] = countQueries(fn () => $repo->all());

    $repo->find($this->first->id);
    [, $findSecondQueries] = countQueries(fn () => $repo->find($this->first->id));

    expect($allSecondQueries)->toBe(0)
        ->and($findSecondQueries)->toBeGreaterThan(0);
});

it('excludes methods listed in $cacheExcept from caching', function () {
    $repo = new class ($this->app) extends LaravelRepository implements CacheableInterface {
        use CacheableRepository;

        protected $cacheExcept = ['find'];

        public function model(): string
        {
            return Post::class;
        }
    };

    $repo->all();
    [, $allSecondQueries] = countQueries(fn () => $repo->all());

    $repo->find($this->first->id);
    [, $findSecondQueries] = countQueries(fn () => $repo->find($this->first->id));

    expect($allSecondQueries)->toBe(0)
        ->and($findSecondQueries)->toBeGreaterThan(0);
});

it('gives $cacheOnly precedence when both $cacheOnly and $cacheExcept are set', function () {
    $repo = new class ($this->app) extends LaravelRepository implements CacheableInterface {
        use CacheableRepository;

        protected $cacheOnly = ['find'];
        protected $cacheExcept = ['find', 'all'];

        public function model(): string
        {
            return Post::class;
        }
    };

    $repo->find($this->first->id);
    [, $findSecondQueries] = countQueries(fn () => $repo->find($this->first->id));

    $repo->all();
    [, $allSecondQueries] = countQueries(fn () => $repo->all());

    expect($findSecondQueries)->toBe(0)
        ->and($allSecondQueries)->toBeGreaterThan(0);
});

it('uses per-repository $cacheMinutes overriding the config default and expires after TTL', function () {
    $repo = new class ($this->app) extends LaravelRepository implements CacheableInterface {
        use CacheableRepository;

        protected $cacheMinutes = 90;

        public function model(): string
        {
            return Post::class;
        }
    };

    expect($this->repository->getCacheMinutes())->toBe(60)
        ->and($repo->getCacheMinutes())->toBe(90);

    Carbon::setTestNow(Carbon::parse('2026-01-01 00:00:00'));

    $repo->all();

    Carbon::setTestNow(Carbon::parse('2026-01-01 01:29:00'));
    [, $beforeExpiryQueries] = countQueries(fn () => $repo->all());
    expect($beforeExpiryQueries)->toBe(0);

    Carbon::setTestNow(Carbon::parse('2026-01-01 01:31:00'));
    [, $afterExpiryQueries] = countQueries(fn () => $repo->all());
    expect($afterExpiryQueries)->toBeGreaterThan(0);
});

it('invalidates cache on repository write methods', function (string $operation, callable $mutate, callable $assertFresh) {
    $this->repository->all();
    [, $cachedQueries] = countQueries(fn () => $this->repository->all());
    expect($cachedQueries)->toBe(0);

    $mutate($this->repository, $this->first->id);

    [$fresh, $afterWriteQueries] = countQueries(fn () => $this->repository->all());
    expect($afterWriteQueries)->toBeGreaterThan(0);
    $assertFresh($fresh);
})->with([
    'create' => [
        'create',
        fn ($repo) => $repo->create(['title' => 'fourth', 'status' => 'draft', 'views' => 40]),
        fn ($fresh) => expect($fresh->pluck('title')->all())->toContain('fourth'),
    ],
    'update' => [
        'update',
        fn ($repo, $firstId) => $repo->update(['title' => 'updated-first'], $firstId),
        fn ($fresh) => expect($fresh->pluck('title')->all())->toContain('updated-first'),
    ],
    'updateOrCreate' => [
        'updateOrCreate',
        fn ($repo) => $repo->updateOrCreate(['title' => 'fifth'], ['status' => 'published', 'views' => 50]),
        fn ($fresh) => expect($fresh->pluck('title')->all())->toContain('fifth'),
    ],
    'delete' => [
        'delete',
        fn ($repo, $firstId) => $repo->delete($firstId),
        fn ($fresh) => expect($fresh->pluck('title')->all())->not->toContain('first'),
    ],
    'deleteWhere' => [
        'deleteWhere',
        fn ($repo) => $repo->deleteWhere(['status' => 'draft']),
        fn ($fresh) => expect($fresh->pluck('title')->all())->not->toContain('second'),
    ],
    'deleteWhereIn' => [
        'deleteWhereIn',
        fn ($repo) => $repo->deleteWhereIn('title', ['first', 'second']),
        fn ($fresh) => expect($fresh->pluck('title')->all())->toBe(['third']),
    ],
    'deleteWhereNotIn' => [
        'deleteWhereNotIn',
        fn ($repo) => $repo->deleteWhereNotIn('title', ['third']),
        fn ($fresh) => expect($fresh->pluck('title')->all())->toBe(['third']),
    ],
]);

it('invalidates cache on direct Eloquent model events without touching other models', function () {
    $commentRepo = $this->app->make(CacheableCommentRepository::class);
    Comment::create(['post_id' => $this->first->id, 'body' => 'initial']);

    $this->repository->all();
    $commentRepo->all();

    Post::create(['title' => 'external', 'status' => 'published', 'views' => 5]);

    [$postsAfterCreate, $postQueries] = countQueries(fn () => $this->repository->all());
    [, $commentQueries] = countQueries(fn () => $commentRepo->all());
    expect($postQueries)->toBeGreaterThan(0)
        ->and($postsAfterCreate->pluck('title')->all())->toContain('external')
        ->and($commentQueries)->toBe(0);

    $this->first->update(['title' => 'edited-directly']);
    [$postsAfterUpdate, $updateQueries] = countQueries(fn () => $this->repository->all());
    expect($updateQueries)->toBeGreaterThan(0)
        ->and($postsAfterUpdate->pluck('title')->all())->toContain('edited-directly');

    $this->first->delete();
    [$postsAfterDelete, $deleteQueries] = countQueries(fn () => $this->repository->all());
    expect($deleteQueries)->toBeGreaterThan(0)
        ->and($postsAfterDelete->pluck('title')->all())->not->toContain('edited-directly');

    $this->first->restore();
    [$postsAfterRestore, $restoreQueries] = countQueries(fn () => $this->repository->all());
    expect($restoreQueries)->toBeGreaterThan(0)
        ->and($postsAfterRestore->pluck('title')->all())->toContain('edited-directly');
});

it('bypasses cache for a single call when skipCache() is used', function () {
    $this->repository->all();

    [, $skippedQueries] = countQueries(fn () => $this->repository->skipCache()->all());
    [, $subsequentQueries] = countQueries(fn () => $this->repository->all());

    expect($skippedQueries)->toBeGreaterThan(0)
        ->and($subsequentQueries)->toBe(0);
});

it('disables caching globally when repository.cache.enabled is false', function () {
    config()->set('repository.cache.enabled', false);

    $this->repository->all();
    [, $secondQueries] = countQueries(fn () => $this->repository->all());

    expect($secondQueries)->toBeGreaterThan(0);
});

it('manually flushes the repository cache via flushCache()', function () {
    $this->repository->all();
    [, $cachedQueries] = countQueries(fn () => $this->repository->all());
    expect($cachedQueries)->toBe(0);

    expect($this->repository->flushCache())->toBeTrue();

    [, $afterFlushQueries] = countQueries(fn () => $this->repository->all());
    expect($afterFlushQueries)->toBeGreaterThan(0);
});

it('works with non-taggable cache stores such as the file driver using version-key fallback', function () {
    configureFileCacheStore($this);

    $commentRepo = $this->app->make(CacheableCommentRepository::class);
    Comment::create(['post_id' => $this->first->id, 'body' => 'kept']);

    [$initial, $firstQueries] = countQueries(fn () => $this->repository->all());
    [$cached, $secondQueries] = countQueries(fn () => $this->repository->all());
    $commentRepo->all();

    expect($firstQueries)->toBeGreaterThan(0)
        ->and($secondQueries)->toBe(0)
        ->and($cached->pluck('title')->all())->toBe($initial->pluck('title')->all());

    $this->repository->paginate(2);
    [, $paginateCachedQueries] = countQueries(fn () => $this->repository->paginate(2));
    expect($paginateCachedQueries)->toBe(0);

    Post::create(['title' => 'file-store-new', 'status' => 'published', 'views' => 99]);

    [$afterModelCreate, $afterCreateQueries] = countQueries(fn () => $this->repository->all());
    [, $commentStillCachedQueries] = countQueries(fn () => $commentRepo->all());
    expect($afterCreateQueries)->toBeGreaterThan(0)
        ->and($afterModelCreate->pluck('title')->all())->toContain('file-store-new')
        ->and($commentStillCachedQueries)->toBe(0);

    $this->repository->deleteWhere(['title' => 'file-store-new']);
    [$afterBulkDelete, $afterBulkDeleteQueries] = countQueries(fn () => $this->repository->all());
    expect($afterBulkDeleteQueries)->toBeGreaterThan(0)
        ->and($afterBulkDelete->pluck('title')->all())->not->toContain('file-store-new');

    $this->repository->flushCache();
    [, $afterManualFlushQueries] = countQueries(fn () => $this->repository->all());
    expect($afterManualFlushQueries)->toBeGreaterThan(0);
});

it('leaves non-cacheable repositories completely unchanged', function () {
    $plainRepo = $this->app->make(PostRepository::class);

    expect($plainRepo)->not->toBeInstanceOf(CacheableInterface::class);

    $plainRepo->all();
    [, $secondQueries] = countQueries(fn () => $plainRepo->all());

    expect($secondQueries)->toBeGreaterThan(0);
});

it('isolates cache keys across different repositories sharing the same model while invalidating both on write', function () {
    $otherRepo = new class ($this->app) extends LaravelRepository implements CacheableInterface {
        use CacheableRepository;

        public function model(): string
        {
            return Post::class;
        }
    };

    expect($this->repository->getCacheKey('all', [['*']]))
        ->not->toBe($otherRepo->getCacheKey('all', [['*']]));

    $this->repository->all();
    $otherRepo->all();

    $otherRepo->create(['title' => 'shared-model-post', 'status' => 'published', 'views' => 5]);

    [$fresh, $queries] = countQueries(fn () => $this->repository->all());
    expect($queries)->toBeGreaterThan(0)
        ->and($fresh->pluck('title')->all())->toContain('shared-model-post');
});

it('respects the configured cache prefix and differentiates eager load closure constraints', function () {
    config()->set('repository.cache.prefix', 'custom-prefix');

    expect($this->repository->getCacheKey('all', [['*']]))->toStartWith('custom-prefix:');

    Comment::create(['post_id' => $this->first->id, 'body' => 'alpha']);
    Comment::create(['post_id' => $this->first->id, 'body' => 'beta']);

    $filterAlpha = fn ($q) => $q->where('body', 'alpha');
    $filterBeta = fn ($q) => $q->where('body', 'beta');

    $alphaPosts = $this->repository->with(['comments' => $filterAlpha])->find($this->first->id);
    $betaPosts = $this->repository->with(['comments' => $filterBeta])->find($this->first->id);

    expect($alphaPosts->comments->pluck('body')->all())->toBe(['alpha'])
        ->and($betaPosts->comments->pluck('body')->all())->toBe(['beta']);
});

it('invalidates cache on model forceDelete and does not cache exceptions', function () {
    $this->repository->all();

    $this->first->forceDelete();

    [$fresh, $queries] = countQueries(fn () => $this->repository->all());
    expect($queries)->toBeGreaterThan(0)
        ->and($fresh->pluck('title')->all())->not->toContain('first');

    expect(fn () => $this->repository->find(999999))->toThrow(ModelNotFoundException::class);

    [, $afterExceptionQueries] = countQueries(fn () => $this->repository->all());
    expect($afterExceptionQueries)->toBe(0);
});

it('auto-invalidates eager-loaded and joined queries when a related model changes on taggable stores', function () {
    $comment = Comment::create(['post_id' => $this->first->id, 'body' => 'initial']);

    $this->repository->all();
    $this->repository->with('comments')->find($this->first->id);
    $this->repository->scopeQuery(
        fn (Builder $q) => $q->join('comments', 'comments.post_id', '=', 'posts.id')->select('posts.*')
    )->all();

    [, $plainHit] = countQueries(fn () => $this->repository->all());
    [, $eagerHit] = countQueries(fn () => $this->repository->with('comments')->find($this->first->id));
    [, $joinHit] = countQueries(
        fn () => $this->repository->scopeQuery(
            fn (Builder $q) => $q->join('comments', 'comments.post_id', '=', 'posts.id')->select('posts.*')
        )->all()
    );
    expect($plainHit)->toBe(0)
        ->and($eagerHit)->toBe(0)
        ->and($joinHit)->toBe(0);

    $comment->update(['body' => 'updated-comment']);

    [, $plainAfterCommentUpdate] = countQueries(fn () => $this->repository->all());
    [$freshWithComments, $eagerAfterCommentUpdate] = countQueries(
        fn () => $this->repository->with('comments')->find($this->first->id)
    );
    [, $joinAfterCommentUpdate] = countQueries(
        fn () => $this->repository->scopeQuery(
            fn (Builder $q) => $q->join('comments', 'comments.post_id', '=', 'posts.id')->select('posts.*')
        )->all()
    );

    expect($plainAfterCommentUpdate)->toBe(0)
        ->and($eagerAfterCommentUpdate)->toBeGreaterThan(0)
        ->and($freshWithComments->comments->pluck('body')->all())->toBe(['updated-comment'])
        ->and($joinAfterCommentUpdate)->toBeGreaterThan(0);
});

it('auto-invalidates eager-loaded and joined queries when a related model changes on non-taggable file stores', function () {
    configureFileCacheStore($this);

    Comment::create(['post_id' => $this->first->id, 'body' => 'first-comment']);

    $this->repository->all();
    $this->repository->with('comments')->find($this->first->id);
    $this->repository->scopeQuery(
        fn (Builder $q) => $q->join(DB::raw('comments c'), 'c.post_id', '=', 'posts.id')->select('posts.*')
    )->all();

    [, $eagerHit] = countQueries(fn () => $this->repository->with('comments')->find($this->first->id));
    [, $joinHit] = countQueries(
        fn () => $this->repository->scopeQuery(
            fn (Builder $q) => $q->join(DB::raw('comments c'), 'c.post_id', '=', 'posts.id')->select('posts.*')
        )->all()
    );
    expect($eagerHit)->toBe(0)
        ->and($joinHit)->toBe(0);

    Comment::create(['post_id' => $this->second->id, 'body' => 'second-comment']);

    [, $plainStillCached] = countQueries(fn () => $this->repository->all());
    [$freshWithComments, $eagerInvalidated] = countQueries(
        fn () => $this->repository->with('comments')->find($this->first->id)
    );
    [$freshJoined, $joinInvalidated] = countQueries(
        fn () => $this->repository->scopeQuery(
            fn (Builder $q) => $q->join(DB::raw('comments c'), 'c.post_id', '=', 'posts.id')->select('posts.*')
        )->all()
    );

    expect($plainStillCached)->toBe(0)
        ->and($eagerInvalidated)->toBeGreaterThan(0)
        ->and($freshWithComments->comments->pluck('body')->all())->toBe(['first-comment'])
        ->and($joinInvalidated)->toBeGreaterThan(0)
        ->and($freshJoined->pluck('title')->all())->toBe(['first', 'second']);
});

it('bypasses cache inside a DB transaction and keeps cache clean on rollback', function () {
    $this->repository->all();

    DB::beginTransaction();

    try {
        $this->repository->create(['title' => 'uncommitted', 'status' => 'draft', 'views' => 1]);

        [$insideTx, $txReadQueries] = countQueries(fn () => $this->repository->all());
        expect($txReadQueries)->toBeGreaterThan(0)
            ->and($insideTx->pluck('title')->all())->toContain('uncommitted');
    } finally {
        DB::rollBack();
    }

    [$afterRollback, $afterRollbackQueries] = countQueries(fn () => $this->repository->all());
    expect($afterRollbackQueries)->toBe(0)
        ->and($afterRollback->pluck('title')->all())->not->toContain('uncommitted');
});

it('defers cache invalidation until DB transaction commit for repository writes and model events', function () {
    $this->repository->all();

    DB::transaction(function () {
        $this->repository->create(['title' => 'committed-via-repo', 'status' => 'published', 'views' => 50]);
    });

    [$afterRepoCommit, $afterRepoCommitQueries] = countQueries(fn () => $this->repository->all());
    expect($afterRepoCommitQueries)->toBeGreaterThan(0)
        ->and($afterRepoCommit->pluck('title')->all())->toContain('committed-via-repo');

    DB::transaction(function () {
        Post::create(['title' => 'committed-via-model', 'status' => 'published', 'views' => 60]);
    });

    [$afterModelCommit, $afterModelCommitQueries] = countQueries(fn () => $this->repository->all());
    expect($afterModelCommitQueries)->toBeGreaterThan(0)
        ->and($afterModelCommit->pluck('title')->all())->toContain('committed-via-model');
});

it('uses unique random version tokens and atomic add on non-taggable stores', function () {
    configureFileCacheStore($this);

    $cache = new RepositoryCache();

    $initialToken = $cache->currentVersion(Post::class);
    $cache->flushForModel(Post::class, 'posts');
    $secondToken = $cache->currentVersion(Post::class);
    $cache->flushForModel(Post::class, 'posts');
    $thirdToken = $cache->currentVersion(Post::class);

    expect($initialToken)->toBeString()
        ->and($secondToken)->not->toBe($initialToken)
        ->and($thirdToken)->not->toBe($secondToken)
        ->and($thirdToken)->not->toBe($initialToken);

    $versionKey = $cache->versionKeyForModel(Comment::class);
    $cache->store()->forever($versionKey, 'pre-bumped-token');
    expect($cache->currentVersion(Comment::class))->toBe('pre-bumped-token');
});

it('differentiates cache keys for closures capturing $this state, paginate paths, and stateful transformers', function () {
    Comment::create(['post_id' => $this->first->id, 'body' => 'alpha']);
    Comment::create(['post_id' => $this->first->id, 'body' => 'beta']);

    $makeConstraintHolder = fn (string $target) => new class ($target) {
        public function __construct(public string $target)
        {
        }

        public function constraint(): Closure
        {
            return fn ($query) => $query->where('body', $this->target);
        }
    };

    $holderA = $makeConstraintHolder('alpha');
    $holderB = $makeConstraintHolder('beta');

    $alphaResult = $this->repository->with(['comments' => $holderA->constraint()])->find($this->first->id);
    $betaResult = $this->repository->with(['comments' => $holderB->constraint()])->find($this->first->id);

    expect($alphaResult->comments->pluck('body')->all())->toBe(['alpha'])
        ->and($betaResult->comments->pluck('body')->all())->toBe(['beta']);

    Paginator::currentPathResolver(fn () => '/posts');
    $postsPage = $this->repository->paginate(2);

    Paginator::currentPathResolver(fn () => '/admin/posts');
    $adminPage = $this->repository->paginate(2);

    expect($postsPage->path())->toBe('/posts')
        ->and($adminPage->path())->toBe('/admin/posts');

    $makeStatefulTransformer = fn (string $prefix) => new class ($prefix) extends TransformerAbstract {
        public function __construct(private string $prefix)
        {
        }

        public function transform(Post $post): array
        {
            return ['title' => $this->prefix . $post->title];
        }
    };

    $prefixedA = $this->repository->setTransformer($makeStatefulTransformer('A:'))->find($this->first->id);
    $prefixedB = $this->repository->setTransformer($makeStatefulTransformer('B:'))->find($this->first->id);

    expect($prefixedA)->toBe(['title' => 'A:first'])
        ->and($prefixedB)->toBe(['title' => 'B:first']);
});

it('respects onlyIfTracked on taggable stores and skips flushing on writes when caching is globally disabled', function () {
    $cache = new RepositoryCache();

    expect($cache->flushForModel(Comment::class, 'comments', onlyIfTracked: true))->toBeFalse();

    $commentRepo = $this->app->make(CacheableCommentRepository::class);
    $commentRepo->all();

    expect($cache->flushForModel(Comment::class, 'comments', onlyIfTracked: true))->toBeTrue();

    $this->repository->all();
    config()->set('repository.cache.enabled', false);

    $this->repository->create(['title' => 'created-while-disabled', 'status' => 'draft', 'views' => 1]);

    config()->set('repository.cache.enabled', true);
    [$stillCached, $queries] = countQueries(fn () => $this->repository->all());
    expect($queries)->toBe(0)
        ->and($stillCached->pluck('title')->all())->not->toContain('created-while-disabled');
});

it('resets repository scope and skipCache state when applyScope throws an exception', function () {
    expect(fn () => $this->repository->scopeQuery(function () {
        throw new RuntimeException('boom');
    })->all())->toThrow(RuntimeException::class, 'boom');

    $posts = $this->repository->all();
    expect($posts)->toHaveCount(3);
});

it('caches getWhere calls with closure conditions without treating them as unkeyable', function () {
    Comment::create(['post_id' => $this->first->id, 'body' => 'match-first']);
    Comment::create(['post_id' => $this->second->id, 'body' => 'match-second']);

    $forFirst = fn ($q) => $q->select('post_id')->from('comments')->where('body', 'match-first')->limit(1);
    $forSecond = fn ($q) => $q->select('post_id')->from('comments')->where('body', 'match-second')->limit(1);

    [$firstResult, $firstQueries] = countQueries(fn () => $this->repository->getWhere(['id' => $forFirst]));
    [$secondResult, $secondQueries] = countQueries(fn () => $this->repository->getWhere(['id' => $forFirst]));
    $otherResult = $this->repository->getWhere(['id' => $forSecond]);

    expect($firstQueries)->toBeGreaterThan(0)
        ->and($secondQueries)->toBe(0)
        ->and($firstResult->pluck('title')->all())->toBe(['first'])
        ->and($secondResult->pluck('title')->all())->toBe(['first'])
        ->and($otherResult->pluck('title')->all())->toBe(['second']);
});

it('falls back to an uncached read and resets repository state when a query value is unkeyable', function () {
    $stream = fopen('php://memory', 'rb');

    try {
        $holder = new class ($stream) {
            public function __construct(public mixed $handle)
            {
            }

            public function __toString(): string
            {
                return 'published';
            }
        };

        [$first, $firstQueries] = countQueries(
            fn () => $this->repository
                ->scopeQuery(fn (Builder $q) => $q->where('views', '>', 0))
                ->getByField('status', $holder)
        );
        [$second, $secondQueries] = countQueries(
            fn () => $this->repository
                ->scopeQuery(fn (Builder $q) => $q->where('views', '>', 0))
                ->getByField('status', $holder)
        );

        expect($firstQueries)->toBeGreaterThan(0)
            ->and($secondQueries)->toBeGreaterThan(0)
            ->and($first->pluck('title')->all())->toBe(['first', 'third'])
            ->and($second->pluck('title')->all())->toBe(['first', 'third']);

        $normal = $this->repository->all();
        [, $normalCachedQueries] = countQueries(fn () => $this->repository->all());
        expect($normal)->toHaveCount(3)
            ->and($normalCachedQueries)->toBe(0);
    } finally {
        fclose($stream);
    }
});

it('auto-invalidates whereHas and withCount subquery caches when related models change', function () {
    Comment::create(['post_id' => $this->first->id, 'body' => 'one']);

    $withHas = $this->repository->scopeQuery(fn (Builder $q) => $q->whereHas('comments'))->all();
    $withCount = $this->repository->scopeQuery(fn (Builder $q) => $q->withCount('comments'))->find($this->first->id);

    expect($withHas->pluck('title')->all())->toBe(['first'])
        ->and($withCount->comments_count)->toBe(1);

    Comment::create(['post_id' => $this->second->id, 'body' => 'two']);
    Comment::create(['post_id' => $this->first->id, 'body' => 'three']);

    [$freshHas, $hasQueries] = countQueries(
        fn () => $this->repository->scopeQuery(fn (Builder $q) => $q->whereHas('comments'))->all()
    );
    [$freshCount, $countQueries] = countQueries(
        fn () => $this->repository->scopeQuery(fn (Builder $q) => $q->withCount('comments'))->find($this->first->id)
    );

    expect($hasQueries)->toBeGreaterThan(0)
        ->and($freshHas->pluck('title')->all())->toBe(['first', 'second'])
        ->and($countQueries)->toBeGreaterThan(0)
        ->and($freshCount->comments_count)->toBe(2);
});

it('does not leak eager-loaded rows across callers when a constraint closure reads ambient state', function () {
    Comment::create(['post_id' => $this->first->id, 'body' => 'alice-private']);
    Comment::create(['post_id' => $this->first->id, 'body' => 'bob-private']);

    $constraint = fn ($q) => $q->where('body', config('test.who') . '-private');

    config()->set('test.who', 'alice');
    [$aliceFirst, $aliceQueries1] = countQueries(
        fn () => $this->repository->with(['comments' => $constraint])->find($this->first->id)
    );
    [$aliceSecond, $aliceQueries2] = countQueries(
        fn () => $this->repository->with(['comments' => $constraint])->find($this->first->id)
    );

    config()->set('test.who', 'bob');
    [$bobResult, $bobQueries] = countQueries(
        fn () => $this->repository->with(['comments' => $constraint])->find($this->first->id)
    );

    expect($aliceQueries1)->toBeGreaterThan(0)
        ->and($aliceQueries2)->toBe(0)
        ->and($aliceFirst->comments->pluck('body')->all())->toBe(['alice-private'])
        ->and($aliceSecond->comments->pluck('body')->all())->toBe(['alice-private'])
        ->and($bobQueries)->toBeGreaterThan(0)
        ->and($bobResult->comments->pluck('body')->all())->toBe(['bob-private']);
});

it('keys nested dot eager-load constraints by ambient SQL and falls back to uncached reads for morphTo', function () {
    Comment::create([
        'post_id' => $this->first->id,
        'body' => 'nested-comment',
        'commentable_type' => Post::class,
        'commentable_id' => $this->first->id,
    ]);

    $nestedConstraint = fn ($q) => $q->where('title', config('test.title'));

    config()->set('test.title', 'first');
    [$matchFirst, $matchQueries1] = countQueries(
        fn () => $this->repository->with(['comments.post' => $nestedConstraint])->find($this->first->id)
    );
    [$matchSecond, $matchQueries2] = countQueries(
        fn () => $this->repository->with(['comments.post' => $nestedConstraint])->find($this->first->id)
    );

    config()->set('test.title', 'missing');
    [$missResult, $missQueries] = countQueries(
        fn () => $this->repository->with(['comments.post' => $nestedConstraint])->find($this->first->id)
    );

    expect($matchQueries1)->toBeGreaterThan(0)
        ->and($matchQueries2)->toBe(0)
        ->and($matchFirst->comments->first()->post?->title)->toBe('first')
        ->and($matchSecond->comments->first()->post?->title)->toBe('first')
        ->and($missQueries)->toBeGreaterThan(0)
        ->and($missResult->comments->first()->post)->toBeNull();

    $commentRepo = $this->app->make(CacheableCommentRepository::class);
    [$morphFirst, $morphQueries1] = countQueries(fn () => $commentRepo->with('commentable')->all());
    [$morphSecond, $morphQueries2] = countQueries(fn () => $commentRepo->with('commentable')->all());

    expect($morphQueries1)->toBeGreaterThan(0)
        ->and($morphQueries2)->toBeGreaterThan(0)
        ->and($morphFirst->first()->commentable?->id)->toBe($this->first->id)
        ->and($morphSecond->first()->commentable?->id)->toBe($this->first->id);

    [$nestedMorph, $nestedMorphQueries] = countQueries(
        fn () => $this->repository->with('comments.commentable')->find($this->first->id)
    );

    expect($nestedMorphQueries)->toBeGreaterThan(0)
        ->and($nestedMorph->comments->first()->commentable?->id)->toBe($this->first->id);
});

it('does not leak rows across callers when getWhere or scopeQuery closures read ambient state', function () {
    Comment::create(['post_id' => $this->first->id, 'body' => 'alice-comment']);
    Comment::create(['post_id' => $this->second->id, 'body' => 'bob-comment']);

    $whereClosure = fn ($q) => $q->select('post_id')
        ->from('comments')
        ->where('body', config('test.who') . '-comment')
        ->limit(1);

    config()->set('test.who', 'alice');
    [$aliceWhere1, $aliceWhereQueries1] = countQueries(fn () => $this->repository->getWhere(['id' => $whereClosure]));
    [$aliceWhere2, $aliceWhereQueries2] = countQueries(fn () => $this->repository->getWhere(['id' => $whereClosure]));

    config()->set('test.who', 'bob');
    [$bobWhere, $bobWhereQueries] = countQueries(fn () => $this->repository->getWhere(['id' => $whereClosure]));

    expect($aliceWhereQueries1)->toBeGreaterThan(0)
        ->and($aliceWhereQueries2)->toBe(0)
        ->and($aliceWhere1->pluck('title')->all())->toBe(['first'])
        ->and($aliceWhere2->pluck('title')->all())->toBe(['first'])
        ->and($bobWhereQueries)->toBeGreaterThan(0)
        ->and($bobWhere->pluck('title')->all())->toBe(['second']);

    $scopeClosure = fn (Builder $q) => $q->where('title', config('test.who'));

    config()->set('test.who', 'first');
    [$firstScope1, $firstScopeQueries1] = countQueries(fn () => $this->repository->scopeQuery($scopeClosure)->all());
    [$firstScope2, $firstScopeQueries2] = countQueries(fn () => $this->repository->scopeQuery($scopeClosure)->all());

    config()->set('test.who', 'second');
    [$secondScope, $secondScopeQueries] = countQueries(fn () => $this->repository->scopeQuery($scopeClosure)->all());

    expect($firstScopeQueries1)->toBeGreaterThan(0)
        ->and($firstScopeQueries2)->toBe(0)
        ->and($firstScope1->pluck('title')->all())->toBe(['first'])
        ->and($firstScope2->pluck('title')->all())->toBe(['first'])
        ->and($secondScopeQueries)->toBeGreaterThan(0)
        ->and($secondScope->pluck('title')->all())->toBe(['second']);
});

it('does not write or flush cache for untracked models and succeeds when the cache store is down', function () {
    $mutations = 0;

    Event::listen([KeyWritten::class, KeyForgotten::class], function () use (&$mutations): void {
        $mutations++;
    });

    $post = Post::create(['title' => 'untracked-post', 'status' => 'draft', 'views' => 0]);
    $post->update(['title' => 'untracked-post-updated']);
    $post->delete();

    expect($mutations)->toBe(0);

    Cache::shouldReceive('store')
        ->andThrow(new RuntimeException('Cache store unreachable'));

    $createdDuringOutage = Post::create(['title' => 'untracked-during-outage', 'status' => 'draft', 'views' => 0]);

    expect($createdDuringOutage->exists)->toBeTrue()
        ->and($createdDuringOutage->title)->toBe('untracked-during-outage');
});

it('invalidates cached reads across fresh repository instances on tag and file stores', function () {
    $comment = Comment::create(['post_id' => $this->first->id, 'body' => 'initial-tag']);

    $this->repository->all();
    $this->repository->with('comments')->find($this->first->id);

    Post::create(['title' => 'cross-process-tag-post', 'status' => 'published', 'views' => 5]);
    $comment->update(['body' => 'updated-tag-cross-process']);

    $freshTagRepo = $this->app->make(CacheablePostRepository::class);
    [$freshPosts, $postQueries] = countQueries(fn () => $freshTagRepo->all());
    [$freshWithComments, $commentQueries] = countQueries(
        fn () => $freshTagRepo->with('comments')->find($this->first->id)
    );

    expect($postQueries)->toBeGreaterThan(0)
        ->and($freshPosts->pluck('title')->all())->toContain('cross-process-tag-post')
        ->and($commentQueries)->toBeGreaterThan(0)
        ->and($freshWithComments->comments->pluck('body')->all())->toBe(['updated-tag-cross-process']);

    configureFileCacheStore($this);

    $this->repository->all();
    $this->repository->with('comments')->find($this->first->id);

    Post::create(['title' => 'cross-process-file-post', 'status' => 'published', 'views' => 6]);
    $comment->update(['body' => 'updated-file-cross-process']);

    $freshFileRepo = $this->app->make(CacheablePostRepository::class);
    [$freshFilePosts, $filePostQueries] = countQueries(fn () => $freshFileRepo->all());
    [$freshFileWithComments, $fileCommentQueries] = countQueries(
        fn () => $freshFileRepo->with('comments')->find($this->first->id)
    );

    expect($filePostQueries)->toBeGreaterThan(0)
        ->and($freshFilePosts->pluck('title')->all())->toContain('cross-process-file-post')
        ->and($fileCommentQueries)->toBeGreaterThan(0)
        ->and($freshFileWithComments->comments->pluck('body')->all())->toBe(['updated-file-cross-process']);
});

it('does not break model saves when the cache store throws during invalidation', function () {
    $this->repository->all();

    $warnings = [];
    Log::listen(function ($event) use (&$warnings): void {
        $warnings[] = $event->message;
    });

    Cache::shouldReceive('store')
        ->andThrow(new RuntimeException('Cache store unreachable'));

    $created = Post::create(['title' => 'saved-during-outage', 'status' => 'published', 'views' => 1]);

    expect($created->exists)->toBeTrue()
        ->and($created->title)->toBe('saved-during-outage')
        ->and($warnings)->toContain('Failed to invalidate repository cache.');
});

it('resets skipCache after write methods so subsequent reads are still cached', function () {
    $this->repository->skipCache()->create([
        'title' => 'created-after-skip',
        'status' => 'published',
        'views' => 99,
    ]);

    [$firstRead, $firstQueries] = countQueries(fn () => $this->repository->all());
    [$secondRead, $secondQueries] = countQueries(fn () => $this->repository->all());

    expect($firstQueries)->toBeGreaterThan(0)
        ->and($secondQueries)->toBe(0)
        ->and($firstRead->pluck('title')->all())->toContain('created-after-skip')
        ->and($secondRead->pluck('title')->all())->toContain('created-after-skip');
});

it('does not store stale data when a flush occurs during the callback even when tag namespaces do not rotate', function () {
    $versionAtFlush = null;

    Cache::extend('constant-tag-array', function () use (&$versionAtFlush) {
        $store = new class ($versionAtFlush) extends ArrayStore {
            public function __construct(private mixed &$versionAtFlush)
            {
                parent::__construct();
            }

            public function tags($names): TaggedCache
            {
                $names = is_array($names) ? $names : func_get_args();

                $tagSet = new class ($this, $names) extends TagSet {
                    public function tagId($name): string
                    {
                        return "tag:{$name}:entries";
                    }

                    public function resetTag($name): string
                    {
                        return "tag:{$name}:entries";
                    }
                };

                return new class ($this, $tagSet, $this->versionAtFlush) extends TaggedCache {
                    public function __construct(ArrayStore $store, TagSet $tags, private mixed &$versionAtFlush)
                    {
                        parent::__construct($store, $tags);
                    }

                    public function flush(): bool
                    {
                        $cache = new RepositoryCache();
                        $this->versionAtFlush ??= $cache->versionSignature([Post::class], ['posts']);

                        return parent::flush();
                    }
                };
            }
        };

        return Cache::repository($store);
    });

    config()->set('cache.stores.constant_tag_test', ['driver' => 'constant-tag-array']);
    config()->set('repository.cache.store', 'constant_tag_test');

    $cache = new RepositoryCache();
    $tagged = $cache->store()->tags($cache->tagsFor([Post::class], ['posts']));
    $namespaceBefore = $tagged->getTags()->getNamespace();
    $versionBefore = null;

    $staleResult = $cache->remember(
        [Post::class],
        ['posts'],
        'race-key',
        60,
        function () use ($cache, &$versionBefore): string {
            $versionBefore = $cache->versionSignature([Post::class], ['posts']);
            $cache->flushForModel(Post::class, 'posts');

            return 'stale-value';
        }
    );

    $namespaceAfter = $tagged->getTags()->getNamespace();

    $freshResult = $cache->remember(
        [Post::class],
        ['posts'],
        'race-key',
        60,
        fn (): string => 'fresh-value'
    );

    expect($namespaceAfter)->toBe($namespaceBefore)
        ->and($versionAtFlush)->not->toBeNull()
        ->and($versionAtFlush)->not->toBe($versionBefore)
        ->and($staleResult)->toBe('stale-value')
        ->and($freshResult)->toBe('fresh-value');
});

it('aligns getCacheKey with applied filters and scopes without mutating repository state', function () {
    $plainKey = $this->repository->getCacheKey('all', [['*']]);

    $this->repository->filter(new PublishedFilter());
    $filteredKey = $this->repository->getCacheKey('all', [['*']]);
    $scopedKey = $this->repository
        ->scopeQuery(fn (Builder $q) => $q->where('views', '>', 20))
        ->getCacheKey('all', [['*']]);

    expect($filteredKey)->not->toBe($plainKey)
        ->and($scopedKey)->not->toBe($filteredKey);

    $posts = $this->repository->all();

    expect($posts->pluck('title')->all())->toBe(['third']);
});

it('does not leak withDefault relation state across callers when reading ambient state', function () {
    $orphanComment = Comment::create(['post_id' => 999999, 'body' => 'orphan']);
    $commentRepo = $this->app->make(CacheableCommentRepository::class);

    $constraint = fn ($q) => $q->withDefault(['title' => config('test.who')]);

    config()->set('test.who', 'alice');
    [$aliceFirst, $aliceQueries1] = countQueries(
        fn () => $commentRepo->with(['post' => $constraint])->find($orphanComment->id)
    );
    [$aliceSecond, $aliceQueries2] = countQueries(
        fn () => $commentRepo->with(['post' => $constraint])->find($orphanComment->id)
    );

    config()->set('test.who', 'bob');
    [$bobResult, $bobQueries] = countQueries(
        fn () => $commentRepo->with(['post' => $constraint])->find($orphanComment->id)
    );

    expect($aliceQueries1)->toBeGreaterThan(0)
        ->and($aliceQueries2)->toBe(0)
        ->and($aliceFirst->post->title)->toBe('alice')
        ->and($aliceSecond->post->title)->toBe('alice')
        ->and($bobQueries)->toBeGreaterThan(0)
        ->and($bobResult->post->title)->toBe('bob');

    $closureDefault = fn ($q) => $q->withDefault(function (Post $post): void {
        $post->title = config('test.who');
    });

    config()->set('test.who', 'alice-fn');
    [$aliceFn, $aliceFnQueries] = countQueries(
        fn () => $commentRepo->with(['post' => $closureDefault])->find($orphanComment->id)
    );

    config()->set('test.who', 'bob-fn');
    [$bobFn, $bobFnQueries] = countQueries(
        fn () => $commentRepo->with(['post' => $closureDefault])->find($orphanComment->id)
    );

    expect($aliceFnQueries)->toBeGreaterThan(0)
        ->and($bobFnQueries)->toBeGreaterThan(0)
        ->and($aliceFn->post->title)->toBe('alice-fn')
        ->and($bobFn->post->title)->toBe('bob-fn');

    config()->set('test.who', 'alice-model-default');
    [$aliceModelDefault1, $aliceModelDefaultQueries1] = countQueries(
        fn () => $commentRepo->with('postWithAmbientDefault')->findByField('body', 'orphan')
    );
    [$aliceModelDefault2, $aliceModelDefaultQueries2] = countQueries(
        fn () => $commentRepo->with('postWithAmbientDefault')->findByField('body', 'orphan')
    );

    config()->set('test.who', 'bob-model-default');
    [$bobModelDefault, $bobModelDefaultQueries] = countQueries(
        fn () => $commentRepo->with('postWithAmbientDefault')->findByField('body', 'orphan')
    );

    expect($aliceModelDefaultQueries1)->toBeGreaterThan(0)
        ->and($aliceModelDefaultQueries2)->toBe(0)
        ->and($aliceModelDefault1->postWithAmbientDefault->title)->toBe('alice-model-default')
        ->and($aliceModelDefault2->postWithAmbientDefault->title)->toBe('alice-model-default')
        ->and($bobModelDefaultQueries)->toBeGreaterThan(0)
        ->and($bobModelDefault->postWithAmbientDefault->title)->toBe('bob-model-default');
});
