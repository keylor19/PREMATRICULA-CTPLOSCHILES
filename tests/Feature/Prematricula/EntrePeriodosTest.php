<?php

namespace Tests\Feature\Prematricula;

use App\Models\Carrera;
use App\Models\Estudiante;
use App\Models\Modalidad;
use App\Models\Nivel;
use App\Models\Periodo;
use App\Models\Prematricula;
use App\Models\Seccion;
use App\Models\SeccionTaller;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Niveles, secciones, talleres, carreras, estudiantes y encargados se
 * reutilizan de un período a otro. Estas pruebas cuidan que lo de un
 * período no afecte al otro.
 */
class EntrePeriodosTest extends TestCase
{
    use RefreshDatabase;

    private function escenario(): array
    {
        $diurna   = Modalidad::create(['nombre' => 'Diurna', 'activa' => true]);
        $nocturna = Modalidad::create(['nombre' => 'Nocturna', 'activa' => true]);

        $anterior = Periodo::create([
            'anio' => now()->year - 1, 'nombre' => 'Matrícula anterior',
            'fecha_inicio' => now()->subYear()->toDateString(),
            'fecha_fin' => now()->subYear()->addMonth()->toDateString(), 'activo' => false,
        ]);
        $activo = Periodo::create([
            'anio' => now()->year, 'nombre' => 'Matrícula actual',
            'fecha_inicio' => now()->subDay()->toDateString(),
            'fecha_fin' => now()->addDay()->toDateString(), 'activo' => true,
        ]);

        $nivel = Nivel::create([
            'numero' => '7', 'nombre' => 'Sétimo', 'seccion_inicio' => 1, 'seccion_fin' => 1,
            'activo' => true, 'modalidad_id' => $diurna->id,
        ]);
        $seccion = Seccion::create(['nivel_id' => $nivel->id, 'nombre' => '7-1', 'numero' => 1, 'activa' => true]);
        $taller  = SeccionTaller::create(['seccion_id' => $seccion->id, 'grupo' => 'A', 'nombre' => 'Turismo', 'capacidad' => 1]);

        $nivelNoche = Nivel::create([
            'numero' => '10', 'nombre' => 'Décimo', 'seccion_inicio' => 1, 'seccion_fin' => 1,
            'activo' => true, 'modalidad_id' => $nocturna->id,
        ]);
        $carrera = Carrera::create([
            'modalidad_id' => $nocturna->id, 'nivel_id' => $nivelNoche->id,
            'nombre' => 'Contabilidad', 'capacidad' => 1, 'activa' => true,
        ]);

        $docente = User::factory()->docente()->create();

        return compact('diurna', 'nocturna', 'anterior', 'activo', 'nivel', 'seccion', 'taller', 'nivelNoche', 'carrera', 'docente');
    }

    private function matricula(array $e, Periodo $periodo, array $extra = [], ?Tutor $tutor = null): Prematricula
    {
        static $n = 0;
        $n++;

        $estudiante = Estudiante::create([
            'nombre' => 'Estudiante', 'apellido' => "Prueba $n", 'cedula' => "10000000$n",
            'fecha_nacimiento' => '2012-01-01', 'direccion' => 'Alajuela, Los Chiles, Los Chiles, Centro',
        ]);
        $tutor ??= Tutor::create([
            'user_id' => $e['docente']->id, 'nombre_completo' => "Encargado $n", 'relacion' => 'Madre',
            'cedula' => "20000000$n", 'telefono_principal' => '88888888', 'email' => "enc$n@example.test",
        ]);

        $p = Prematricula::create(array_merge([
            'codigo' => Prematricula::generarCodigo(), 'user_id' => $e['docente']->id,
            'periodo_id' => $periodo->id, 'estudiante_id' => $estudiante->id, 'tutor_id' => $tutor->id,
            'nivel_id' => $e['nivel']->id, 'seccion_id' => $e['seccion']->id, 'grupo_taller' => 'A',
            'modalidad_id' => $e['diurna']->id, 'colegio_procedencia' => 'Escuela X', 'anio_cursado_anterior' => '2025',
        ], $extra));
        $p->tutores()->attach($tutor->id, ['principal' => true, 'orden' => 1]);

        return $p;
    }

    public function test_las_matriculas_del_periodo_anterior_no_ocupan_cupos_del_activo(): void
    {
        $e = $this->escenario();

        $this->matricula($e, $e['anterior']);
        $this->matricula($e, $e['anterior'], [
            'nivel_id' => $e['nivelNoche']->id, 'seccion_id' => null, 'grupo_taller' => null,
            'modalidad_id' => $e['nocturna']->id, 'carrera_id' => $e['carrera']->id,
        ]);

        $this->assertSame(0, $e['taller']->cuposOcupados());
        $this->assertFalse($e['taller']->estaLleno());
        $this->assertSame(0, $e['carrera']->cuposOcupados());
        $this->assertFalse($e['carrera']->estaLlena());

        $this->matricula($e, $e['activo']);
        $this->assertTrue($e['taller']->fresh()->estaLleno());
    }

