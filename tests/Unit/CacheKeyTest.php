<?php

use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use JoBins\LaravelRepository\Cache\CacheKey;
use JoBins\LaravelRepository\Exceptions\UnkeyableValueException;
use JoBins\LaravelRepository\Tests\Fixtures\Enums\PostStatus;
use JoBins\LaravelRepository\Tests\Fixtures\Enums\PostVisibility;
use JoBins\LaravelRepository\Tests\Fixtures\Models\Comment;
use JoBins\LaravelRepository\Tests\Fixtures\Models\Post;
use JoBins\LaravelRepository\Tests\Fixtures\Repositories\CacheablePostRepository;

it('builds distinct cache keys for every SQL clause and differentiator', function () {
    $makeKey = fn ($builder, array $columns = ['*'], ?string $idColumn = null, string $diff = '') => (new CacheKey(
        $builder,
        Post::class,
        CacheablePostRepository::class,
        'test-prefix'
    ))->make($columns, $idColumn, $diff);

    $base = $makeKey(Post::query());

    expect($base)->toStartWith('test-prefix:')
        ->and($makeKey(Post::query(), ['id', 'title']))->not->toBe($base)
        ->and($makeKey(Post::query(), ['*'], 'id'))->not->toBe($base)
        ->and($makeKey(Post::query(), ['*'], null, '-extra'))->not->toBe($base)
        ->and($makeKey(Post::query()->distinct()))->not->toBe($base)
        ->and($makeKey(Post::query()->join('comments', 'comments.post_id', '=', 'posts.id')))->not->toBe($base)
        ->and($makeKey(Post::query()->where('status', 'published')))->not->toBe($base)
        ->and($makeKey(Post::query()->groupBy('status')))->not->toBe($base)
        ->and($makeKey(Post::query()->groupBy('status')->having('views', '>', 5)))->not->toBe($makeKey(Post::query()->groupBy('status')))
        ->and($makeKey(Post::query()->with('comments')))->not->toBe($base)
        ->and($makeKey(Post::query()->orderBy('views', 'desc')))->not->toBe($base)
        ->and($makeKey(Post::query()->offset(5)))->not->toBe($base)
        ->and($makeKey(Post::query()->limit(10)))->not->toBe($base)
        ->and($makeKey(Post::query()->where('status', 'published')->union(Post::query()->where('status', 'draft'))))->not->toBe($makeKey(Post::query()->where('status', 'published')))
        ->and($makeKey(Post::query()->select(new Expression('count(*) as total'))))->not->toBe($base)
        ->and($makeKey(Post::query()->where('created_at', '>', Carbon::parse('2026-01-01'))))->not->toBe($makeKey(Post::query()->where('created_at', '>', Carbon::parse('2026-01-02'))));
});

it('differentiates BackedEnum, UnitEnum, and beforeQueryCallbacks in cache keys', function () {
    $makeKey = fn ($builder) => (new CacheKey(
        $builder,
        Post::class,
        CacheablePostRepository::class,
        'test-prefix'
    ))->make();

    $draftKey = $makeKey(Post::query()->where('status', PostStatus::Draft));
    $publishedKey = $makeKey(Post::query()->where('status', PostStatus::Published));
    expect($draftKey)->not->toBe($publishedKey);

    $publicKey = $makeKey(Post::query()->where('status', PostVisibility::Public));
    $privateKey = $makeKey(Post::query()->where('status', PostVisibility::Private));
    expect($publicKey)->not->toBe($privateKey);

    $beforeA = Post::query();
    $beforeA->getQuery()->beforeQuery(fn (QueryBuilder $q) => $q->where('views', '>', 10));

    $beforeB = Post::query();
    $beforeB->getQuery()->beforeQuery(fn (QueryBuilder $q) => $q->where('views', '>', 20));

    expect($makeKey($beforeA))->not->toBe($makeKey($beforeB));
});

