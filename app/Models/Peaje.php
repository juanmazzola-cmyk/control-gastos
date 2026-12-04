<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Peaje extends Model
{
    protected $table = 'peajes';

    protected $fillable = ['nombre', 'fecha', 'importe'];

    protected $casts = [
        'fecha'   => 'date:Y-m-d',
        'importe' => 'decimal:2',
    ];
}
