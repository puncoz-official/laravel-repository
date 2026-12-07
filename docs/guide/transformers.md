# Transformers & Presenters

`laravel-repository` integrates [League Fractal](https://fractal.thephpleague.com/transformers/) through the `Presentable` trait so repositories can optionally transform `Model`, `Collection`, and `AbstractPaginator` results into structured arrays.

## Creating a Transformer

Extend `League\Fractal\TransformerAbstract`:

```php
<?php

namespace App\Transformers;

use App\Models\User;
use League\Fractal\TransformerAbstract;

class UserTransformer extends TransformerAbstract
{
    protected array $availableIncludes = [
        'posts',
        'comments',
    ];

    public function transform(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'created_at' => $user->created_at?->toISOString(),
            'updated_at' => $user->updated_at?->toISOString(),
        ];
    }

    public function includePosts(User $user)
    {
        return $this->collection($user->posts, new PostTransformer());
    }

    public function includeComments(User $user)
    {
        return $this->collection($user->comments, new CommentTransformer());
    }
}
```

You can also scaffold a transformer with `php artisan make:transformer User`.

## Using Transformers on a Repository

By default, no transformer is set and repository methods return raw Eloquent `Model`, `Collection`, or `AbstractPaginator` instances.

```php
// Raw Eloquent Collection
$users = $repository->all();

// Set transformer by class name (resolved via Laravel's container) or instance
$users = $repository
    ->setTransformer(UserTransformer::class)
    ->all(); // Returns transformed array

// Include nested Fractal resources
$users = $repository
    ->setTransformer(UserTransformer::class)
    ->setIncludes(['posts', 'comments'])
    ->all();

// Temporarily bypass transformation
$rawUsers = $repository
    ->skipTransformer()
    ->all(); // Returns raw Collection

// Re-enable transformation
$repository->skipTransformer(false);

// Remove the transformer completely
$repository->resetTransformer();
```

## Available Methods

| Method | Description |
| --- | --- |
| `setTransformer(TransformerAbstract\|string $transformer): self` | Attach a transformer instance or class name (resolved via `app()->make()`). |
| `resetTransformer(): self` | Clear the active transformer (`$this->transformer = null`). |
| `skipTransformer(bool $skip = true): self` | Skip or resume transformation without clearing the transformer. |
| `setIncludes(array\|string $includes): self` | Append one or more Fractal include names to the active includes list. |
| `present(Collection\|AbstractPaginator\|Model $data): Collection\|AbstractPaginator\|Model\|array` | Manually transform a model, collection, or paginator using the active transformer. |

## Serialization Format

The package uses `JoBins\LaravelRepository\Serializer\DataArraySerializer` (extending Fractal's `ArraySerializer`):

- **Single `Model`:** returns the flat transformed array directly (no outer `data` wrapper).
- **`Collection`:** returns a plain array of transformed items (or `[$resourceKey => $data]` when a resource key is set).
- **`AbstractPaginator`:** uses Fractal's `IlluminatePaginatorAdapter` and returns transformed items along with pagination metadata (`meta.pagination`).
- **Null resource:** returns `[]`.

::: tip Combining with Caching
When using [Repository Caching](/guide/caching), the active transformer class, transformer state, `skipTransformer` flag, and `includes` are all incorporated into the cache key—so transformed and untransformed reads never collide in cache.
:::
