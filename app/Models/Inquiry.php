<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    //
    protected $fillable = [
        'full_name',
        'email',
        'phone',
        'subject',
        'message',
        'is_active',
    ];
}
