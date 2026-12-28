<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StayStatus;
use App\Models\Concerns\BelongsToHotel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HotelStay extends Model
{
    use BelongsToHotel;

    protected $fillable = [
        'hotel_id',
        'room_id',
        'stay_reference',
        'status',
        'checked_in_at',
        'expected_checkout_at',
        'checked_out_at',
        'checked_in_by',
        'checked_out_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => StayStatus::class,
            'checked_in_at' => 'datetime',
            'expected_checkout_at' => 'datetime',
            'checked_out_at' => 'datetime',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function occupants(): HasMany
    {
        return $this->hasMany(StayOccupant::class, 'stay_id');
    }

    public function requests(): HasMany
    {
        return $this->hasMany(HotelRequest::class, 'stay_id');
    }

    public function isOpen(): bool
    {
        return $this->status === StayStatus::Active && $this->expected_checkout_at->isFuture();
    }
}
