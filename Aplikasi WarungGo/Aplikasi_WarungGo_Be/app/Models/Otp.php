<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Otp extends Model
{
    protected $fillable = [
        'email',
        'otp_code',
        'user_data',
        'expires_at',
    ];

    protected $casts = [
        'user_data' => 'array',
        'expires_at' => 'datetime',
    ];
}
