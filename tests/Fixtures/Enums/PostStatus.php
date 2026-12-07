<?php

namespace JoBins\LaravelRepository\Tests\Fixtures\Enums;

enum PostStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
}
