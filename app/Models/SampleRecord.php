<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One row created by `php artisan sample:load`.
 */
class SampleRecord extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['record_type', 'record_id'];

    public static function remember(Model $model): void
    {
        static::firstOrCreate(['record_type' => $model->getMorphClass(), 'record_id' => $model->getKey()]);
    }

    /**
     * @return list<int>
     */
    public static function idsFor(string $modelClass): array
    {
        return static::where('record_type', (new $modelClass)->getMorphClass())->pluck('record_id')->all();
    }
}
