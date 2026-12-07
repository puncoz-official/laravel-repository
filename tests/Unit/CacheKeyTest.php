<?php

use Illuminate\Database\Query\Expression;
use Illuminate\Support\Carbon;
use JoBins\LaravelRepository\Cache\CacheKey;
use JoBins\LaravelRepository\Exceptions\UnkeyableValueException;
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

it('resolves involved models and tables across eager loads and joins', function () {
    $builder = Post::query()
        ->with('comments')
        ->join('comments as c', 'c.post_id', '=', 'posts.id');

    $cacheKey = new CacheKey($builder, Post::class, CacheablePostRepository::class, 'test-prefix');

    expect($cacheKey->getInvolvedModels())->toBe([Post::class, Comment::class])
        ->and($cacheKey->getInvolvedTables())->toBe(['posts', 'comments']);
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
