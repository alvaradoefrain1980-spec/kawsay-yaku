<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Recibo {{ $recibo->numero_recibo }}</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1e293b; line-height: 1.5; margin: 0; padding: 20px; background-color: #f8fafc;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 24px;">
        <h2 style="color: #0f766e; margin-top: 0;">{{ $junta->nombre_junta ?? 'JAAP Kawsay Yaku' }}</h2>
        <p>Estimado/a <strong>{{ $socio->name }}</strong>,</p>
        <p>
            Confirmamos que su pago correspondiente al período <strong>{{ $planilla->periodo }}</strong>
            (Medidor <strong>{{ $medidor->codigo_medidor }}</strong>) ha sido aprobado y registrado correctamente.
        </p>

        <table style="width: 100%; border-collapse: collapse; margin: 16px 0; font-size: 14px;">
            <tr>
                <td style="padding: 8px; border: 1px solid #e2e8f0; background: #f8fafc;"><strong>N.° de Recibo</strong></td>
                <td style="padding: 8px; border: 1px solid #e2e8f0;">{{ $recibo->numero_recibo }}</td>
            </tr>
            <tr>
                <td style="padding: 8px; border: 1px solid #e2e8f0; background: #f8fafc;"><strong>Método de pago</strong></td>
                <td style="padding: 8px; border: 1px solid #e2e8f0;">{{ $pago->metodo_pago }} {{ $pago->banco_origen ? "({$pago->banco_origen})" : '' }}</td>
            </tr>
            @if ($pago->numero_referencia)
                <tr>
                    <td style="padding: 8px; border: 1px solid #e2e8f0; background: #f8fafc;"><strong>Referencia</strong></td>
                    <td style="padding: 8px; border: 1px solid #e2e8f0;">{{ $pago->numero_referencia }}</td>
                </tr>
            @endif
            <tr>
                <td style="padding: 8px; border: 1px solid #e2e8f0; background: #f8fafc;"><strong>Consumo</strong></td>
                <td style="padding: 8px; border: 1px solid #e2e8f0;">{{ $planilla->consumo_m3 }} m³ ({{ $planilla->lectura_anterior }} → {{ $planilla->lectura_actual }})</td>
            </tr>
            <tr>
                <td style="padding: 8px; border: 1px solid #e2e8f0; background: #f0fdfa;"><strong>Total pagado</strong></td>
                <td style="padding: 8px; border: 1px solid #e2e8f0; background: #f0fdfa;"><strong>${{ number_format((float) $planilla->valor_total, 2) }}</strong></td>
            </tr>
        </table>

        <p style="font-size: 13px; color: #475569;">
            Adjuntamos su <strong>recibo interno de recaudación en formato PDF</strong>.
        </p>
        <p style="font-size: 12px; color: #64748b; margin-bottom: 0;">
            {{ $junta->direccion ?? 'San Juan de Muyuna, Tena, Ecuador' }}
        </p>
    </div>
</body>
</html>
