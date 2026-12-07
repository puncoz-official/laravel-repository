<?php

namespace JoBins\LaravelRepository\Tests\Fixtures\Repositories;

use JoBins\LaravelRepository\Contracts\CacheableInterface;
use JoBins\LaravelRepository\LaravelRepository;
use JoBins\LaravelRepository\Tests\Fixtures\Models\Comment;
use JoBins\LaravelRepository\Traits\CacheableRepository;

class CacheableCommentRepository extends LaravelRepository implements CacheableInterface
{
    use CacheableRepository;

    public function model(): string
    {
        return Comment::class;
    }
}
