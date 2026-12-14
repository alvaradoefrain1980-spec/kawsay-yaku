<?php

namespace Database\Seeders;

use App\Models\ConfiguracionJunta;
use App\Models\Medidor;
use App\Models\Pago;
use App\Models\Planilla;
use App\Models\Recibo;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Datos institucionales y bancarios de la Junta
        ConfiguracionJunta::create([
            'nombre_junta' => 'Junta Administradora de Agua Potable "Kawsay Yaku"',
            'ruc' => '1591702456001',
            'direccion' => 'Comunidad San Juan de Muyuna, Parroquia San Juan de Muyuna, Cantón Tena, Provincia de Napo',
            'banco_nombre' => 'Banco Pichincha',
            'tipo_cuenta' => 'Cuenta Corriente',
            'numero_cuenta' => '2100194857',
            'titular_cuenta' => 'JAAP Kawsay Yaku San Juan de Muyuna',
            'correo_contacto' => 'contacto@kawsayyaku.ec',
        ]);

        // Usuario Administrador
        $admin = User::create([
            'name' => 'Administrador Kawsay Yaku',
            'cedula' => '1500100001',
            'email' => 'admin@kawsayyaku.ec',
            'telefono' => '0991234567',
            'direccion_sector' => 'Centro Poblado - San Juan de Muyuna',
            'role' => 'admin',
            'password' => Hash::make('Admin1234*'),
        ]);

        // 5 Socios de prueba de San Juan de Muyuna con medidores MED-001 a MED-005
        $sociosData = [
            [
                'name' => 'Rosa Elena Andi Shiguango',
                'cedula' => '1500452101',
                'email' => 'rosa.andi@kawsayyaku.ec',
                'telefono' => '0987654301',
                'direccion_sector' => 'Centro Poblado - San Juan de Muyuna',
                'codigo_medidor' => 'MED-001',
                'numero_serie' => 'KY-2024-0001',
                'lectura_oct' => 110,
                'lectura_nov' => 126,
                'nov_estado' => 'Pendiente',
            ],
            [
                'name' => 'Carlos Julio Grefa Tapuy',
                'cedula' => '1500452102',
                'email' => 'carlos.grefa@kawsayyaku.ec',
                'telefono' => '0987654302',
                'direccion_sector' => 'Sector Vía a Alto Tena',
                'codigo_medidor' => 'MED-002',
                'numero_serie' => 'KY-2024-0002',
                'lectura_oct' => 84,
                'lectura_nov' => 98,
                'nov_estado' => 'Cancelado',
            ],
            [
                'name' => 'María Lucía Cerda Mamallacta',
                'cedula' => '1500452103',
                'email' => 'maria.cerda@kawsayyaku.ec',
                'telefono' => '0987654303',
                'direccion_sector' => 'Barrio Las Palmas - Muyuna',
                'codigo_medidor' => 'MED-003',
                'numero_serie' => 'KY-2024-0003',
                'lectura_oct' => 145,
                'lectura_nov' => 165,
                'nov_estado' => 'Pendiente',
            ],
            [
                'name' => 'Segundo Manuel Alvarado Chimbo',
                'cedula' => '1500452104',
                'email' => 'segundo.alvarado@kawsayyaku.ec',
                'telefono' => '0987654304',
                'direccion_sector' => 'Sector Río Negro - Muyuna',
                'codigo_medidor' => 'MED-004',
                'numero_serie' => 'KY-2024-0004',
                'lectura_oct' => 62,
                'lectura_nov' => 74,
                'nov_estado' => 'Cancelado',
            ],
            [
                'name' => 'Narcisa del Pilar Tanguila Licuy',
                'cedula' => '1500452105',
                'email' => null,
                'telefono' => '0987654305',
                'direccion_sector' => 'Sector La Esperanza - Muyuna',
                'codigo_medidor' => 'MED-005',
                'numero_serie' => 'KY-2024-0005',
                'lectura_oct' => 95,
                'lectura_nov' => 113,
                'nov_estado' => 'Pendiente',
            ],
        ];

        $reciboCorrelativo = 1;

        foreach ($sociosData as $index => $item) {
            $socio = User::create([
                'name' => $item['name'],
                'cedula' => $item['cedula'],
                'email' => $item['email'],
                'telefono' => $item['telefono'],
                'direccion_sector' => $item['direccion_sector'],
                'role' => 'socio',
                'password' => Hash::make('Socio1234*'),
            ]);

            $medidor = Medidor::create([
                'user_id' => $socio->id,
                'codigo_medidor' => $item['codigo_medidor'],
                'numero_serie' => $item['numero_serie'],
                'estado' => 'activo',
            ]);

            // Planilla anterior (2026-10) - Cancelada para todos
            $consumoOct = 12 + ($index * 2);
            $lecturaAnteriorOct = $item['lectura_oct'] - $consumoOct;
            $valorOct = $this->calcularValorAgua($consumoOct);

            $planillaOct = Planilla::create([
                'medidor_id' => $medidor->id,
                'periodo' => '2026-10',
                'lectura_anterior' => $lecturaAnteriorOct,
                'lectura_actual' => $item['lectura_oct'],
                'consumo_m3' => $consumoOct,
                'valor_total' => $valorOct,
                'fecha_emision' => '2026-11-01',
                'fecha_vencimiento' => '2026-11-15',
                'estado' => 'Cancelado',
            ]);

            $pagoOct = Pago::create([
                'planilla_id' => $planillaOct->id,
                'metodo_pago' => 'Efectivo',
                'numero_referencia' => null,
                'banco_origen' => null,
                'comprobante_path' => null,
                'estado_validacion' => 'Aprobado',
                'observacion_admin' => 'Recaudación en ventanilla de la junta.',
                'validado_por' => $admin->id,
                'fecha_pago' => '2026-11-10 10:15:00',
            ]);

            $numeroReciboOct = sprintf('REC-2026-%04d', $reciboCorrelativo++);

            Recibo::create([
                'pago_id' => $pagoOct->id,
                'numero_recibo' => $numeroReciboOct,
                'pdf_path' => "recibos/{$numeroReciboOct}.pdf",
                'enviado_correo' => ! is_null($socio->email),
            ]);

            // Planilla actual (2026-11) - Pendiente o Cancelada según registro
            $consumoNov = $item['lectura_nov'] - $item['lectura_oct'];
            $valorNov = $this->calcularValorAgua($consumoNov);

            $planillaNov = Planilla::create([
                'medidor_id' => $medidor->id,
                'periodo' => '2026-11',
                'lectura_anterior' => $item['lectura_oct'],
                'lectura_actual' => $item['lectura_nov'],
                'consumo_m3' => $consumoNov,
                'valor_total' => $valorNov,
                'fecha_emision' => '2026-12-01',
                'fecha_vencimiento' => '2026-12-15',
                'estado' => $item['nov_estado'],
            ]);

            if ($item['nov_estado'] === 'Cancelado') {
                $pagoNov = Pago::create([
                    'planilla_id' => $planillaNov->id,
                    'metodo_pago' => 'Transferencia',
                    'numero_referencia' => 'TRF-BP-900' . ($index + 1),
                    'banco_origen' => 'Banco Pichincha',
                    'comprobante_path' => null,
                    'estado_validacion' => 'Aprobado',
                    'observacion_admin' => 'Transferencia verificada en estado de cuenta.',
                    'validado_por' => $admin->id,
                    'fecha_pago' => '2026-12-08 14:30:00',
                ]);

                $numeroReciboNov = sprintf('REC-2026-%04d', $reciboCorrelativo++);

                Recibo::create([
                    'pago_id' => $pagoNov->id,
                    'numero_recibo' => $numeroReciboNov,
                    'pdf_path' => "recibos/{$numeroReciboNov}.pdf",
                    'enviado_correo' => ! is_null($socio->email),
                ]);
            }
        }
    }

    /**
     * Tarifa referencial comunitaria: base $3.00 hasta 10 m3, $0.35 por m3 adicional.
     */
    private function calcularValorAgua(int $consumoM3): float
    {
        if ($consumoM3 <= 10) {
            return 3.00;
        }

        return round(3.00 + (($consumoM3 - 10) * 0.35), 2);
    }
}
