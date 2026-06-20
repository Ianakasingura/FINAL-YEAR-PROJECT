<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EnrollmentProfile extends Model
{
    use HasFactory;

    protected $table = 'students';

    protected $fillable = [
        'student_number',
        'full_name',
        'email',
        'phone',
        'face_template',
        'face_image_path',
        'enrolled_at',
        'last_verified_at',
    ];

    protected function casts(): array
    {
        return [
            'enrolled_at' => 'datetime',
            'last_verified_at' => 'datetime',
        ];
    }
}
