<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Service extends Model
{
    use HasFactory;
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
    // allowed
    protected $fillable = [
        'name',
        'description',
        'is_active'
    ];
    // appointments
    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }
}
