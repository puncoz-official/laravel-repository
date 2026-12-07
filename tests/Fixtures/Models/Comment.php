<?php

namespace JoBins\LaravelRepository\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Comment extends Model
{
    protected $guarded = [];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function postWithAmbientDefault(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'post_id')->withDefault([
            'title' => config('test.who'),
        ]);
    }

    public function commentable(): MorphTo
    {
        return $this->morphTo();
    }
}
