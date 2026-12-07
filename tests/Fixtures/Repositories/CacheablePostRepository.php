<?php

namespace JoBins\LaravelRepository\Tests\Fixtures\Repositories;

use JoBins\LaravelRepository\Contracts\CacheableInterface;
use JoBins\LaravelRepository\LaravelRepository;
use JoBins\LaravelRepository\Tests\Fixtures\Models\Post;
use JoBins\LaravelRepository\Traits\CacheableRepository;

class CacheablePostRepository extends LaravelRepository implements CacheableInterface
{
    use CacheableRepository;

    public function model(): string
    {
        return Post::class;
    }
}
