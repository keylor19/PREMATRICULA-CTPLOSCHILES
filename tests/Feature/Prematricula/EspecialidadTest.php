<?php

namespace Tests\Feature\Prematricula;

use App\Models\Carrera;
use App\Models\Modalidad;
use App\Models\Nivel;
use App\Models\Periodo;
use App\Models\Prematricula;
use App\Models\Seccion;
use App\Models\SeccionTaller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Diurna 10°, 11° y 12° (especialidad técnica): se matricula por carrera
 * con cupo por carrera, sin secciones. Las secciones se forman después y se
 * asignan desde la edición de la matrícula.
 */
class EspecialidadTest extends TestCase
{
    use RefreshDatabase;

    private Modalidad $diurna;
    private User $admin;
    private User $docente;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $this->diurna = Modalidad::create(['nombre' => 'Diurna', 'activa' => true]);
        Periodo::create([
            'anio' => now()->year, 'nombre' => 'Matrícula ' . now()->year,
            'fecha_inicio' => now()->subDay()->toDateString(), 'fecha_fin' => now()->addMonth()->toDateString(),
            'activo' => true,
        ]);
        $this->admin = User::factory()->admin()->create();
        $this->docente = User::factory()->docente()->create();
        $this->docente->modalidades()->attach($this->diurna->id);
    }

    private function nivelDecimoConCarrera(int $cupos = 2): array
    {
        $this->actingAs($this->admin)->post(route('admin.configuracion.nivel'), [
            'modalidad_id' => $this->diurna->id, 'numero' => '10', 'nombre' => 'Décimo', 'usa_especialidad' => '1',
        ])->assertSessionHasNoErrors();
        $nivel = Nivel::where('numero', '10')->firstOrFail();

        $this->actingAs($this->admin)->post(route('admin.configuracion.carrera'), [
            'nivel_id' => $nivel->id, 'nombre' => 'Contabilidad', 'capacidad' => $cupos,
        ])->assertSessionHasNoErrors();

        return [$nivel, Carrera::where('nombre', 'Contabilidad')->firstOrFail()];
    }

    private function payload(array $extra): array
    {
        static $n = 0;
        $n++;

        return array_merge([
            'est_nombre' => 'Luis', 'est_apellido' => "Prueba $n", 'est_cedula' => "30000000$n",
            'est_nacimiento' => '2009-05-05', 'est_provincia' => 'Alajuela', 'est_canton' => 'Los Chiles',
            'est_distrito' => 'Los Chiles', 'est_poblado' => 'Centro', 'est_adecuacion' => 'No aplica',
            'colegio_procedencia' => 'CTP Los Chiles', 'anio_cursado_anterior' => '2025',
            'modalidad_id' => $this->diurna->id,
            'fisico_cedula' => '1', 'fisico_notas' => '1', 'fisico_cedula_encargado' => '1',
            'tut_nombre' => 'Encargada', 'tut_relacion' => 'Madre', 'tut_cedula' => "40000000$n",
            'tut_telefono' => '88888888', 'tut_email' => "enc$n@example.test",
            'tut_provincia' => 'Alajuela', 'tut_canton' => 'Los Chiles', 'tut_distrito' => 'Los Chiles',
            'tut_poblado' => 'Centro', 'principal' => '1',
        ], $extra);
    }

    public function test_un_nivel_de_especialidad_no_genera_secciones_y_se_configura_por_carrera(): void
    {
        [$nivel, $carrera] = $this->nivelDecimoConCarrera();

        $this->assertTrue($nivel->usa_especialidad);
        $this->assertSame(0, $nivel->secciones()->count());
        $this->actingAs($this->admin)->get('/admin/configuracion?modalidad_id=' . $this->diurna->id)
            ->assertOk()->assertSee('Contabilidad')->assertSee('Crear secciones');
    }

    public function test_se_matricula_por_carrera_sin_seccion_ni_taller(): void
    {
        [$nivel, $carrera] = $this->nivelDecimoConCarrera();

        $this->actingAs($this->docente)->get('/prematricula/crear')->assertOk()->assertSee('Contabilidad', false);

        $this->actingAs($this->docente)->post('/prematricula', $this->payload([
            'nivel_id' => $nivel->id, 'carrera_id' => $carrera->id,
            // Aunque lleguen, en especialidad no se guardan sección ni grupo.
            'seccion_id' => '', 'grupo_taller' => 'A',
        ]))->assertSessionHasNoErrors()->assertRedirect(route('prematricula.index'));

        $p = Prematricula::firstOrFail();
        $this->assertSame($carrera->id, $p->carrera_id);
        $this->assertNull($p->seccion_id);
        $this->assertNull($p->grupo_taller);
        $this->assertSame(1, $carrera->fresh()->cuposOcupados());

        $this->actingAs($this->docente)->get('/prematricula')->assertOk()->assertSee('Contabilidad');
        $this->actingAs($this->docente)->get(route('prematricula.pdf', $p))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.prematriculas.show', $p))->assertOk()->assertSee('Especialidad técnica');
        $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk()->assertSee('Contabilidad');
    }

    public function test_en_especialidad_la_carrera_es_obligatoria(): void
    {
        [$nivel] = $this->nivelDecimoConCarrera();

        $this->actingAs($this->docente)->post('/prematricula', $this->payload(['nivel_id' => $nivel->id]))
            ->assertSessionHasErrors('carrera_id');
        $this->assertSame(0, Prematricula::count());
    }

    public function test_respeta_el_cupo_de_la_carrera(): void
    {
        [$nivel, $carrera] = $this->nivelDecimoConCarrera(cupos: 1);

        $this->actingAs($this->docente)->post('/prematricula', $this->payload(['nivel_id' => $nivel->id, 'carrera_id' => $carrera->id]))
            ->assertSessionHasNoErrors();
        $this->actingAs($this->docente)->post('/prematricula', $this->payload(['nivel_id' => $nivel->id, 'carrera_id' => $carrera->id]))
            ->assertSessionHasErrors('carrera_id');
        $this->assertSame(1, Prematricula::count());
    }

    public function test_las_secciones_se_forman_despues_y_se_asignan_al_editar(): void
    {
        [$nivel, $carrera] = $this->nivelDecimoConCarrera();
        $this->actingAs($this->docente)->post('/prematricula', $this->payload(['nivel_id' => $nivel->id, 'carrera_id' => $carrera->id]));
        $p = Prematricula::with('estudiante', 'tutor')->firstOrFail();

        $this->actingAs($this->admin)->post(route('admin.configuracion.nivel.secciones', $nivel), [
            'seccion_inicio' => 1, 'seccion_fin' => 3,
        ])->assertSessionHasNoErrors();
        $this->assertSame(['10-1', '10-2', '10-3'], $nivel->secciones()->orderBy('numero')->pluck('nombre')->all());

        $seccion = Seccion::where('nombre', '10-2')->firstOrFail();
        $this->actingAs($this->admin)->get(route('admin.prematriculas.edit', $p))->assertOk()->assertSee('10-2');

        $this->actingAs($this->admin)->put(route('admin.prematriculas.update', $p), [
            'est_nombre' => $p->estudiante->nombre, 'est_apellido' => $p->estudiante->apellido,
            'est_cedula' => $p->estudiante->cedula, 'est_nacimiento' => '2009-05-05',
            'est_direccion' => 'Alajuela, Los Chiles', 'nivel_id' => $nivel->id,
            'carrera_id' => $carrera->id, 'seccion_id' => $seccion->id, 'grupo_taller' => 'B',
            'colegio_procedencia' => 'CTP Los Chiles', 'anio_cursado_anterior' => '2025',
            'tut_nombre' => $p->tutor->nombre_completo, 'tut_relacion' => 'Madre', 'tut_cedula' => $p->tutor->cedula,
            'tut_telefono' => '88888888', 'tut_email' => $p->tutor->email,
        ])->assertSessionHasNoErrors();

        $p->refresh();
        $this->assertSame($seccion->id, $p->seccion_id);
        $this->assertSame($carrera->id, $p->carrera_id);
        $this->assertNull($p->grupo_taller);

        // Quitar secciones: la que tiene un estudiante asignado queda desactivada, las demás se borran.
        $this->actingAs($this->admin)->post(route('admin.configuracion.nivel.secciones', $nivel), ['quitar' => 1]);
        $this->assertSame(['10-2'], $nivel->secciones()->pluck('nombre')->all());
        $this->assertFalse((bool) $seccion->fresh()->activa);
    }

    public function test_el_admin_no_puede_asignar_una_seccion_de_otro_nivel(): void
    {
        [$nivel, $carrera] = $this->nivelDecimoConCarrera();
        $this->actingAs($this->docente)->post('/prematricula', $this->payload(['nivel_id' => $nivel->id, 'carrera_id' => $carrera->id]));
        $p = Prematricula::with('estudiante', 'tutor')->firstOrFail();

        $septimo = Nivel::create(['modalidad_id' => $this->diurna->id, 'numero' => '7', 'nombre' => 'Sétimo', 'seccion_inicio' => 1, 'seccion_fin' => 1, 'activo' => true]);
        $otra = Seccion::create(['nivel_id' => $septimo->id, 'nombre' => '7-1', 'numero' => 1, 'activa' => true]);

        $this->actingAs($this->admin)->put(route('admin.prematriculas.update', $p), [
            'est_nombre' => 'Cambiado', 'est_apellido' => $p->estudiante->apellido,
            'est_cedula' => $p->estudiante->cedula, 'est_nacimiento' => '2009-05-05',
            'est_direccion' => 'Alajuela', 'nivel_id' => $nivel->id, 'carrera_id' => $carrera->id, 'seccion_id' => $otra->id,
            'colegio_procedencia' => 'CTP Los Chiles', 'anio_cursado_anterior' => '2025',
            'tut_nombre' => 'X', 'tut_relacion' => 'Madre', 'tut_cedula' => $p->tutor->cedula,
            'tut_telefono' => '88888888', 'tut_email' => 'x@example.test',
        ])->assertSessionHasErrors('seccion_id');

        // No quedó nada a medias.
        $this->assertSame('Luis', $p->estudiante->fresh()->nombre);
        $this->assertNull($p->fresh()->seccion_id);
    }

    public function test_en_setimo_sigue_siendo_por_seccion_y_taller_y_se_ignora_una_carrera(): void
    {
        [, $carrera] = $this->nivelDecimoConCarrera();
        $this->actingAs($this->admin)->post(route('admin.configuracion.nivel'), [
            'modalidad_id' => $this->diurna->id, 'numero' => '7', 'nombre' => 'Sétimo', 'seccion_inicio' => 1, 'seccion_fin' => 1,
        ]);
        $septimo = Nivel::where('numero', '7')->firstOrFail();
        $this->assertFalse($septimo->usa_especialidad);
        $seccion = $septimo->secciones()->firstOrFail();
        SeccionTaller::create(['seccion_id' => $seccion->id, 'grupo' => 'A', 'nombre' => 'Turismo', 'capacidad' => 5]);

        $this->actingAs($this->docente)->post('/prematricula', $this->payload([
            'nivel_id' => $septimo->id, 'seccion_id' => $seccion->id, 'grupo_taller' => 'A', 'carrera_id' => $carrera->id,
        ]))->assertSessionHasNoErrors();

        $p = Prematricula::firstOrFail();
        $this->assertSame($seccion->id, $p->seccion_id);
        $this->assertNull($p->carrera_id);
    }

    public function test_volver_a_guardar_un_nivel_no_borra_sus_talleres(): void
    {
        $this->actingAs($this->admin)->post(route('admin.configuracion.nivel'), [
            'modalidad_id' => $this->diurna->id, 'numero' => '7', 'nombre' => 'Sétimo', 'seccion_inicio' => 1, 'seccion_fin' => 2,
        ]);
        $nivel = Nivel::where('numero', '7')->firstOrFail();
        $s1 = Seccion::where('nombre', '7-1')->firstOrFail();
        $taller = SeccionTaller::create(['seccion_id' => $s1->id, 'grupo' => 'A', 'nombre' => 'Turismo', 'capacidad' => 5]);

        // Ampliar a 3 secciones: 7-1 conserva su taller.
        $this->actingAs($this->admin)->post(route('admin.configuracion.nivel'), [
            'modalidad_id' => $this->diurna->id, 'numero' => '7', 'nombre' => 'Sétimo', 'seccion_inicio' => 1, 'seccion_fin' => 3,
        ]);
        $this->assertModelExists($taller);
        $this->assertSame(3, $nivel->secciones()->count());
        $this->assertSame($s1->id, Seccion::where('nombre', '7-1')->value('id'));

        // Reducir a 1: se quitan 7-2 y 7-3 (sin uso), 7-1 sigue con su taller.
        $this->actingAs($this->admin)->post(route('admin.configuracion.nivel'), [
            'modalidad_id' => $this->diurna->id, 'numero' => '7', 'nombre' => 'Sétimo', 'seccion_inicio' => 1, 'seccion_fin' => 1,
        ]);
        $this->assertSame(['7-1'], $nivel->secciones()->pluck('nombre')->all());
        $this->assertModelExists($taller);
    }
}
