<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ListaCompra extends Model
{
    protected $table = 'lista_compras';

    protected $fillable = ['nombre', 'comprado'];

    protected $casts = [
        'comprado' => 'boolean',
    ];
}
