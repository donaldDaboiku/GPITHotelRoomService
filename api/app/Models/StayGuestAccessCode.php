<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToHotel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StayGuestAccessCode extends Model
{
    use BelongsToHotel;

    protected $fillable = [
        'hotel_id',
        'stay_id',
        'occupant_id',
        'code_hash',
        'expires_at',
        'used_at',
        'revoked_at',
        'attempts',
        'created_by',
    ];

    protected $hidden = ['code_hash'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function stay(): BelongsTo
    {
        return $this->belongsTo(HotelStay::class, 'stay_id');
    }

    public function occupant(): BelongsTo
    {
        return $this->belongsTo(StayOccupant::class, 'occupant_id');
    }
}
