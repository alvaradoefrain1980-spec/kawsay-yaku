<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Recibo {{ $recibo->numero_recibo }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #1e293b;
            margin: 24px;
        }
        .header {
            border-bottom: 2px solid #0f766e;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .title {
            font-size: 16px;
            font-weight: bold;
            color: #0f766e;
            margin: 0 0 4px 0;
        }
        .subtitle {
            font-size: 11px;
            color: #475569;
            margin: 0;
        }
        .badge-recibo {
            display: inline-block;
            margin-top: 8px;
            padding: 4px 10px;
            background: #f0fdfa;
            border: 1px solid #0f766e;
            color: #0f766e;
            font-weight: bold;
            font-size: 12px;
        }
        .notice {
            font-size: 10px;
            color: #64748b;
            margin-top: 4px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 7px 9px;
            text-align: left;
        }
        th {
            background-color: #f8fafc;
            color: #0f172a;
            font-weight: bold;
        }
        .text-right {
            text-align: right;
        }
        .total-row td {
            background-color: #f0fdfa;
            font-weight: bold;
            font-size: 13px;
        }
        .footer {
            margin-top: 28px;
            font-size: 10px;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            padding-top: 10px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header">
        @php
            $logoPath = public_path('images/logo-kawsay-yaku.png');
        @endphp
        <table style="border: none; margin-bottom: 6px;">
            <tr>
                @if (file_exists($logoPath))
                    <td style="border: none; padding: 0 12px 0 0; width: 70px; vertical-align: middle;">
                        <img src="{{ $logoPath }}" alt="Logo Kawsay Yaku" style="height: 60px; width: auto;">
                    </td>
                @endif
                <td style="border: none; padding: 0; vertical-align: middle;">
                    <p class="title">{{ $junta->nombre_junta ?? 'Junta Administradora de Agua Potable "Kawsay Yaku"' }}</p>
                    <p class="subtitle">
                        RUC: {{ $junta->ruc ?? 'N/D' }} &middot; {{ $junta->direccion ?? 'San Juan de Muyuna, Tena, Napo' }}
                    </p>
                </td>
            </tr>
        </table>
        <div class="badge-recibo">RECIBO INTERNO DE RECAUDACIÓN N.° {{ $recibo->numero_recibo }}</div>
        <div class="notice">Documento de control interno comunitario (no constituye comprobante electrónico del SRI).</div>
    </div>

    <table>
        <tr>
            <th width="25%">Socio</th>
            <td width="35%">{{ $socio->name }}</td>
            <th width="18%">Cédula</th>
            <td width="22%">{{ $socio->cedula }}</td>
        </tr>
        <tr>
            <th>Sector</th>
            <td>{{ $socio->direccion_sector }}</td>
            <th>Medidor</th>
            <td>{{ $medidor->codigo_medidor }} ({{ $medidor->numero_serie }})</td>
        </tr>
        <tr>
            <th>Método de pago</th>
            <td>{{ $pago->metodo_pago }} {{ $pago->banco_origen ? '— ' . $pago->banco_origen : '' }}</td>
            <th>Fecha de pago</th>
            <td>{{ $pago->fecha_pago?->format('d/m/Y H:i') }}</td>
        </tr>
        @if ($pago->numero_referencia || $pago->validador)
            <tr>
                <th>N.° Referencia</th>
                <td>{{ $pago->numero_referencia ?? 'Pago en ventanilla' }}</td>
                <th>Validado por</th>
                <td>{{ $pago->validador?->name ?? 'Administración' }}</td>
            </tr>
        @endif
    </table>

    <table>
        <thead>
            <tr>
                <th>Período</th>
                <th>Lectura Anterior</th>
                <th>Lectura Actual</th>
                <th>Consumo</th>
                <th class="text-right">Valor</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $planilla->periodo }}</td>
                <td>{{ $planilla->lectura_anterior }} m³</td>
                <td>{{ $planilla->lectura_actual }} m³</td>
                <td>{{ $planilla->consumo_m3 }} m³</td>
                <td class="text-right">${{ number_format((float) $planilla->valor_total, 2) }}</td>
            </tr>
            <tr class="total-row">
                <td colspan="4" class="text-right">TOTAL RECAUDADO</td>
                <td class="text-right">${{ number_format((float) $planilla->valor_total, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        Emitido por {{ $junta->nombre_junta ?? 'JAAP Kawsay Yaku' }} &middot; Correo: {{ $junta->correo_contacto ?? 'contacto@kawsayyaku.ec' }}
    </div>
</body>
</html>
