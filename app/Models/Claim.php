<?php

namespace App\Models;

use App\Enums\ClaimStatus;
use App\Enums\Gift;
use Database\Factories\ClaimFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A winner's request for their gift, submitted from the QR claim form.
 *
 * Only the winner's own details are fillable; the QR code, gift, reference
 * and status are always set explicitly by the code that creates the claim.
 * The address and contacted mark are filled in by the team in the admin panel.
 *
 * @property Gift $gift
 * @property ClaimStatus $status
 * @property ?string $address
 * @property bool $is_contacted
 * @property ?Carbon $contacted_at
 */
#[Fillable(['name', 'phone', 'email', 'nic'])]
class Claim extends Model
{
    /** @use HasFactory<ClaimFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'is_contacted' => false,
    ];

    protected function casts(): array
    {
        return [
            'gift' => Gift::class,
            'status' => ClaimStatus::class,
            'is_contacted' => 'boolean',
            'contacted_at' => 'datetime',
        ];
    }

    /**
     * Record when the winner was marked as contacted, and clear it if the
     * mark is taken off, wherever the mark is changed from.
     */
    protected static function booted(): void
    {
        static::saving(function (Claim $claim): void {
            if ($claim->isDirty('is_contacted')) {
                $claim->contacted_at = $claim->is_contacted ? now() : null;
            }
        });
    }

    /**
     * The stored +947XXXXXXXX number, spaced for reading: +94 77 123 4567.
     */
    public function formattedPhone(): string
    {
        return preg_replace('/^\+94(\d{2})(\d{3})(\d{4})$/', '+94 $1 $2 $3', $this->phone) ?? $this->phone;
    }

    /**
     * @return BelongsTo<QrCode, $this>
     */
    public function qrCode(): BelongsTo
    {
        return $this->belongsTo(QrCode::class);
    }
}
