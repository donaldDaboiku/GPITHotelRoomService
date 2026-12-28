<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OccupantStatus;
use App\Models\Concerns\BelongsToHotel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StayOccupant extends Model
{
    use BelongsToHotel;

    protected $fillable = [
        'hotel_id',
        'stay_id',
        'guest_reference',
        'guest_name',
        'contact_phone',
        'occupant_type',
        'status',
        'checked_out_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => OccupantStatus::class,
            'checked_out_at' => 'datetime',
        ];
    }

    public function stay(): BelongsTo
    {
        return $this->belongsTo(HotelStay::class, 'stay_id');
    }

    public function codes(): HasMany
    {
        return $this->hasMany(StayGuestAccessCode::class, 'occupant_id');
    }
}
