<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogSistema extends Model
{
    protected $attributes = [
        'contexto' => '[]',
    ];

    protected $fillable = [
        'origem',
        'nivel',
        'evento',
        'mensagem',
        'contexto',
    ];

    protected function casts(): array
    {
        return [
            'contexto' => 'array',
        ];
    }
}
