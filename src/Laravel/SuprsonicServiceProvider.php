<?php

declare(strict_types=1);

namespace Suprsonic\Laravel;

use Illuminate\Support\ServiceProvider;
use Suprsonic\SuprsonicClient;

class SuprsonicServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SuprsonicClient::class, static function (): SuprsonicClient {
            $key = getenv('SUPRSONIC_API_KEY') ?: null;
            return new SuprsonicClient(is_string($key) ? $key : null);
        });
    }
}
