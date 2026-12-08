<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Dispositivo extends Model
{
    protected $table = "dispositivos";
    protected $fillable = [
        'name',
        'online',

    ];
}
