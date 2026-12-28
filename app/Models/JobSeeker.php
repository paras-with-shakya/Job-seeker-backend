<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobSeeker extends Model
{
    //Job Seeker 1st Model

    protected $table = 'job_seekers';

    protected $fillable = [
        'name',
        'email',
        'mobile',
        'password',
        'profile_photo',
        'profile_photo_mime_type',
        'profile_photo_size',
        'resume_pdf',
        'is_verified',
        'custom_token',
        'token_expires_at',
    ];

    protected $hidden = [
        'password',
        'custom_token',
    ];

    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
            'profile_photo_size' => 'integer',
            'otp_expires_at' => 'datetime',
            'token_expires_at' => 'datetime',
        ];
    }
}
