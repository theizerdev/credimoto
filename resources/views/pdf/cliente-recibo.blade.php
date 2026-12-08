<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Recibo {{ $pago->numero_completo }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #1f2937;
            margin: 24px;
        }
        .header {
            border-bottom: 2px solid #2563eb;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .company-name {
            font-size: 18px;
            font-weight: bold;
            color: #111827;
        }
        .muted {
            color: #6b7280;
            font-size: 11px;
        }
        .receipt-badge {
            text-align: right;
        }
        .receipt-number {
            font-size: 16px;
            font-weight: bold;
            color: #2563eb;
        }
        .box {
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 12px;
            margin-bottom: 16px;
            background: #f9fafb;
        }
        .info-table, .items-table, .totals-table {
            width: 100%;
            border-collapse: collapse;
        }
        .info-table td {
            padding: 3px 6px;
            vertical-align: top;
        }
        .items-table th {
            background: #eff6ff;
            color: #1e3a8a;
            text-align: left;
            padding: 8px;
            border-bottom: 1px solid #bfdbfe;
            font-size: 11px;
            text-transform: uppercase;
        }
        .items-table td {
            padding: 8px;
            border-bottom: 1px solid #e5e7eb;
        }
        .text-right {
            text-align: right;
        }
        .totals-table td {
            padding: 5px 8px;
        }
        .total-row {
            font-size: 14px;
            font-weight: bold;
            color: #111827;
            border-top: 2px solid #d1d5db;
        }
        .footer {
            margin-top: 28px;
            text-align: center;
            font-size: 10px;
            color: #6b7280;
            border-top: 1px dashed #d1d5db;
            padding-top: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td>
                    <div class="company-name">{{ $empresa->razon_social ?? 'CrediMoto' }}</div>
                    @if(!empty($empresa?->documento))
                        <div class="muted">RIF / Doc: {{ $empresa->documento }}</div>
                    @endif
                    @if(!empty($sucursal?->nombre))
                        <div class="muted">Sucursal: {{ $sucursal->nombre }}</div>
                    @endif
                    @if(!empty($sucursal?->direccion))
                        <div class="muted">{{ $sucursal->direccion }}</div>
                    @endif
                    @if(!empty($sucursal?->telefono ?: $empresa?->telefono))
                        <div class="muted">Tel: {{ $sucursal?->telefono ?: $empresa?->telefono }}</div>
                    @endif
                </td>
                <td class="receipt-badge">
                    <div class="muted">COMPROBANTE DE PAGO</div>
                    <div class="receipt-number">{{ $pago->numero_completo }}</div>
                    <div class="muted">Fecha: {{ $pago->fecha?->format('d/m/Y') }}</div>
                    <div class="muted">Estado: {{ ucfirst($pago->estado) }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="box">
        <table class="info-table">
            <tr>
                <td><strong>Cliente:</strong> {{ $cliente->nombre_completo }}</td>
                <td><strong>Documento:</strong> {{ $cliente->tipo_documento ?? 'CI' }} {{ $cliente->documento }}</td>
            </tr>
            <tr>
                <td><strong>Método de pago:</strong> {{ ucfirst(str_replace('_', ' ', $pago->metodo_pago ?? 'N/A')) }}</td>
                <td><strong>Referencia:</strong> {{ $pago->referencia ?: 'N/A' }}</td>
            </tr>
        </table>
    </div>

    <table class="items-table">
        <thead>
            <tr>
                <th>Descripción</th>
                <th class="text-right">Cant.</th>
                <th class="text-right">Precio Unit.</th>
                <th class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @forelse($pago->detalles as $detalle)
                <tr>
                    <td>
                        {{ $detalle->descripcion ?: ($detalle->conceptoPago?->nombre ?? 'Pago de cuota') }}
                        @if($detalle->planPago)
                            <div class="muted">
                                Contrato {{ $detalle->planPago->contrato?->numero_contrato ?? '' }} — Cuota #{{ $detalle->planPago->numero_cuota }}
                            </div>
                        @endif
                    </td>
                    <td class="text-right">{{ number_format((float) $detalle->cantidad, 2) }}</td>
                    <td class="text-right">${{ number_format((float) $detalle->precio_unitario, 2) }}</td>
                    <td class="text-right">${{ number_format((float) $detalle->subtotal, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="muted">Pago registrado sin detalles desglosados.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="totals-table" style="margin-top: 16px;">
        <tr>
            <td style="width: 65%;"></td>
            <td>Subtotal (USD):</td>
            <td class="text-right">${{ number_format((float) $pago->subtotal, 2) }}</td>
        </tr>
        @if((float) $pago->descuento > 0)
            <tr>
                <td></td>
                <td>Descuento (USD):</td>
                <td class="text-right">-${{ number_format((float) $pago->descuento, 2) }}</td>
            </tr>
        @endif
        <tr class="total-row">
            <td></td>
            <td>Total Pagado (USD):</td>
            <td class="text-right">${{ number_format((float) $pago->total, 2) }}</td>
        </tr>
        @if($pago->tasa_cambio)
            <tr>
                <td></td>
                <td class="muted">Tasa BCV aplicada:</td>
                <td class="text-right muted">{{ number_format((float) $pago->tasa_cambio, 4) }} Bs/USD</td>
            </tr>
        @endif
        @if($pago->total_bolivares)
            <tr>
                <td></td>
                <td><strong>Equivalente (Bs):</strong></td>
                <td class="text-right"><strong>Bs {{ number_format((float) $pago->total_bolivares, 2) }}</strong></td>
            </tr>
        @endif
    </table>

    <div class="footer">
        Documento generado electrónicamente por el portal de clientes el {{ now()->format('d/m/Y H:i') }}.
    </div>
</body>
</html>
