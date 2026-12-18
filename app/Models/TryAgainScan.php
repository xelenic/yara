<?php

namespace App\Models;

use Database\Factories\TryAgainScanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One scan of the shared "try again" QR card (or its code typed in),
 * printed on every package without a gift. Only the time is kept.
 *
 * @property Carbon $scanned_at
 */
class TryAgainScan extends Model
{
    /** @use HasFactory<TryAgainScanFactory> */
    use HasFactory;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'scanned_at' => 'datetime',
        ];
    }

    public static function record(): self
    {
        return static::query()->forceCreate(['scanned_at' => now()]);
    }

    public static function countToday(): int
    {
        return static::query()->where('scanned_at', '>=', today())->count();
    }
}
