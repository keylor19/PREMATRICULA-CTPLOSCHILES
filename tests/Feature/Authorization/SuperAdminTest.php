<?php

namespace Tests\Feature\Authorization;

use App\Models\Estudiante;
use App\Models\Periodo;
use App\Models\Prematricula;
use App\Models\SolicitudBeca;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Solo el superadmin puede borrar un período de matrícula
 * (App\Http\Middleware\EsSuperAdmin, aplicado a la ruta periodos.destroy).
 * Un admin normal conserva el resto de sus permisos de siempre.
 */
class SuperAdminTest extends TestCase
{
    use RefreshDatabase;

    private function periodoSinMatriculas(): Periodo
    {
        return Periodo::create([
            'anio' => now()->year, 'nombre' => 'Período de prueba',
            'fecha_inicio' => now()->subDay(), 'fecha_fin' => now()->addDay(), 'activo' => false,
        ]);
    }

    public function test_admin_normal_no_puede_borrar_un_periodo(): void
    {
        $admin = User::factory()->admin()->create();
        $periodo = $this->periodoSinMatriculas();

        $response = $this->actingAs($admin)->delete("/admin/periodos/{$periodo->id}");

        $response->assertForbidden();
        $this->assertDatabaseHas('periodos', ['id' => $periodo->id]);
    }

    public function test_superadmin_si_puede_borrar_un_periodo_sin_matriculas(): void
    {
        $superadmin = User::factory()->superAdmin()->create();
        $periodo = $this->periodoSinMatriculas();

        $response = $this->actingAs($superadmin)->delete("/admin/periodos/{$periodo->id}", ['confirmacion' => 'Período de prueba']);

        $response->assertRedirect();
        $this->assertDatabaseMissing('periodos', ['id' => $periodo->id]);
    }

    public function test_docente_no_puede_borrar_un_periodo(): void
    {
        $docente = User::factory()->docente()->create();
        $periodo = $this->periodoSinMatriculas();

        $response = $this->actingAs($docente)->delete("/admin/periodos/{$periodo->id}");

        $response->assertForbidden();
    }

    public function test_superadmin_conserva_todos_los_permisos_de_admin(): void
    {
        $superadmin = User::factory()->superAdmin()->create();

        $this->actingAs($superadmin)->get('/admin/dashboard')->assertOk();
        $this->actingAs($superadmin)->get('/admin/docentes')->assertOk();
        $this->actingAs($superadmin)->get('/admin/periodos')->assertOk();
    }

    public function test_boton_eliminar_periodo_solo_aparece_para_superadmin(): void
    {
        $admin = User::factory()->admin()->create();
        $superadmin = User::factory()->superAdmin()->create();
        $this->periodoSinMatriculas();

        $this->actingAs($admin)->get('/admin/periodos')->assertDontSee('Eliminar');
        $this->actingAs($superadmin)->get('/admin/periodos')->assertSee('Eliminar');
    }

    public function test_no_se_puede_crear_una_cuenta_superadmin_desde_el_formulario_de_docentes(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post('/admin/docentes', [
            'name' => 'Intento', 'email' => 'intento@example.test',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'rol' => 'superadmin',
        ]);

        $response->assertSessionHasErrors('rol');
        $this->assertDatabaseMissing('users', ['email' => 'intento@example.test']);
    }

