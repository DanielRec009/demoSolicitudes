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
            'alta' => 'border-red-200 bg-red-50 text-red-700',
            'baja' => 'border-neutral-200 bg-neutral-50 text-neutral-600',
            default => 'border-amber-200 bg-amber-50 text-amber-700',
        };
    }

    public function colorEstado(): string
    {
        return match ($this->estado) {
            'respondida' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
            'en_proceso' => 'border-sky-200 bg-sky-50 text-sky-700',
            default => 'border-violet-200 bg-violet-50 text-violet-700',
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

    public function iniciales(): string
    {
        return collect(explode(' ', trim($this->contacto?->nombre ?? '?')))
            ->filter()
            ->reject(fn ($p) => str_ends_with($p, '.'))
            ->take(2)
            ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))
            ->implode('');
    }
}
