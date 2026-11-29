<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class SettingService
{
    public const CACHE_KEY = 'restaurant.settings';

    /** @var array<string, mixed>|null */
    protected ?array $loaded = null;

    /**
     * All settings merged over config defaults.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        $stored = Cache::rememberForever(self::CACHE_KEY, function () {
            // Table may not exist yet (fresh install before migrate).
            if (! Schema::hasTable('settings')) {
                return [];
            }

            return Setting::query()->pluck('value', 'key')->all();
        });

        return $this->loaded = array_merge(config('restaurant.defaults', []), $stored);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    /**
     * Save many settings at once and clear cache.
     *
     * @param  array<string, mixed>  $values
     */
    public function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->loaded = null;
    }

    public function logoUrl(): ?string
    {
        $path = $this->get('logo_path');

        return $path ? Storage::disk('public')->url($path) : null;
    }

    public function gstRate(): float
    {
        return (float) $this->get('gst_rate', 0);
    }

    /** CGST and SGST are each half of total GST (intra-state supply). */
    public function cgstRate(): float
    {
        return round($this->gstRate() / 2, 2);
    }

    public function sgstRate(): float
    {
        return round($this->gstRate() / 2, 2);
    }
}
