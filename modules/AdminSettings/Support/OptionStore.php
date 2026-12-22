<?php

namespace Modules\AdminSettings\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class OptionStore
{
    /** @var bool|null null = not checked yet */
    protected static ?bool $optionsTableExists = null;

    protected static bool $databaseUnavailable = false;

    protected function cacheKey(string $key): string
    {
        return "options.v2.{$key}";
    }

    protected function optionsTableIsAvailable(): bool
    {
        if (self::$databaseUnavailable) {
            return false;
        }

        if (self::$optionsTableExists !== null) {
            return self::$optionsTableExists;
        }

        try {
            self::$optionsTableExists = Schema::hasTable('options');

            return self::$optionsTableExists;
        } catch (Throwable) {
            self::$databaseUnavailable = true;
            self::$optionsTableExists = false;

            return false;
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        try {
            if (! $this->optionsTableIsAvailable()) {
                return $default;
            }

            $payload = Cache::rememberForever($this->cacheKey($key), function () use ($key) {
                $value = DB::table('options')->where('name', $key)->value('value');

                return [
                    'exists' => $value !== null,
                    'value' => $value,
                ];
            });

            if (! is_array($payload) || ! ($payload['exists'] ?? false)) {
                return $default;
            }

            return $payload['value'];
        } catch (Throwable) {
            self::$databaseUnavailable = true;

            return $default;
        }
    }

    public function set(string $key, mixed $value): void
    {
        try {
            if (! $this->optionsTableIsAvailable()) {
                return;
            }

            DB::table('options')->updateOrInsert(
                ['name' => $key],
                ['value' => is_scalar($value) || $value === null ? $value : json_encode($value)]
            );

            Cache::forget("options.{$key}");
            Cache::forget($this->cacheKey($key));
        } catch (Throwable) {
            //
        }
    }

    public function forget(string $key): void
    {
        try {
            if (! $this->optionsTableIsAvailable()) {
                return;
            }

            DB::table('options')->where('name', $key)->delete();
            Cache::forget("options.{$key}");
            Cache::forget($this->cacheKey($key));
        } catch (Throwable) {
            //
        }
    }
}
