<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cliente extends Model
{
    protected $fillable = [
        'cedula',
        'nombres',
        'apellidos',
        'telefono',
        'correo_electronico',
        'direccion',
    ];

    public function creditos(): HasMany
    {
        return $this->hasMany(Credito::class);
    }
}
