# Generators

Three Artisan commands write the classes this package works with.

| Command | Writes |
|---|---|
| `php artisan make:repository {name} {--model=}` | A repository class and its interface |
| `php artisan make:transformer {name}` | A Fractal transformer |
| `php artisan make:filter {name}` | A filter class |

Rules common to all three:

- **A slash in the name makes a subdirectory.** `Product/Stock` and `product/stock` both write
  into `Product/`, with the namespace to match. The first letter of each part is capitalised;
  the rest of the name is kept as typed, so write `ProductStock`, not `productstock`.
- **An existing file is overwritten without a prompt.** Check before running a generator for a
  name that already exists.
- Models are assumed to live in `App\Models`, in the same subdirectory as the name.

## make:repository

```bash
php artisan make:repository Product/Stock
```

```
Repository created: /path/to/app/Repositories/Product/StockEloquentRepository.php
Interface created: /path/to/app/Repositories/Product/StockRepository.php
```

```php
namespace App\Repositories\Product;

use App\Models\Product\Stock;
use App\Repositories\Base\Repository;
use App\Repositories\Product\StockRepository;

class StockEloquentRepository extends Repository implements StockRepository
{
    public function model(): string
    {
        return Stock::class;
    }
}
```

```php
namespace App\Repositories\Product;

use App\Repositories\Base\RepositoryInterface;

interface StockRepository extends RepositoryInterface
{
}
```

### The base classes are yours to provide

The generated files extend `App\Repositories\Base\Repository` and
`App\Repositories\Base\RepositoryInterface`. The package does not ship these: they are the
place for behaviour all your repositories share. Create them once:

```php
// app/Repositories/Base/Repository.php
namespace App\Repositories\Base;

use JoBins\LaravelRepository\LaravelRepository;

abstract class Repository extends LaravelRepository implements RepositoryInterface
{
}
```

```php
// app/Repositories/Base/RepositoryInterface.php
namespace App\Repositories\Base;

use JoBins\LaravelRepository\Contracts\RepositoryInterface as BaseRepositoryInterface;

interface RepositoryInterface extends BaseRepositoryInterface
{
}
```

Without them the generated classes fail to load.

The command does not register the binding. Add the pair to `config/bindings.php`
([Getting started](getting-started.md#bind-the-contract)).

### Options and settings

`--model=` names a model other than the repository's own name:

```bash
php artisan make:repository Admin/User --model=Account    # uses App\Models\Admin\Account
```

| Config key | Default | Effect |
|---|---|---|
| `repository.repository_path` | `app/Repositories` | Where the files go, **relative to the application's base path**. The namespace is this path with its first letter capitalised. |
| `repository.repository_suffix` | `EloquentRepository` | Appended to the name for the class |
| `repository.interface_suffix` | `Repository` | Appended to the name for the interface |
| `repository.interface_subfolder` | `false` | `true` puts the interface in an `Interfaces/` subfolder and namespace |

These keys are not in the published config file; add them to `config/repository.php` to change
them ([Configuration](configuration.md#generator-settings)).

## make:transformer

```bash
php artisan make:transformer Product/Stock
```

```
Transformer created: /path/to/app/Transformers/Product/StockTransformer.php
```

```php
namespace App\Transformers\Product;

use App\Models\Product\Stock;
use League\Fractal\TransformerAbstract;

class StockTransformer extends TransformerAbstract
{
    public function transform(Stock $stock): array
    {
        return [
            'id' => $stock->id,
        ];
    }
}
```

| Config key | Default | Effect |
|---|---|---|
| `repository.transformer_path` | `base_path('app/Transformers')` | Where the file goes — an **absolute path inside `app/`**, for example `app_path('Http/Transformers')` |

## make:filter

```bash
php artisan make:filter Product/Stock
```

```
Filter created: /path/to/app/Filters/Product/StockListFilter.php
```

The class name gets a `ListFilter` suffix. The generated class extends `Filterable` and holds
one example method to replace:

```php
namespace App\Filters\Product;

use Illuminate\Database\Eloquent\Builder;
use JoBins\LaravelRepository\Filters\Filterable;

class StockListFilter extends Filterable
{
    public function nameFilter(Builder $query, $value): Builder
    {
        if (!empty($value)) {
            return $query->where('name', 'ILIKE', "%$value%");
        }

        return $query;
    }
}
```

`ILIKE` is PostgreSQL's case-insensitive `LIKE`. On MySQL, SQLite or SQL Server, change it to
`like`.

| Config key | Default | Effect |
|---|---|---|
| `repository.filter_path` | `base_path('app/Filters')` | Where the file goes — an **absolute path inside `app/`**, for example `app_path('Http/Filters')` |

The filter name accepts a backslash as well as a slash: `Admin\Book`.
