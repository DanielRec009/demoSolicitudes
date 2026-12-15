<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contacto extends Model
{
    protected $fillable = ['nombre', 'email', 'telefono', 'organizacion', 'tipo', 'notas'];

    public function solicitudes(): HasMany
    {
        return $this->hasMany(Solicitud::class)->latest();
    }
}
