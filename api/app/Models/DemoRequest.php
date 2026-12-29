<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DemoRequest extends Model
{
    protected $fillable = [
        'intent',
        'name',
        'hotel_name',
        'email',
        'phone',
        'city',
        'message',
        'ip_address',
    ];
}
