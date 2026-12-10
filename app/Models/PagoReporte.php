<?php

namespace App\Models;

use App\Traits\Multitenantable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PagoReporte extends Model
{
    use HasFactory, SoftDeletes, Multitenantable;

    protected $table = 'pago_reportes';

    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_APROBADO = 'aprobado';
    public const ESTADO_RECHAZADO = 'rechazado';

    protected $fillable = [
        'cliente_id',
        'contrato_id',
        'plan_pago_id',
        'cuenta_bancaria_id',
        'cuotas_cubiertas',
        'empresa_id',
        'sucursal_id',
        'metodo_pago',
        'banco_origen',
        'referencia',
        'monto_usd',
        'monto_bs',
        'tasa_cambio',
        'fecha_pago',
        'comprobante_path',
        'notas',
        'estado',
        'motivo_rechazo',
        'pago_id',
        'revisado_por',
        'revisado_at',
    ];

    protected $casts = [
        'monto_usd' => 'decimal:2',
        'monto_bs' => 'decimal:2',
        'tasa_cambio' => 'decimal:4',
        'fecha_pago' => 'date',
        'revisado_at' => 'datetime',
        'cuotas_cubiertas' => 'integer',
    ];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function contrato(): BelongsTo
    {
        return $this->belongsTo(Contrato::class);
    }

    public function planPago(): BelongsTo
    {
        return $this->belongsTo(PlanPago::class, 'plan_pago_id');
    }

    public function cuentaBancaria(): BelongsTo
    {
        return $this->belongsTo(CuentaBancaria::class, 'cuenta_bancaria_id');
    }

    public function pago(): BelongsTo
    {
        return $this->belongsTo(Pago::class);
    }

    public function revisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revisado_por');
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class);
    }

    public function getComprobanteUrlAttribute(): ?string
    {
        if (!$this->comprobante_path) {
            return null;
        }

        return asset('storage/' . ltrim(str_replace('\\', '/', $this->comprobante_path), '/'));
    }
}
