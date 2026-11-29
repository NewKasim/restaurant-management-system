<?php

use App\Services\SettingService;

if (! function_exists('setting')) {
    /**
     * Get a restaurant setting, or the SettingService when no key is given.
     */
    function setting(?string $key = null, mixed $default = null): mixed
    {
        $service = app(SettingService::class);

        return $key === null ? $service : $service->get($key, $default);
    }
}
