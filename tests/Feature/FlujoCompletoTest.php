<?php

namespace Tests\Feature;

use App\Mail\PrematriculaRecibida;
use App\Models\Carrera;
use App\Models\Modalidad;
use App\Models\Nivel;
use App\Models\Periodo;
use App\Models\Prematricula;
use App\Models\Seccion;
use App\Models\SeccionTaller;
use App\Models\User;
use Database\Seeders\ModalidadSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Recorre el sistema de punta a punta por HTTP, como lo haría una persona
 * en un servidor recién instalado: el admin configura todo desde las
 * pantallas, un docente matricula, el admin revisa/edita/exporta, y al año
 * siguiente el docente ratifica. Cada pantalla visitada debe cargar sin error.
 */
class FlujoCompletoTest extends TestCase
{
    use RefreshDatabase;

    private function sinErrores($response)
    {
        $response->assertSessionHasNoErrors();
        $response->assertSessionMissing('error');
        return $response;
    }

    private function datosEstudiante(array $extra = []): array
    {
        return array_merge([
            'est_nombre' => 'Ana', 'est_apellido' => 'Solís Mora', 'est_cedula' => '208880777',
            'est_nacimiento' => '2012-03-04', 'est_provincia' => 'Alajuela', 'est_canton' => 'Los Chiles',
            'est_distrito' => 'Los Chiles', 'est_poblado' => 'Centro', 'est_adecuacion' => 'No aplica',
            'colegio_procedencia' => 'Escuela Central', 'anio_cursado_anterior' => (string) (now()->year - 1),
            'fisico_cedula' => '1', 'fisico_notas' => '1', 'fisico_cedula_encargado' => '1',
            'tut_nombre' => 'Laura Mora', 'tut_relacion' => 'Madre', 'tut_cedula' => '206660555',
            'tut_telefono' => '88887777', 'tut_email' => 'laura@example.test',
            'tut_provincia' => 'Alajuela', 'tut_canton' => 'Los Chiles', 'tut_distrito' => 'Los Chiles',
            'tut_poblado' => 'Centro', 'principal' => '1',
        ], $extra);
    }

