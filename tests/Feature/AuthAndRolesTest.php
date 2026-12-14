<?php

namespace Tests\Feature;

use App\Models\ConfiguracionJunta;
use App\Models\Medidor;
use App\Models\Pago;
use App\Models\Planilla;
use App\Models\Recibo;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AuthAndRolesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seeded_models_and_relationships_exist(): void
    {
        $this->assertSame(1, ConfiguracionJunta::count());
        $this->assertSame(1, User::where('role', 'admin')->count());
        $this->assertSame(5, User::where('role', 'socio')->count());
        $this->assertSame(5, Medidor::count());
        $this->assertSame(10, Planilla::count());
        $this->assertGreaterThan(0, Pago::count());
        $this->assertSame(Pago::count(), Recibo::count());

        $medidor = Medidor::where('codigo_medidor', 'MED-001')->firstOrFail();
        $this->assertSame('socio', $medidor->user->role);
        $this->assertCount(2, $medidor->planillas);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/socio/dashboard')->assertRedirect('/login');
    }

    public function test_admin_can_login_and_access_only_admin_dashboard(): void
    {
        $response = $this->post('/login', [
            'login' => 'admin@kawsayyaku.ec',
            'password' => 'Admin1234*',
        ]);

        $response->assertRedirect('/admin/dashboard');
        $this->assertAuthenticated();

        $this->get('/admin/dashboard')->assertOk();
        $this->get('/socio/dashboard')->assertForbidden();
    }

    public function test_socio_can_login_with_cedula_and_access_only_socio_dashboard(): void
    {
        $response = $this->post('/login', [
            'login' => '1500452105',
            'password' => 'Socio1234*',
        ]);

        $response->assertRedirect('/socio/dashboard');
        $this->assertAuthenticated();

        $this->get('/socio/dashboard')->assertOk();
        $this->get('/admin/dashboard')->assertForbidden();
    }

    public function test_invalid_credentials_fail_login(): void
    {
        $response = $this->from('/login')->post('/login', [
            'login' => 'admin@kawsayyaku.ec',
            'password' => 'WrongPassword',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }
}
