<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Solicitud extends Model
{
    protected $table = 'solicitudes';

    protected $fillable = [
        'contacto_id', 'area_id', 'canal', 'asunto', 'mensaje',
        'resumen', 'tipo_contacto', 'prioridad', 'sentimiento',
        'datos_extraidos', 'borrador_respuesta', 'procesado_por',
        'estado', 'respondida_at',
    ];

    protected function casts(): array
    {
        return [
            'datos_extraidos' => 'array',
            'respondida_at' => 'datetime',
        ];
    }

    public const PRIORIDADES = ['alta', 'media', 'baja'];
    public const ESTADOS = ['nueva', 'en_proceso', 'respondida'];

    /** Minutos que toma leer, clasificar y registrar una solicitud a mano. */
    public const MINUTOS_MANUALES = 6;

    public function contacto(): BelongsTo
    {
        return $this->belongsTo(Contacto::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function colorPrioridad(): string
    {
        return match ($this->prioridad) {
            'alta' => 'bg-red-100 text-red-700 ring-red-200',
            'baja' => 'bg-slate-100 text-slate-600 ring-slate-200',
            default => 'bg-amber-100 text-amber-700 ring-amber-200',
        };
    }

    public function colorEstado(): string
    {
        return match ($this->estado) {
            'respondida' => 'bg-emerald-100 text-emerald-700 ring-emerald-200',
            'en_proceso' => 'bg-sky-100 text-sky-700 ring-sky-200',
            default => 'bg-violet-100 text-violet-700 ring-violet-200',
        };
    }

    public function etiquetaEstado(): string
    {
        return match ($this->estado) {
            'en_proceso' => 'En proceso',
            'respondida' => 'Respondida',
            default => 'Nueva',
        };
    }

    public function iconoSentimiento(): string
    {
        return match ($this->sentimiento) {
            'positivo' => '🙂',
            'negativo' => '😟',
            default => '😐',
        };
    }
}
