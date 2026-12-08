<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MotoUnidadFoto extends Model
{
    protected $fillable = [
        'moto_unidad_id',
        'ruta',
        'descripcion',
        'orden',
    ];

    public function unidad(): BelongsTo
    {
        return $this->belongsTo(MotoUnidad::class, 'moto_unidad_id');
    }

    public function getUrlAttribute(): string
    {
        return asset('storage/' . ltrim(str_replace('\\', '/', $this->ruta), '/'));
    }
}
