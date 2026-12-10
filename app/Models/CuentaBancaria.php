<?php

namespace App\Models;

use App\Traits\Multitenantable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CuentaBancaria extends Model
{
    use HasFactory, Multitenantable;

    protected $table = 'cuentas_bancarias';

    public const METODO_PAGO_MOVIL = 'pago_movil';
    public const METODO_TRANSFERENCIA = 'transferencia';

    protected $fillable = [
        'empresa_id',
        'sucursal_id',
        'metodo_pago',
        'banco',
        'codigo_banco',
        'titular',
        'rif',
        'telefono',
        'numero_cuenta',
        'tipo_cuenta',
        'activo',
        'notas',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class);
    }

    public function scopeActivas($query)
    {
        return $query->where('activo', true);
    }

    public function getMetodoLabelAttribute(): string
    {
        return match ($this->metodo_pago) {
            self::METODO_PAGO_MOVIL => 'Pago Móvil',
            self::METODO_TRANSFERENCIA => 'Transferencia',
            default => ucfirst((string) $this->metodo_pago),
        };
    }
}