it('resolves involved models and tables across eager loads, AS/space/Expression joins, and subqueries', function () {
    $asJoin = new CacheKey(
        Post::query()->with('comments')->join('comments as c', 'c.post_id', '=', 'posts.id'),
        Post::class,
        CacheablePostRepository::class,
        'test-prefix'
    );
    expect($asJoin->getInvolvedModels())->toBe([Post::class, Comment::class])
        ->and($asJoin->getInvolvedTables())->toBe(['posts', 'comments']);

    $spaceJoin = new CacheKey(
        Post::query()->join('comments c', 'c.post_id', '=', 'posts.id'),
        Post::class,
        CacheablePostRepository::class,
        'test-prefix'
    );
    expect($spaceJoin->getInvolvedTables())->toBe(['posts', 'comments']);

    $expressionJoin = new CacheKey(
        Post::query()->join(DB::raw('comments c'), 'c.post_id', '=', 'posts.id'),
        Post::class,
        CacheablePostRepository::class,
        'test-prefix'
    );
    expect($expressionJoin->getInvolvedTables())->toBe(['posts', 'comments']);

    $whereHas = new CacheKey(
        Post::query()->whereHas('comments'),
        Post::class,
        CacheablePostRepository::class,
        'test-prefix'
    );
    expect($whereHas->getInvolvedTables())->toBe(['posts', 'comments']);

    $whereExists = new CacheKey(
        Post::query()->whereExists(fn (QueryBuilder $q) => $q->from('comments')->whereColumn('comments.post_id', 'posts.id')),
        Post::class,
        CacheablePostRepository::class,
        'test-prefix'
    );
    expect($whereExists->getInvolvedTables())->toBe(['posts', 'comments']);

    $withCount = new CacheKey(
        Post::query()->withCount('comments'),
        Post::class,
        CacheablePostRepository::class,
        'test-prefix'
    );
    expect($withCount->getInvolvedTables())->toBe(['posts', 'comments']);
});

it('throws UnkeyableValueException for resources and objects holding resources without false positives on literal strings', function () {
    $literal = (new CacheKey(
        Post::query()->where('title', '__UNKEYABLE__'),
        Post::class,
        CacheablePostRepository::class,
        'test-prefix'
    ))->make();
    expect($literal)->toBeString();

    $stream = fopen('php://memory', 'rb');

    try {
        $holder = new stdClass();
        $holder->handle = $stream;

        $withResource = new CacheKey(
            Post::query()->where('title', $holder),
            Post::class,
            CacheablePostRepository::class,
            'test-prefix'
        );

        expect(fn () => $withResource->make())->toThrow(UnkeyableValueException::class);
    } finally {
        fclose($stream);
    }
});

it('keys eager-load constraint closures by resulting SQL and bindings rather than file and line', function () {
    $makeKey = fn ($builder) => (new CacheKey(
        $builder,
        Post::class,
        CacheablePostRepository::class,
        'test-prefix'
    ))->make();

    $constraint = fn ($q) => $q->where('body', config('test.who') . '-private');

    config()->set('test.who', 'alice');
    $aliceKey = $makeKey(Post::query()->with(['comments' => $constraint]));

    config()->set('test.who', 'bob');
    $bobKey = $makeKey(Post::query()->with(['comments' => $constraint]));

    config()->set('test.who', 'alice');
    $aliceAgainKey = $makeKey(Post::query()->with(['comments' => $constraint]));

    expect($aliceKey)->not->toBe($bobKey)
        ->and($aliceAgainKey)->toBe($aliceKey);

    $nestedConstraint = fn ($q) => $q->where('status', config('test.status'));

    config()->set('test.status', 'published');
    $nestedPublished = $makeKey(Post::query()->with(['comments.post' => $nestedConstraint]));

    config()->set('test.status', 'draft');
    $nestedDraft = $makeKey(Post::query()->with(['comments.post' => $nestedConstraint]));

    config()->set('test.status', 'published');
    $nestedPublishedAgain = $makeKey(Post::query()->with(['comments.post' => $nestedConstraint]));

    expect($nestedPublished)->not->toBe($nestedDraft)
        ->and($nestedPublishedAgain)->toBe($nestedPublished);

    $innerWith = fn ($q) => $q->with(['post' => fn ($pq) => $pq->where('status', config('test.status'))]);

    config()->set('test.status', 'published');
    $innerPublished = $makeKey(Post::query()->with(['comments' => $innerWith]));

    config()->set('test.status', 'draft');
    $innerDraft = $makeKey(Post::query()->with(['comments' => $innerWith]));

    expect($innerPublished)->not->toBe($innerDraft);
});

