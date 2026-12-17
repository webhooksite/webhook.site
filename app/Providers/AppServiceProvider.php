<?php

namespace App\Providers;

use App\Storage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public array $bindings = [
        Storage\RequestStore::class => Storage\Redis\RequestStore::class,
        Storage\TokenStore::class => Storage\Redis\TokenStore::class,
    ];
}
