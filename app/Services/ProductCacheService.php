<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Cache;

class ProductCacheService
{
    private const VERSION_KEY = 'products:cache_version';


    public function remember($key, Closure $callback, $seconds = 60)
    {
        $version = Cache::get(self::VERSION_KEY, 1);

        $cacheKey = "products:v{$version}:{$key}";

        return Cache::remember(
            $cacheKey,
            now()->addSeconds($seconds),
            $callback
        );
    }


    public function invalidate()
    {
        Cache::add(self::VERSION_KEY, 1);
        Cache::increment(self::VERSION_KEY);
    }
}
