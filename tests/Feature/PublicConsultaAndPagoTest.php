<?php

namespace Tests\Feature;

use App\Models\ConfiguracionJunta;
use App\Models\Medidor;
use App\Models\Pago;
use App\Models\Planilla;
use App\Models\Recibo;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PublicConsultaAndPagoTest extends TestCase
{
    use DatabaseTransactions;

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

    public function test_public_homepage_has_required_seo_head_and_login_link(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('<title>Kawsay Yaku - Consulta y Pago de Agua Potable</title>', false);
        $response->assertSee('<meta name="description"', false);
        $response->assertSee('images/logo-kawsay-yaku.png', false);
        $response->assertSee('Acceso Administrativo / Socios');
        $response->assertSee(route('login'), false);

        $this->get('/login')
            ->assertOk()
            ->assertSee('images/logo-kawsay-yaku.png', false);
    }

    public function test_public_lookup_by_codigo_medidor_shows_socio_and_planillas(): void
    {
        $medidor = Medidor::where('codigo_medidor', 'MED-001')->firstOrFail();
        $this->planillaPendienteDe($medidor);

        $response = $this->get('/?q=med-001');

        $response->assertOk();
        $response->assertSee('Rosa Elena Andi Shiguango');
        $response->assertSee('Centro Poblado - San Juan de Muyuna');
        $response->assertSee('MED-001');
        $response->assertSee('Pendiente');
        $response->assertSee('Cancelado');
        $response->assertSee('Reportar pago por transferencia / depósito');
        $response->assertSee('Banco Pichincha');
        $response->assertSee('2100194857');
    }

    public function test_public_lookup_by_cedula_without_email_works_and_requires_no_login(): void
    {
        $response = $this->get('/?q=1500452105');

        $response->assertOk();
        $response->assertSee('Narcisa del Pilar Tanguila Licuy');
        $response->assertSee('Sector La Esperanza - Muyuna');
        $response->assertSee('MED-005');
        $response->assertSee('Pendiente');
    }

    public function test_public_lookup_with_unknown_term_shows_friendly_alert(): void
    {
        $response = $this->get('/?q=MED-999');

        $response->assertOk();
        $response->assertSee('No se encontraron registros');
    }

    public function test_rejected_planilla_displays_admin_observation(): void
    {
        $medidor = Medidor::where('codigo_medidor', 'MED-001')->firstOrFail();
        $planilla = $this->planillaPendienteDe($medidor);

        $planilla->update(['estado' => 'Rechazado']);
        Pago::create([
            'planilla_id' => $planilla->id,
            'metodo_pago' => 'Transferencia',
            'numero_referencia' => 'REF-RECHAZO-01',
            'banco_origen' => 'BanEcuador',
            'estado_validacion' => 'Rechazado',
            'observacion_admin' => 'El comprobante estaba borroso y no coincide el monto.',
            'fecha_pago' => now(),
        ]);

        $response = $this->get('/?q=MED-001');

        $response->assertOk();
        $response->assertSee('Rechazado');
        $response->assertSee('El comprobante estaba borroso y no coincide el monto.');
    }

    public function test_socio_without_email_can_report_payment_and_saves_email_and_file(): void
    {
        Storage::fake('public');

        $socio = User::where('cedula', '1500452105')->firstOrFail();
        $this->assertNull($socio->email);

        $planilla = $this->planillaPendienteDe($socio->medidores()->firstOrFail());
        $archivo = UploadedFile::fake()->create('comprobante.pdf', 512, 'application/pdf');

        $response = $this->post(route('planillas.reportar-pago', $planilla), [
            'origen' => 'publico',
            'q' => '1500452105',
            'metodo_pago' => 'Transferencia',
            'banco_origen' => 'BanEcuador',
            'numero_referencia' => 'TRF-BE-20261214-01',
            'email' => 'narcisa.tanguila@kawsayyaku.ec',
            'comprobante' => $archivo,
        ]);

        $response->assertRedirect(route('public.consulta', ['q' => '1500452105']));
        $response->assertSessionHas('success');

        $this->assertSame('narcisa.tanguila@kawsayyaku.ec', $socio->fresh()->email);
        $this->assertSame('En verificación', $planilla->fresh()->estado);

        $pago = Pago::where('numero_referencia', 'TRF-BE-20261214-01')->firstOrFail();
        $this->assertSame('En verificación', $pago->estado_validacion);
        $this->assertStringStartsWith('comprobantes/', $pago->comprobante_path);
        Storage::disk('public')->assertExists($pago->comprobante_path);
    }

    public function test_duplicate_reference_number_and_oversized_file_are_rejected(): void
    {
        Storage::fake('public');

        $medidor = Medidor::where('codigo_medidor', 'MED-001')->firstOrFail();
        $planilla = $this->planillaPendienteDe($medidor);

        $pagoExistente = Pago::whereNotNull('numero_referencia')->firstOrFail();

        $responseDup = $this->post(route('planillas.reportar-pago', $planilla), [
            'origen' => 'publico',
            'q' => 'MED-001',
            'metodo_pago' => 'Deposito',
            'banco_origen' => 'Banco Pichincha',
            'numero_referencia' => $pagoExistente->numero_referencia,
            'email' => 'rosa.andi@kawsayyaku.ec',
            'comprobante' => UploadedFile::fake()->create('comprobante.jpg', 200, 'image/jpeg'),
        ]);

        $responseDup->assertSessionHasErrors('numero_referencia');
        $responseDup->assertSessionHas('open_modal_planilla_id', $planilla->id);

        $responseBig = $this->post(route('planillas.reportar-pago', $planilla), [
            'origen' => 'publico',
            'q' => 'MED-001',
            'metodo_pago' => 'Transferencia',
            'banco_origen' => 'Banco Pichincha',
            'numero_referencia' => 'TRF-UNICA-99999',
            'email' => 'rosa.andi@kawsayyaku.ec',
            'comprobante' => UploadedFile::fake()->create('grande.pdf', 4096, 'application/pdf'),
        ]);

        $responseBig->assertSessionHasErrors('comprobante');
        $this->assertSame('Pendiente', $planilla->fresh()->estado);
    }

    public function test_socio_dashboard_shows_planillas_and_receipt_download_generates_pdf(): void
    {
        Storage::fake('public');

        $socio = User::where('cedula', '1500452101')->firstOrFail();
        $recibo = $socio->planillas()
            ->where('planillas.estado', 'Cancelado')
            ->firstOrFail()
            ->pagoAprobado
            ->recibo;

        $this->actingAs($socio)
            ->get(route('socio.dashboard'))
            ->assertOk()
            ->assertSee('Portal del Socio')
            ->assertSee('MED-001')
            ->assertSee('Descargar Recibo PDF');

        // Invitado sin firma no puede descargar
        auth()->logout();
        $this->get(route('recibos.descargar', $recibo))->assertForbidden();

        // Otro socio tampoco puede descargar un recibo ajeno
        $otroSocio = User::where('cedula', '1500452102')->firstOrFail();
        $this->actingAs($otroSocio)
            ->get(route('recibos.descargar', $recibo))
            ->assertForbidden();

        // Con URL firmada pública (consulta ciudadana) sí se genera y descarga el PDF
        auth()->logout();
        $signedUrl = URL::signedRoute('recibos.descargar', ['recibo' => $recibo]);
        $pdfResponse = $this->get($signedUrl);

        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('content-type', 'application/pdf');
        Storage::disk('public')->assertExists($recibo->pdf_path);
        $this->assertStringStartsWith('%PDF', Storage::disk('public')->get($recibo->pdf_path));
    }
}
