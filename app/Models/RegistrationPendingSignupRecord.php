<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistrationPendingSignupRecord extends Model
{
    protected $table = 'registration_pending_signups';

    protected $fillable = [
        'email',
        'token',
        'otp_hash',
        'otp_encrypted',
        'payload',
        'attempts',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'otp_encrypted' => 'encrypted',
            'expires_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }
}