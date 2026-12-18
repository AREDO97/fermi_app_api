<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Appointment extends Model
{
    use HasFactory;
    protected $fillable = [
        'service_id',
        'full_name',
        'phone',
        'location',
        'status',
        'preferred_date',
        'project_details',
        'is_active',
    ];
    // service 
    public function service()
    {
        return $this->belongsTo(Service::class);
    }
}