    public function test_un_admin_normal_no_puede_eliminar_la_cuenta_del_superadmin(): void
    {
        $admin = User::factory()->admin()->create();
        $superadmin = User::factory()->superAdmin()->create();

        $response = $this->actingAs($admin)->delete("/admin/docentes/{$superadmin->id}");

        $response->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $superadmin->id]);
    }

    /** Período con dos estudiantes: uno solo está en este período y el otro también en otro. */
    private function periodoConMatriculas(User $usuario): array
    {
        $periodo = $this->periodoSinMatriculas();
        $otroPeriodo = Periodo::create([
            'anio' => now()->year + 1, 'nombre' => 'Otro período',
            'fecha_inicio' => now()->addYear(), 'fecha_fin' => now()->addYear()->addDay(), 'activo' => false,
        ]);

        $matricular = function (Periodo $p, Estudiante $est, Tutor $tutor) use ($usuario) {
            $m = Prematricula::create([
                'codigo' => Prematricula::generarCodigo(), 'user_id' => $usuario->id, 'periodo_id' => $p->id,
                'estudiante_id' => $est->id, 'tutor_id' => $tutor->id,
                'colegio_procedencia' => 'X', 'anio_cursado_anterior' => '2024',
            ]);
            $m->tutores()->attach($tutor->id, ['principal' => true, 'orden' => 1]);
            return $m;
        };

        $tutor = Tutor::create([
            'user_id' => $usuario->id, 'nombre_completo' => 'T', 'relacion' => 'Madre',
            'cedula' => '888888888', 'telefono_principal' => '88888888', 'email' => 't@example.test',
        ]);
        $soloAqui = Estudiante::create(['nombre' => 'Solo', 'apellido' => 'Aquí', 'cedula' => '999999999', 'fecha_nacimiento' => '2010-01-01', 'direccion' => 'X']);
        $enAmbos = Estudiante::create(['nombre' => 'En', 'apellido' => 'Ambos', 'cedula' => '777777777', 'fecha_nacimiento' => '2010-01-01', 'direccion' => 'X']);

        $m1 = $matricular($periodo, $soloAqui, $tutor);
        $matricular($periodo, $enAmbos, $tutor);
        $otra = $matricular($otroPeriodo, $enAmbos, $tutor);
        SolicitudBeca::create(['estudiante_id' => $soloAqui->id, 'periodo_id' => $periodo->id, 'prematricula_id' => $m1->id, 'tipo' => 'comedor', 'datos' => []]);

        return compact('periodo', 'otroPeriodo', 'tutor', 'soloAqui', 'enAmbos', 'otra');
    }

    public function test_superadmin_borra_el_periodo_completo_con_sus_matriculas_y_conserva_lo_de_otros_periodos(): void
    {
        $superadmin = User::factory()->superAdmin()->create();
        $e = $this->periodoConMatriculas($superadmin);

        $this->actingAs($superadmin)
            ->delete("/admin/periodos/{$e['periodo']->id}", ['confirmacion' => 'Período de prueba'])
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('periodos', ['id' => $e['periodo']->id]);
        $this->assertSame(0, Prematricula::where('periodo_id', $e['periodo']->id)->count());
        $this->assertSame(0, SolicitudBeca::count());
        $this->assertNull($e['soloAqui']->fresh(), 'el estudiante que solo estaba en este período se elimina');
        // Lo que pertenece también a otro período se conserva intacto.
        $this->assertNotNull($e['enAmbos']->fresh());
        $this->assertNotNull($e['tutor']->fresh());
        $this->assertNotNull($e['otra']->fresh());
    }

    public function test_no_borra_el_periodo_sin_escribir_su_nombre_exacto(): void
    {
        $superadmin = User::factory()->superAdmin()->create();
        $e = $this->periodoConMatriculas($superadmin);

        foreach ([[], ['confirmacion' => 'otro nombre']] as $datos) {
            $this->actingAs($superadmin)->delete("/admin/periodos/{$e['periodo']->id}", $datos)
                ->assertSessionHas('error');
        }

        $this->assertDatabaseHas('periodos', ['id' => $e['periodo']->id]);
        $this->assertSame(3, Prematricula::count());
    }

    public function test_no_borra_un_periodo_activo(): void
    {
        $superadmin = User::factory()->superAdmin()->create();
        $periodo = $this->periodoSinMatriculas();
        $periodo->update(['activo' => true]);

        $this->actingAs($superadmin)->delete("/admin/periodos/{$periodo->id}", ['confirmacion' => 'Período de prueba'])
            ->assertSessionHas('error');

        $this->assertDatabaseHas('periodos', ['id' => $periodo->id]);
    }

    public function test_admin_normal_no_puede_borrar_un_periodo_con_matriculas_aunque_confirme(): void
    {
        $admin = User::factory()->admin()->create();
        $e = $this->periodoConMatriculas($admin);

        $this->actingAs($admin)->delete("/admin/periodos/{$e['periodo']->id}", ['confirmacion' => 'Período de prueba'])
            ->assertForbidden();

        $this->assertSame(3, Prematricula::count());
    }
}
