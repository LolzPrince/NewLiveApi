<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Str;

class User extends Model
{
    use HasFactory;
    protected $table = 'users';

    protected $fillable = [
        'name',
        'phone',
        'email',
        'password',
        'role_id',
        'token',
        'verification_code',
        'verification_code_sent_at',
        'email_verified',
        'email_verified_at',
        'verification_attempts',
        'reset_token',
        'reset_code',
        'reset_code_sent_at',
        'access_token'
    ];

    public $timestamps = true;
    protected $hidden = [
        'password',
        'verification_code'
    ];
    protected $casts = [
        'email_verified_at' => 'datetime',
        'verification_code_sent_at' => 'datetime',
    ];

    public function generateVerificationCode()
    {
        $this->verification_code = Str::random(6);
        $this->verification_code_sent_at = now();
        $this->verification_expires_at = now()->addHours(24); // Код действителен 24 часа
        $this->verification_attempts = 0;
        $this->save();

        return $this->verification_code;
    }

    public function markEmailAsVerified()
    {
        $this->email_verified = true;
        $this->email_verified_at = now();
        $this->verification_code = null;
        $this->save();
    }

    public function hasExceededVerificationAttempts($maxAttempts = 3)
    {
        return $this->verification_attempts >= $maxAttempts;
    }

    public function incrementVerificationAttempts()
    {
        $this->verification_attempts++;
        $this->save();
    }
    public function comments()
    {
        return $this->hasMany(Comments::class);
    }
}