    public function test_se_puede_eliminar_un_taller_usado_solo_en_un_periodo_anterior(): void
    {
        $e = $this->escenario();
        $vieja = $this->matricula($e, $e['anterior'], ['taller_segunda_opcion_id' => $e['taller']->id]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->delete(route('admin.configuracion.seccion.taller.eliminar', $e['taller']))
            ->assertSessionHas('success');

        $this->assertModelMissing($e['taller']);
        // La matrícula vieja sigue existiendo, con su sección y grupo, sin la opción borrada.
        $vieja->refresh();
        $this->assertSame('A', $vieja->grupo_taller);
        $this->assertNull($vieja->taller_segunda_opcion_id);
    }

    public function test_no_se_puede_eliminar_un_taller_usado_en_el_periodo_activo(): void
    {
        $e = $this->escenario();
        $this->matricula($e, $e['activo']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->delete(route('admin.configuracion.seccion.taller.eliminar', $e['taller']))
            ->assertSessionHas('error');

        $this->assertModelExists($e['taller']);
    }

    public function test_se_puede_eliminar_una_carrera_usada_solo_en_un_periodo_anterior(): void
    {
        $e = $this->escenario();
        $vieja = $this->matricula($e, $e['anterior'], [
            'nivel_id' => $e['nivelNoche']->id, 'seccion_id' => null, 'grupo_taller' => null,
            'modalidad_id' => $e['nocturna']->id, 'carrera_id' => $e['carrera']->id,
        ]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->delete(route('admin.configuracion.carrera.eliminar', $e['carrera']))
            ->assertSessionHas('success');

        $this->assertModelMissing($e['carrera']);
        $this->assertModelExists($vieja);
        $this->assertNull($vieja->fresh()->carrera_id);
    }

    public function test_no_se_puede_eliminar_una_carrera_usada_en_el_periodo_activo(): void
    {
        $e = $this->escenario();
        $this->matricula($e, $e['activo'], [
            'nivel_id' => $e['nivelNoche']->id, 'seccion_id' => null, 'grupo_taller' => null,
            'modalidad_id' => $e['nocturna']->id, 'carrera_id' => $e['carrera']->id,
        ]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->delete(route('admin.configuracion.carrera.eliminar', $e['carrera']))
            ->assertSessionHas('error');

        $this->assertModelExists($e['carrera']);
    }

    public function test_se_puede_desactivar_y_activar_un_taller(): void
    {
        $e = $this->escenario();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.configuracion.seccion.taller.toggle', $e['taller']))
            ->assertSessionHas('success');
        $this->assertFalse($e['taller']->fresh()->activo);

        $this->actingAs($admin)
            ->post(route('admin.configuracion.seccion.taller.toggle', $e['taller']));
        $this->assertTrue($e['taller']->fresh()->activo);
    }

    public function test_editar_una_matricula_ratificada_no_borra_la_del_periodo_anterior(): void
    {
        $e = $this->escenario();
        $admin = User::factory()->admin()->create();

        // Año anterior: el encargado principal era el "papá"; la "mamá" era el encargado 2.
        $papa = Tutor::create([
            'user_id' => $e['docente']->id, 'nombre_completo' => 'Papá Pérez', 'relacion' => 'Padre',
            'cedula' => '300000001', 'telefono_principal' => '88880001', 'email' => 'papa@example.test',
        ]);
        $mama = Tutor::create([
            'user_id' => $e['docente']->id, 'nombre_completo' => 'Mamá Rojas', 'relacion' => 'Madre',
            'cedula' => '300000002', 'telefono_principal' => '88880002', 'email' => 'mama@example.test',
        ]);
        $vieja = $this->matricula($e, $e['anterior'], [], $papa);
        $vieja->tutores()->attach($mama->id, ['principal' => false, 'orden' => 2]);

        // Este año (ratificada) se reutilizan los mismos registros, ahora con la mamá como principal.
        $nueva = Prematricula::create([
            'codigo' => Prematricula::generarCodigo(), 'user_id' => $e['docente']->id,
            'periodo_id' => $e['activo']->id, 'estudiante_id' => $vieja->estudiante_id, 'tutor_id' => $mama->id,
            'nivel_id' => $e['nivel']->id, 'seccion_id' => $e['seccion']->id, 'grupo_taller' => 'A',
            'modalidad_id' => $e['diurna']->id, 'colegio_procedencia' => 'CTP Los Chiles', 'anio_cursado_anterior' => '2026',
        ]);
        $nueva->tutores()->attach($mama->id, ['principal' => true, 'orden' => 1]);
        $nueva->tutores()->attach($papa->id, ['principal' => false, 'orden' => 2]);

        // El admin la edita y deja solo a la mamá como encargada.
        $this->actingAs($admin)->put(route('admin.prematriculas.update', $nueva), [
            'est_nombre' => 'Estudiante', 'est_apellido' => 'Prueba', 'est_cedula' => $vieja->estudiante->cedula,
            'est_nacimiento' => '2012-01-01', 'est_direccion' => 'Alajuela, Los Chiles, Los Chiles, Centro',
            'nivel_id' => $e['nivel']->id, 'seccion_id' => $e['seccion']->id, 'grupo_taller' => 'A',
            'colegio_procedencia' => 'CTP Los Chiles', 'anio_cursado_anterior' => '2026',
            'tut_nombre' => 'Mamá Rojas', 'tut_relacion' => 'Madre', 'tut_cedula' => '300000002',
            'tut_telefono' => '88880002', 'tut_email' => 'mama@example.test',
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.prematriculas.show', $nueva));

        // La matrícula del año anterior y su encargado principal siguen intactos.
        $this->assertModelExists($vieja);
        $this->assertModelExists($papa);
        $this->assertSame($papa->id, $vieja->fresh()->tutor_id);
        $this->assertCount(2, $vieja->fresh()->tutores);
        // La nueva quedó solo con la mamá.
        $this->assertSame([$mama->id], $nueva->fresh()->tutores->pluck('id')->all());
    }
}