it('throws UnkeyableValueException when eager-load SQL cannot be derived or for morphTo and raw closures', function () {
    $makePostKey = fn ($builder) => (new CacheKey(
        $builder,
        Post::class,
        CacheablePostRepository::class,
        'test-prefix'
    ))->make();

    $makeCommentKey = fn ($builder) => (new CacheKey(
        $builder,
        Comment::class,
        CacheablePostRepository::class,
        'test-prefix'
    ))->make();

    expect(fn () => $makePostKey(Post::query()->with(['missingRelation' => fn ($q) => $q->where('id', 1)])))
        ->toThrow(UnkeyableValueException::class)
        ->and(fn () => $makeCommentKey(Comment::query()->with('commentable')))
        ->toThrow(UnkeyableValueException::class)
        ->and(fn () => $makeCommentKey(Comment::query()->with(['commentable' => fn ($q) => $q->where('id', 1)])))
        ->toThrow(UnkeyableValueException::class)
        ->and(fn () => $makePostKey(Post::query()->with('comments.commentable')))
        ->toThrow(UnkeyableValueException::class)
        ->and(fn () => $makePostKey(Post::query()->with(['comments' => fn () => throw new RuntimeException('boom')])))
        ->toThrow(UnkeyableValueException::class);

    $cacheKey = new CacheKey(
        Post::query(),
        Post::class,
        CacheablePostRepository::class,
        'test-prefix'
    );

    expect(fn () => $cacheKey->normalizeForKey(fn () => 'x'))
        ->toThrow(UnkeyableValueException::class);
});

it('captures non-SQL relation state such as withDefault and BelongsToMany pivot modifiers', function () {
    $makeCommentKey = fn ($builder) => (new CacheKey(
        $builder,
        Comment::class,
        CacheablePostRepository::class,
        'test-prefix'
    ))->make();

    $defaultConstraint = fn ($q) => $q->withDefault(['title' => config('test.who')]);

    config()->set('test.who', 'alice');
    $aliceDefault = $makeCommentKey(Comment::query()->with(['post' => $defaultConstraint]));

    config()->set('test.who', 'bob');
    $bobDefault = $makeCommentKey(Comment::query()->with(['post' => $defaultConstraint]));

    config()->set('test.who', 'alice');
    $aliceDefaultAgain = $makeCommentKey(Comment::query()->with(['post' => $defaultConstraint]));

    expect($aliceDefault)->not->toBe($bobDefault)
        ->and($aliceDefaultAgain)->toBe($aliceDefault)
        ->and(fn () => $makeCommentKey(Comment::query()->with([
            'post' => fn ($q) => $q->withDefault(fn (Post $p) => $p->title = config('test.who')),
        ])))->toThrow(UnkeyableValueException::class);

    $makePostKey = fn ($builder) => (new CacheKey(
        $builder,
        Post::class,
        CacheablePostRepository::class,
        'test-prefix'
    ))->make();

    $pivotRole = $makePostKey(Post::query()->with(['relatedPosts' => fn ($q) => $q->withPivot('role')]));
    $pivotScore = $makePostKey(Post::query()->with(['relatedPosts' => fn ($q) => $q->withPivot('score')]));
    $pivotAlias = $makePostKey(Post::query()->with(['relatedPosts' => fn ($q) => $q->as('membership')]));
    $pivotTimestamps = $makePostKey(Post::query()->with(['relatedPosts' => fn ($q) => $q->withTimestamps()]));
    $pivotPlain = $makePostKey(Post::query()->with('relatedPosts'));

    expect($pivotRole)->not->toBe($pivotScore)
        ->and($pivotRole)->not->toBe($pivotPlain)
        ->and($pivotAlias)->not->toBe($pivotPlain)
        ->and($pivotTimestamps)->not->toBe($pivotPlain);

    config()->set('test.who', 'alice');
    $modelDefaultAlice = $makeCommentKey(Comment::query()->with('postWithAmbientDefault'));

    config()->set('test.who', 'bob');
    $modelDefaultBob = $makeCommentKey(Comment::query()->with('postWithAmbientDefault'));

    config()->set('test.who', 'alice');
    $modelDefaultAliceAgain = $makeCommentKey(Comment::query()->with('postWithAmbientDefault'));

    expect($modelDefaultAlice)->not->toBe($modelDefaultBob)
        ->and($modelDefaultAliceAgain)->toBe($modelDefaultAlice);
});
