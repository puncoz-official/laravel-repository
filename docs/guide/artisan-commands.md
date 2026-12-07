# Artisan Commands

The package registers three Artisan generator commands to scaffold repositories, transformers, and filters with consistent namespaces and directory structures.

Slashes (`/`) in the `name` argument automatically create nested subdirectories and sub-namespaces.

## `make:repository`

Generate a repository implementation and its interface:

```bash
php artisan make:repository {name} {--model=}
```

### Options

| Argument / Option | Description |
| --- | --- |
| `name` | Repository name with optional subdirectory (e.g. `Product/Stock` or `product/stock`). |
| `--model` | Optional model class name. Defaults to the base repository name. |

### Example

```bash
php artisan make:repository product/stock
```

With default configuration (`repository_path = 'app/Repositories'`, `repository_suffix = 'EloquentRepository'`, `interface_suffix = 'Repository'`, `interface_subfolder = false`), this generates:

- `app/Repositories/Product/StockEloquentRepository.php`
- `app/Repositories/Product/StockRepository.php`

If `repository.interface_subfolder` is set to `true`, the interface is placed in an `Interfaces/` subdirectory:

- `app/Repositories/Product/Interfaces/StockRepository.php`

You can also specify a different model name:

```bash
php artisan make:repository Product/Stock --model=InventoryItem
```

## `make:transformer`

Generate a Fractal transformer class:

```bash
php artisan make:transformer {name}
```

### Example

```bash
php artisan make:transformer product/stock
```

With the default `transformer_path` (`app/Transformers`), this generates:

- `app/Transformers/Product/StockTransformer.php`

## `make:filter`

Generate a filter class extending `JoBins\LaravelRepository\Filters\Filterable`:

```bash
php artisan make:filter {name}
```

### Example

```bash
php artisan make:filter product/stock
```

With the default `filter_path` (`app/Filters`), this generates:

- `app/Filters/Product/StockListFilter.php`

::: info Suffix Convention
`make:filter` automatically appends `ListFilter` to the class name (e.g. `product/stock` → `StockListFilter`).
:::

## Customizing Generator Paths & Suffixes

The commands read optional keys from `config/repository.php` and fall back to sensible defaults if omitted. See [Generator Configuration](/reference/configuration#generator-commands) for the full list of keys.
