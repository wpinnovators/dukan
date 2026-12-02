<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Key/value business settings that override config/shop.php.
 *
 * @property string $key
 * @property mixed $value
 */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    /**
     * Keys administrators may change, mapped to their config/shop.php defaults.
     */
    public const KEYS = ['cash_denominations', 'opening_savings', 'monthly_home_allowance'];

    private const CACHE_KEY = 'shop.settings';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }

    /**
     * A setting's value, falling back to config/shop.php.
     */
    public static function value(string $key): mixed
    {
        $stored = Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->pluck('value', 'key')->all());

        return array_key_exists($key, $stored) ? $stored[$key] : config("shop.{$key}");
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public static function store(array $values): void
    {
        foreach ($values as $key => $value) {
            static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * The note denominations to count, largest first.
     *
     * @return list<int>
     */
    public static function denominations(): array
    {
        $values = array_map('intval', (array) static::value('cash_denominations'));
        rsort($values);

        return array_values(array_unique($values));
    }

    /**
     * Every setting with its effective value.
     *
     * @return array<string, mixed>
     */
    public static function allValues(): array
    {
        return collect(self::KEYS)->mapWithKeys(fn (string $key) => [$key => static::value($key)])->all();
    }
}
