<?php

namespace Tests\Feature;

use App\Mail\ReciboPagoMail;
use App\Models\ConfiguracionJunta;
use App\Models\Medidor;
use App\Models\Pago;
use App\Models\Planilla;
use App\Models\Recibo;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminFase3Test extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        return User::where('email', 'admin@kawsayyaku.ec')->firstOrFail();
    }

    private function planillaPendienteDe(Medidor $medidor): Planilla
    {
        return $medidor->planillas()->where('estado', 'Pendiente')->first()
            ?? Planilla::create([
                'medidor_id' => $medidor->id,
                'periodo' => '2099-' . str_pad((string) random_int(1, 12), 2, '0', STR_PAD_LEFT),
                'lectura_anterior' => 100,
                'lectura_actual' => 115,
                'consumo_m3' => 15,
                'valor_total' => 3.00,
                'fecha_emision' => now()->toDateString(),
                'fecha_vencimiento' => now()->addDays(15)->toDateString(),
                'estado' => 'Pendiente',
            ]);
    }

    public function test_admin_dashboard_shows_real_kpis_and_navigation(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Panel de Control Administrativo');
        $response->assertSee('Recaudado este mes');
        $response->assertSee('Pendiente de cobro');
        $response->assertSee('Validar Pagos');
        $response->assertSee('Planillas y Lecturas');
        $response->assertSee('Socios y Medidores');
        $response->assertSee('Cobro en Ventanilla');
        $response->assertSee('Configuración Junta');
    }

    public function test_socio_cannot_access_admin_endpoints(): void
    {
        $socio = User::where('cedula', '1500452101')->firstOrFail();

        $this->actingAs($socio)->get(route('admin.pagos.index'))->assertForbidden();
        $this->actingAs($socio)->get(route('admin.ventanilla.index'))->assertForbidden();
        $this->actingAs($socio)->get(route('admin.socios.index'))->assertForbidden();
        $this->actingAs($socio)->get(route('admin.planillas.index'))->assertForbidden();
        $this->actingAs($socio)->get(route('admin.configuracion.edit'))->assertForbidden();
    }

    public function test_admin_can_approve_payment_generate_sequential_pdf_and_send_email(): void
    {
        Storage::fake('public');
        Mail::fake();

        $admin = $this->admin();
        $medidor = Medidor::where('codigo_medidor', 'MED-001')->firstOrFail();
        $planilla = $this->planillaPendienteDe($medidor);

        $comprobantePath = UploadedFile::fake()
            ->create('comprobante.jpg', 200, 'image/jpeg')
            ->store('comprobantes', 'public');

        $pago = Pago::create([
            'planilla_id' => $planilla->id,
            'metodo_pago' => 'Transferencia',
            'numero_referencia' => 'TRF-FASE3-001',
            'banco_origen' => 'Banco Pichincha',
            'comprobante_path' => $comprobantePath,
            'estado_validacion' => 'En verificación',
            'fecha_pago' => now(),
        ]);
        $planilla->update(['estado' => 'En verificación']);

        $this->actingAs($admin)
            ->get(route('admin.pagos.comprobante', $pago))
            ->assertOk();

        $response = $this->actingAs($admin)
            ->post(route('admin.pagos.aprobar', $pago));

        $response->assertRedirect(route('admin.pagos.index'));
        $response->assertSessionHas('success');

        $pago->refresh();
        $planilla->refresh();

        $this->assertSame('Aprobado', $pago->estado_validacion);
        $this->assertSame($admin->id, $pago->validado_por);
        $this->assertSame('Cancelado', $planilla->estado);

        $recibo = Recibo::where('pago_id', $pago->id)->firstOrFail();
        $this->assertMatchesRegularExpression('/^REC-\d{4}-\d{4}$/', $recibo->numero_recibo);
        $this->assertTrue($recibo->enviado_correo);

        Storage::disk('public')->assertExists($recibo->pdf_path);
        $this->assertStringStartsWith('%PDF', Storage::disk('public')->get($recibo->pdf_path));

        Mail::assertSent(ReciboPagoMail::class, function (ReciboPagoMail $mail) use ($medidor, $recibo): bool {
            return $mail->hasTo($medidor->user->email)
                && $mail->recibo->id === $recibo->id
                && count($mail->attachments()) === 1;
        });
    }

    public function test_admin_approval_succeeds_even_if_socio_has_no_email(): void
    {
        Storage::fake('public');
        Mail::fake();

        $socioSinEmail = User::where('cedula', '1500452105')->firstOrFail();
        $planilla = $this->planillaPendienteDe($socioSinEmail->medidores()->firstOrFail());

        $pago = Pago::create([
            'planilla_id' => $planilla->id,
            'metodo_pago' => 'Deposito',
            'numero_referencia' => 'DEP-FASE3-002',
            'banco_origen' => 'BanEcuador',
            'estado_validacion' => 'En verificación',
            'fecha_pago' => now(),
        ]);
        $planilla->update(['estado' => 'En verificación']);

        $response = $this->actingAs($this->admin())
            ->post(route('admin.pagos.aprobar', $pago));

        $response->assertRedirect(route('admin.pagos.index'));
        $response->assertSessionHas('success');

        $recibo = Recibo::where('pago_id', $pago->id)->firstOrFail();
        $this->assertFalse($recibo->enviado_correo);
        Storage::disk('public')->assertExists($recibo->pdf_path);
        Mail::assertNothingSent();
    }

    public function test_admin_can_reject_payment_with_required_observation(): void
    {
        $medidor = Medidor::where('codigo_medidor', 'MED-003')->firstOrFail();
        $planilla = $this->planillaPendienteDe($medidor);

        $pago = Pago::create([
            'planilla_id' => $planilla->id,
            'metodo_pago' => 'Transferencia',
            'numero_referencia' => 'TRF-RECHAZAR-01',
            'banco_origen' => 'Banco Guayaquil',
            'estado_validacion' => 'En verificación',
            'fecha_pago' => now(),
        ]);
        $planilla->update(['estado' => 'En verificación']);

        // Sin motivo obligatorio debe fallar validación
        $this->actingAs($this->admin())
            ->post(route('admin.pagos.rechazar', $pago), ['observacion_admin' => ''])
            ->assertSessionHasErrors('observacion_admin')
            ->assertSessionHas('open_reject_modal_pago_id', $pago->id);

        // Con motivo obligatorio debe rechazar
        $response = $this->actingAs($this->admin())
            ->post(route('admin.pagos.rechazar', $pago), [
                'observacion_admin' => 'Comprobante borroso, vuelve a subirlo legible.',
            ]);

        $response->assertRedirect(route('admin.pagos.index'));
        $response->assertSessionHas('success');

        $this->assertSame('Rechazado', $pago->fresh()->estado_validacion);
        $this->assertSame('Comprobante borroso, vuelve a subirlo legible.', $pago->fresh()->observacion_admin);
        $this->assertSame('Rechazado', $planilla->fresh()->estado);

        // Y en la consulta pública se muestra la observación
        $this->get('/?q=MED-003')
            ->assertOk()
            ->assertSee('Comprobante borroso, vuelve a subirlo legible.');
    }

    public function test_admin_cash_desk_collection_generates_receipt_pdf_immediately(): void
    {
        Storage::fake('public');
        Mail::fake();

        $admin = $this->admin();
        $medidor = Medidor::where('codigo_medidor', 'MED-001')->firstOrFail();
        $planilla = $this->planillaPendienteDe($medidor);

        $response = $this->actingAs($admin)
            ->post(route('admin.ventanilla.cobrar', $planilla), [
                'q' => 'MED-001',
            ]);

        $response->assertRedirect(route('admin.ventanilla.index', ['q' => 'MED-001']));
        $response->assertSessionHas('success');
        $response->assertSessionHas('recibo_emitido_id');

        $this->assertSame('Cancelado', $planilla->fresh()->estado);

        $pago = Pago::where('planilla_id', $planilla->id)->latest('id')->firstOrFail();
        $this->assertSame('Efectivo', $pago->metodo_pago);
        $this->assertSame('Aprobado', $pago->estado_validacion);
        $this->assertSame($admin->id, $pago->validado_por);

        $recibo = Recibo::where('pago_id', $pago->id)->firstOrFail();
        Storage::disk('public')->assertExists($recibo->pdf_path);
        Mail::assertSent(ReciboPagoMail::class);
    }

    public function test_admin_can_crud_socios_medidores_emit_planillas_and_update_junta(): void
    {
        $admin = $this->admin();

        // 1. Crear socio con medidor inicial
        $this->actingAs($admin)->post(route('admin.socios.store'), [
            'name' => 'Luis Alberto Aguinda Shiguango',
            'cedula' => '1500998877',
            'email' => 'luis.aguinda@kawsayyaku.ec',
            'telefono' => '0998877665',
            'direccion_sector' => 'Barrio San Carlos - Muyuna',
            'codigo_medidor' => 'MED-099',
            'numero_serie' => 'KY-2026-0099',
            'estado_medidor' => 'activo',
        ])->assertRedirect();

        $socio = User::where('cedula', '1500998877')->firstOrFail();
        $medidor = Medidor::where('codigo_medidor', 'MED-099')->firstOrFail();
        $this->assertSame($socio->id, $medidor->user_id);

        // 2. Emitir planilla con cálculo automático: 20 m3 -> $3.00 + (5 * $0.35) = $4.75
        $this->actingAs($admin)->post(route('admin.planillas.store'), [
            'medidor_id' => $medidor->id,
            'periodo' => '2026-12',
            'lectura_anterior' => 10,
            'lectura_actual' => 30,
            'fecha_emision' => '2026-12-14',
            'fecha_vencimiento' => '2026-12-29',
            'tarifa_base' => '3.00',
            'metros_base' => 15,
            'valor_m3_adicional' => '0.35',
        ])->assertRedirect(route('admin.planillas.index'));

        $planilla = Planilla::where('medidor_id', $medidor->id)->where('periodo', '2026-12')->firstOrFail();
        $this->assertSame(20, $planilla->consumo_m3);
        $this->assertSame('4.75', $planilla->valor_total);
        $this->assertSame('Pendiente', $planilla->estado);

        // 3. Actualizar configuración de la junta
        $this->actingAs($admin)->put(route('admin.configuracion.update'), [
            'nombre_junta' => 'JAAP Kawsay Yaku Actualizada',
            'ruc' => '1591702456001',
            'direccion' => 'San Juan de Muyuna, Tena',
            'banco_nombre' => 'BanEcuador',
            'tipo_cuenta' => 'Cuenta de Ahorros',
            'numero_cuenta' => '4000123456',
            'titular_cuenta' => 'JAAP Kawsay Yaku',
            'correo_contacto' => 'tesoreria@kawsayyaku.ec',
        ])->assertRedirect(route('admin.configuracion.edit'));

        $this->assertSame('BanEcuador', ConfiguracionJunta::firstOrFail()->banco_nombre);
    }
}