    public function test_flujo_completo_desde_instalacion_hasta_ratificacion(): void
    {
        Mail::fake();
        $this->seed(ModalidadSeeder::class);
        $admin   = User::factory()->superadmin()->create();
        $diurna   = Modalidad::where('nombre', 'Diurna')->firstOrFail();
        $nocturna = Modalidad::where('nombre', 'Nocturna')->firstOrFail();

        // ── Pantallas del admin vacías ──────────────────────────────────
        foreach (['/admin/dashboard', '/admin/configuracion', '/admin/periodos', '/admin/docentes',
                  '/admin/modalidades', '/admin/prematriculas'] as $uri) {
            $this->actingAs($admin)->get($uri)->assertOk();
        }

        // ── Período ─────────────────────────────────────────────────────
        $this->sinErrores($this->actingAs($admin)->post('/admin/periodos', [
            'anio' => now()->year, 'nombre' => 'Matrícula ' . now()->year,
            'fecha_inicio' => now()->subDay()->toDateString(), 'fecha_fin' => now()->addMonth()->toDateString(),
        ]));
        $periodo = Periodo::firstOrFail();
        $this->sinErrores($this->actingAs($admin)->post(route('admin.periodos.activar', $periodo)));
        $this->assertTrue((bool) $periodo->fresh()->activo);

        // ── Configuración Diurna: nivel, secciones, talleres ───────────
        $this->sinErrores($this->actingAs($admin)->post(route('admin.configuracion.nivel'), [
            'modalidad_id' => $diurna->id, 'numero' => '7', 'nombre' => 'Sétimo',
            'seccion_inicio' => 1, 'seccion_fin' => 2,
        ]));
        $nivel7 = Nivel::where('modalidad_id', $diurna->id)->firstOrFail();
        $this->assertSame(2, $nivel7->secciones()->count(), 'debe generar las secciones 7-1 y 7-2');
        $seccion = $nivel7->secciones()->orderBy('numero')->firstOrFail();

        foreach (['A' => 'Turismo', 'B' => 'Informática'] as $grupo => $nombre) {
            $this->sinErrores($this->actingAs($admin)->post(route('admin.configuracion.seccion.taller'), [
                'seccion_id' => $seccion->id, 'grupo' => $grupo, 'nombre' => $nombre, 'capacidad' => 10,
            ]));
        }
        $tallerA = SeccionTaller::where('grupo', 'A')->firstOrFail();
        $tallerB = SeccionTaller::where('grupo', 'B')->firstOrFail();
        $this->sinErrores($this->actingAs($admin)->patch(route('admin.configuracion.seccion.taller.capacidad', $tallerA), ['capacidad' => 12]));
        $this->assertSame(12, $tallerA->fresh()->capacidad);

        // ── Configuración Nocturna: nivel y carrera ────────────────────
        $this->sinErrores($this->actingAs($admin)->post(route('admin.configuracion.nivel'), [
            'modalidad_id' => $nocturna->id, 'numero' => '10', 'nombre' => 'Décimo',
        ]));
        $nivel10 = Nivel::where('modalidad_id', $nocturna->id)->firstOrFail();
        $this->sinErrores($this->actingAs($admin)->post(route('admin.configuracion.carrera'), [
            'nivel_id' => $nivel10->id, 'nombre' => 'Contabilidad', 'capacidad' => 20,
        ]));
        $carrera = Carrera::firstOrFail();
        $this->sinErrores($this->actingAs($admin)->patch(route('admin.configuracion.carrera.capacidad', $carrera), ['capacidad' => 25]));
        $this->sinErrores($this->actingAs($admin)->post(route('admin.configuracion.carrera.toggle', $carrera)));
        $this->assertFalse((bool) $carrera->fresh()->activa);
        $this->sinErrores($this->actingAs($admin)->post(route('admin.configuracion.carrera.toggle', $carrera)));

        foreach ([$diurna, $nocturna] as $m) {
            $this->actingAs($admin)->get('/admin/configuracion?modalidad_id=' . $m->id)->assertOk();
        }

        // ── Docente: crear cuenta y asignar modalidad ──────────────────
        $this->sinErrores($this->actingAs($admin)->post('/admin/docentes', [
            'name' => 'Profe Prueba', 'email' => 'profe@example.test',
            'password' => 'ClaveSegura123', 'password_confirmation' => 'ClaveSegura123', 'rol' => 'docente',
            'modalidades' => [$diurna->id],
        ]));
        $docente = User::where('email', 'profe@example.test')->firstOrFail();
        $this->sinErrores($this->actingAs($admin)->post(route('admin.modalidades.asignar'), [
            'user_id' => $docente->id, 'modalidad_id' => $diurna->id,
        ]));
        $this->assertTrue($docente->modalidades()->whereKey($diurna->id)->exists());

        // ── Docente: matricular ────────────────────────────────────────
        $this->actingAs($docente)->get('/prematricula')->assertOk();
        $this->actingAs($docente)->get('/prematricula/crear')->assertOk()->assertSee('Turismo');

        $this->sinErrores($this->actingAs($docente)->post('/prematricula', $this->datosEstudiante([
            'modalidad_id' => $diurna->id, 'nivel_id' => $nivel7->id,
            'seccion_id' => $seccion->id, 'grupo_taller' => 'A',
            'taller_segunda_opcion_id' => $tallerB->id,
        ])))->assertRedirect(route('prematricula.index'));

        $p = Prematricula::firstOrFail();
        $this->assertSame($periodo->id, $p->periodo_id);
        $this->assertSame(1, $tallerA->fresh()->cuposOcupados());
        Mail::assertQueued(PrematriculaRecibida::class);

        $this->actingAs($docente)->get('/prematricula')->assertOk()->assertSee('Solís');
        $pdf = $this->actingAs($docente)->get(route('prematricula.pdf', $p));
        $pdf->assertOk();
        $this->assertStringContainsString('pdf', strtolower($pdf->headers->get('content-type')));
        $this->sinErrores($this->actingAs($docente)->post(route('prematricula.reenviarCorreo', $p)));

        // El correo de confirmación debe poder armarse de verdad (plantilla + adjunto).
        $html = (new PrematriculaRecibida($p->fresh(), null))->render();
        $this->assertStringContainsString($p->codigo, $html);

        // ── Taller desactivado: deja de ofrecerse y se rechaza ─────────
        $this->sinErrores($this->actingAs($admin)->post(route('admin.configuracion.seccion.taller.toggle', $tallerB)));
        $this->actingAs($docente)->get('/prematricula/crear')->assertOk()->assertDontSee('Informática');
        $this->actingAs($docente)->post('/prematricula', $this->datosEstudiante([
            'est_cedula' => '208880778', 'tut_cedula' => '206660556',
            'modalidad_id' => $diurna->id, 'nivel_id' => $nivel7->id,
            'seccion_id' => $seccion->id, 'grupo_taller' => 'B',
        ]))->assertSessionHasErrors('grupo_taller');
        $this->assertSame(1, Prematricula::count());
        $this->sinErrores($this->actingAs($admin)->post(route('admin.configuracion.seccion.taller.toggle', $tallerB)));

        // ── Admin: revisar, editar, exportar ───────────────────────────
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
        $this->actingAs($admin)->get('/admin/prematriculas')->assertOk()->assertSee($p->codigo);
        $this->actingAs($admin)->get(route('admin.prematriculas.show', $p))->assertOk();
        $this->actingAs($admin)->get(route('admin.prematriculas.edit', $p))->assertOk();

        $this->sinErrores($this->actingAs($admin)->put(route('admin.prematriculas.update', $p), [
            'est_nombre' => 'Ana María', 'est_apellido' => 'Solís Mora', 'est_cedula' => '208880777',
            'est_nacimiento' => '2012-03-04', 'est_direccion' => 'Alajuela, Los Chiles, Los Chiles, Centro',
            'nivel_id' => $nivel7->id, 'seccion_id' => $seccion->id, 'grupo_taller' => 'B',
            'colegio_procedencia' => 'Escuela Central', 'anio_cursado_anterior' => (string) (now()->year - 1),
            'tut_nombre' => 'Laura Mora', 'tut_relacion' => 'Madre', 'tut_cedula' => '206660555',
            'tut_telefono' => '88887777', 'tut_email' => 'laura@example.test',
            'tut_dir' => 'Alajuela, Los Chiles, Los Chiles, Centro',
        ]));
        $this->assertSame('Ana María', $p->estudiante->fresh()->nombre);
        $this->assertSame('B', $p->fresh()->grupo_taller);

        $excel = $this->actingAs($admin)->get('/admin/prematriculas/exportar/excel?periodo_id=' . $periodo->id . '&modalidad_id=' . $diurna->id);
        $excel->assertOk();
        $this->assertStringContainsString('spreadsheet', (string) $excel->headers->get('content-type'));

        // ── Año siguiente: cerrar, nuevo período, ratificar ────────────
        $this->sinErrores($this->actingAs($admin)->post(route('admin.periodos.cerrar', $periodo)));
        $this->actingAs($docente)->get('/prematricula/crear')->assertOk(); // muestra "cerrado", sin error

        $this->sinErrores($this->actingAs($admin)->post('/admin/periodos', [
            'anio' => now()->year + 1, 'nombre' => 'Matrícula ' . (now()->year + 1),
            'fecha_inicio' => now()->subDay()->toDateString(), 'fecha_fin' => now()->addMonth()->toDateString(),
        ]));
        $nuevo = Periodo::where('anio', now()->year + 1)->firstOrFail();
        $this->sinErrores($this->actingAs($admin)->post(route('admin.periodos.activar', $nuevo)));

        // La matrícula del año anterior ya no ocupa cupo.
        $this->assertSame(0, $tallerB->fresh()->cuposOcupados());

        $this->sinErrores($this->actingAs($admin)->post(route('admin.configuracion.nivel'), [
            'modalidad_id' => $diurna->id, 'numero' => '8', 'nombre' => 'Octavo',
            'seccion_inicio' => 1, 'seccion_fin' => 1,
        ]));
        $nivel8 = Nivel::where('modalidad_id', $diurna->id)->where('numero', '8')->firstOrFail();
        $seccion8 = Seccion::where('nivel_id', $nivel8->id)->firstOrFail();
        $this->sinErrores($this->actingAs($admin)->post(route('admin.configuracion.seccion.taller'), [
            'seccion_id' => $seccion8->id, 'grupo' => 'A', 'nombre' => 'Turismo II', 'capacidad' => 10,
        ]));

        $this->actingAs($docente)->get('/prematricula/ratificar')->assertOk()->assertSee('Solís');
        $this->actingAs($docente)->get('/prematricula/ratificar/' . $p->estudiante_id)->assertOk();
        $this->sinErrores($this->actingAs($docente)->post('/prematricula/ratificar/' . $p->estudiante_id, $this->datosEstudiante([
            'est_nombre' => 'Ana María', 'modalidad_id' => $diurna->id, 'nivel_id' => $nivel8->id,
            'seccion_id' => $seccion8->id, 'grupo_taller' => 'A',
            'colegio_procedencia' => 'CTP Los Chiles', 'anio_cursado_anterior' => (string) now()->year,
        ])))->assertRedirect(route('prematricula.index'));

        $this->assertSame(2, Prematricula::count());
        $this->assertSame(1, Prematricula::where('periodo_id', $periodo->id)->count(), 'la del año anterior se conserva');
        $this->assertSame(1, Prematricula::where('periodo_id', $nuevo->id)->count());

        // Pantallas finales con datos de dos períodos.
        foreach (['/admin/dashboard', '/admin/prematriculas', '/admin/periodos', '/admin/configuracion', '/admin/docentes'] as $uri) {
            $this->actingAs($admin)->get($uri)->assertOk();
        }
    }
}
