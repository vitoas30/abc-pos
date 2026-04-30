<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceSetting extends Model
{
    protected $fillable = [
        'latitude',
        'longitude',
        'radius',
        'late_start_time',
        'penalty_per_hour',
        'penalty_cutoff_type',
        'penalty_cutoff_value',
        'overtime_rate_per_hour',
        'overtime_min_duration',
    ];
}
