<?php

namespace JoBins\LaravelRepository\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;
use JoBins\LaravelRepository\Cache\RepositoryCache;

/**
 * Class RepositoryEventServiceProvider
 *
 * @package JoBins\LaravelRepository\Providers
 */
class RepositoryEventServiceProvider extends ServiceProvider
{
    protected array $listen = [];

    /**
     * Bootstrap the application services.
     *
     * @return void
     */
    public function boot(): void
    {
        $events = app('events');

        collect($this->listen)->each(function (array $listeners, string $event) use ($events) {
            collect($listeners)->each(fn (string $listener) => $events->listen($event, $listener));
        });

        $this->registerModelCacheInvalidation($events);
    }

    protected function registerModelCacheInvalidation(mixed $events): void
    {
        $events->listen([
            'eloquent.created: *',
            'eloquent.updated: *',
            'eloquent.deleted: *',
            'eloquent.restored: *',
            'eloquent.forceDeleted: *',
        ], function (string $eventName, array $payload): void {
            $model = $payload[0] ?? null;

            if (! $model instanceof Model) {
                return;
            }

            if (! RepositoryCache::isTracked($model::class, $model->getTable())) {
                return;
            }

            $cache = new RepositoryCache();

            if (! $cache->isEnabled()) {
                return;
            }

            $cache->flushAfterCommit(
                $model::class,
                $model->getTable(),
                onlyIfTracked: true,
                connection: $model->getConnection()
            );
        });
    }
}
