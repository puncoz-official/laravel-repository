# Transformers

Without a transformer, a repository returns Eloquent models, collections and paginators. With
one, it returns plain arrays shaped by a [Fractal transformer](https://fractal.thephpleague.com/transformers/).

## Write a transformer

```php
namespace App\Transformers;

use App\Models\Post;
use League\Fractal\Resource\Collection;
use League\Fractal\TransformerAbstract;

class PostTransformer extends TransformerAbstract
{
    protected array $availableIncludes = ['comments'];

    public function transform(Post $post): array
    {
        return [
            'id' => $post->id,
            'title' => strtoupper($post->title),
        ];
    }

    public function includeComments(Post $post): Collection
    {
        return $this->collection($post->comments, new CommentTransformer());
    }
}
```

## Set it on the repository

```php
$posts->setTransformer(PostTransformer::class);     // a class name, resolved from the container
$posts->setTransformer(new PostTransformer());      // or an instance
```

From then on, every read and every `create`, `update` and `updateOrCreate` on that repository
instance returns arrays. The delete methods return nothing either way.

## The shape of the output

**One record** — `find`, `findByField`, `create`, `update`, `updateOrCreate` — is the
transformer's array:

```php
$posts->setTransformer(PostTransformer::class)->find(1);
// ['id' => 1, 'title' => 'FIRST']
```

**A list** — `all`, `getByField`, `getWhere`, `getWhereIn`, `getWhereNotIn`,
`getWhereBetween` — is a plain list of those arrays, with no `data` wrapper:

```php
$posts->all();
// [
//     ['id' => 1, 'title' => 'FIRST'],
//     ['id' => 2, 'title' => 'SECOND'],
//     ['id' => 3, 'title' => 'THIRD'],
// ]
```

**A page** — `paginate` — is the list with a `meta` key beside the items:

```php
$posts->paginate(2);
// [
//     0 => ['id' => 1, 'title' => 'FIRST'],
//     1 => ['id' => 2, 'title' => 'SECOND'],
//     'meta' => [
//         'pagination' => [
//             'total' => 3,
//             'count' => 2,
//             'per_page' => 2,
//             'current_page' => 1,
//             'total_pages' => 2,
//             'links' => ['next' => 'http://localhost?page=2'],
//         ],
//     ],
// ]
```

Because the items and `meta` share one array, take the items with
`Arr::except($page, 'meta')` and the pagination with `$page['meta']['pagination']`.

## Includes

An include named in the transformer's `$availableIncludes` is added when the repository asks
for it:

```php
$posts->setTransformer(PostTransformer::class)->setIncludes('comments')->find(1);
// ['id' => 1, 'title' => 'FIRST', 'comments' => [['body' => 'nice']]]

$posts->setIncludes(['comments', 'author']);
```

An included collection is a plain list as well; an included item is its array.

`setIncludes()` **adds** to the list, and the list stays for later calls. There is no method
that clears it — use a fresh repository instance for a call that needs fewer includes.

The transformer reads the relation from the model, so eager load it to avoid a query per
record:

```php
$posts->with('comments')->setIncludes('comments')->all();
```

## Turning it off

| Method | Effect |
|---|---|
| `skipTransformer(bool $skip = true)` | Keeps the transformer but returns models, until `skipTransformer(false)` |
| `resetTransformer()` | Removes the transformer |

Both last beyond one call:

```php
$posts->setTransformer(PostTransformer::class);

$posts->skipTransformer()->find(1);    // Post
$posts->find(1);                       // still a Post
$posts->skipTransformer(false)->find(1);   // ['id' => 1, 'title' => 'FIRST']
```

## Transforming something yourself

`present()` runs the repository's transformer over a model, a collection or a paginator you
already have:

```php
$posts->setTransformer(PostTransformer::class)->present($post);
```

It returns its argument unchanged when no transformer is set or when it is skipped.

## Return types

Because a repository returns either models or arrays, its methods are typed as a union —
`Model|array`, `Collection|array`, `AbstractPaginator|array`. Which one you get depends only on
whether a transformer is set and not skipped, so decide once per repository use and stick to it.

## Generate one

```bash
php artisan make:transformer Post     # app/Transformers/PostTransformer.php
```

See [Generators](generators.md#maketransformer).
