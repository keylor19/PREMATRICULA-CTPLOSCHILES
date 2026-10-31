<?php

namespace Tests\Feature\Seguridad;

use App\Exports\ValorSeguroBinder;
use App\Models\Estudiante;
use App\Models\Modalidad;
use App\Models\Nivel;
use App\Models\Periodo;
use App\Models\Prematricula;
use App\Models\Seccion;
use App\Models\SeccionTaller;
use App\Models\SolicitudBeca;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

/**
 * Hallazgos de la revisión de seguridad e integridad de datos: validación
 * del lado del servidor de lo que se matricula, borrados que arrastraban
 * datos en cascada, códigos duplicados, inyección de fórmulas en Excel y
 * XSS en el formulario.
 */
class IntegridadTest extends TestCase
{
    use RefreshDatabase;

    private function escenario(): array
    {
        $diurna = Modalidad::create(['nombre' => 'Diurna', 'activa' => true]);
        $nocturna = Modalidad::create(['nombre' => 'Nocturna', 'activa' => true]);

        $periodoAnterior = Periodo::create([
            'anio' => now()->year - 1, 'nombre' => 'Matrícula ' . (now()->year - 1),
            'fecha_inicio' => now()->subYear()->subDays(30)->toDateString(),
            'fecha_fin' => now()->subYear()->toDateString(), 'activo' => false,
        ]);
        $periodo = Periodo::create([
            'anio' => now()->year, 'nombre' => 'Matrícula ' . now()->year,
            'fecha_inicio' => now()->subDay()->toDateString(),
            'fecha_fin' => now()->addDay()->toDateString(), 'activo' => true,
        ]);

        $nivel7 = Nivel::create([
            'numero' => '7', 'nombre' => '7° año', 'seccion_inicio' => 1, 'seccion_fin' => 2,
            'activo' => true, 'modalidad_id' => $diurna->id, 'periodo_id' => $periodo->id,
        ]);
        $nivel8 = Nivel::create([
            'numero' => '8', 'nombre' => '8° año', 'seccion_inicio' => 1, 'seccion_fin' => 1,
            'activo' => true, 'modalidad_id' => $diurna->id, 'periodo_id' => $periodo->id,
        ]);
        $seccion71 = Seccion::create(['nivel_id' => $nivel7->id, 'nombre' => '7-1', 'numero' => 1, 'activa' => true]);
        $seccion72 = Seccion::create(['nivel_id' => $nivel7->id, 'nombre' => '7-2', 'numero' => 2, 'activa' => false]);
        $seccion81 = Seccion::create(['nivel_id' => $nivel8->id, 'nombre' => '8-1', 'numero' => 1, 'activa' => true]);
        foreach ([$seccion71, $seccion72, $seccion81] as $s) {
            SeccionTaller::create(['seccion_id' => $s->id, 'grupo' => 'A', 'nombre' => 'Turismo', 'capacidad' => 30]);
        }

        $docente = User::factory()->docente()->create();
        $docente->modalidades()->attach($diurna->id);
        $admin = User::factory()->admin()->create();

        return compact('diurna', 'nocturna', 'periodoAnterior', 'periodo', 'nivel7', 'nivel8',
            'seccion71', 'seccion72', 'seccion81', 'docente', 'admin');
    }

    private function payload(array $e, array $extra = []): array
    {
        return array_merge([
            'est_nombre' => 'Ana', 'est_apellido' => 'Mora', 'est_cedula' => '505050505',
            'est_nacimiento' => '2012-03-03', 'est_provincia' => 'Alajuela', 'est_canton' => 'Los Chiles',
            'est_distrito' => 'Los Chiles', 'est_poblado' => 'Centro', 'est_adecuacion' => 'No aplica',
            'nivel_id' => $e['nivel7']->id, 'seccion_id' => $e['seccion71']->id, 'grupo_taller' => 'A',
            'colegio_procedencia' => 'Escuela X', 'anio_cursado_anterior' => (string) (now()->year - 1),
            'modalidad_id' => $e['diurna']->id,
            'fisico_cedula' => '1', 'fisico_notas' => '1', 'fisico_cedula_encargado' => '1',
            'tut_nombre' => 'Luis Mora', 'tut_relacion' => 'Padre', 'tut_cedula' => '606060606',
            'tut_telefono' => '88880000', 'tut_email' => 'padre@example.test',
            'tut_provincia' => 'Alajuela', 'tut_canton' => 'Los Chiles', 'tut_distrito' => 'Los Chiles',
            'tut_poblado' => 'Centro', 'principal' => '1',
        ], $extra);
    }

    /** Matrícula ya existente de un estudiante, para las pruebas de borrado. */
    private function matricular(array $e, Periodo $periodo, Estudiante $estudiante, Tutor $tutor, ?User $usuario = null): Prematricula
    {
        $p = Prematricula::create([
            'codigo' => Prematricula::generarCodigo(), 'user_id' => ($usuario ?? $e['docente'])->id,
            'periodo_id' => $periodo->id, 'estudiante_id' => $estudiante->id, 'tutor_id' => $tutor->id,
            'nivel_id' => $e['nivel7']->id, 'seccion_id' => $e['seccion71']->id, 'grupo_taller' => 'A',
            'modalidad_id' => $e['diurna']->id, 'colegio_procedencia' => 'X', 'anio_cursado_anterior' => '2025',
        ]);
        $p->tutores()->attach($tutor->id, ['principal' => true, 'orden' => 1]);

        return $p;
    }

    private function estudianteConTutor(array $e): array
    {
        $estudiante = Estudiante::create([
            'nombre' => 'Juan', 'apellido' => 'Pérez', 'cedula' => '111111111',
            'fecha_nacimiento' => '2011-01-01', 'direccion' => 'Alajuela, Los Chiles, Los Chiles, Centro',
        ]);
        $tutor = Tutor::create([
            'user_id' => $e['docente']->id, 'nombre_completo' => 'María Pérez', 'relacion' => 'Madre',
            'cedula' => '222222222', 'telefono_principal' => '88888888', 'email' => 'madre@example.test',
        ]);

        return [$estudiante, $tutor];
    }

    // ===== Validación del lado del servidor al matricular =====

    public function test_docente_no_puede_matricular_en_una_modalidad_que_no_tiene_asignada(): void
    {
        Mail::fake();
        $e = $this->escenario();
        $nivelNocturna = Nivel::create([
            'numero' => '10', 'nombre' => '10° nocturno', 'activo' => true,
            'seccion_inicio' => 1, 'seccion_fin' => 1, 'modalidad_id' => $e['nocturna']->id,
        ]);

        $this->actingAs($e['docente'])->post('/prematricula', $this->payload($e, [
            'modalidad_id' => $e['nocturna']->id, 'nivel_id' => $nivelNocturna->id,
            'seccion_id' => null, 'grupo_taller' => null,
        ]))->assertSessionHasErrors('modalidad_id');

        $this->assertSame(0, Prematricula::count());
    }

    public function test_no_acepta_una_seccion_de_otro_nivel_ni_una_seccion_desactivada(): void
    {
        Mail::fake();
        $e = $this->escenario();

        $this->actingAs($e['docente'])
            ->post('/prematricula', $this->payload($e, ['seccion_id' => $e['seccion81']->id]))
            ->assertSessionHasErrors('seccion_id');

        $this->actingAs($e['docente'])
            ->post('/prematricula', $this->payload($e, ['seccion_id' => $e['seccion72']->id]))
            ->assertSessionHasErrors('seccion_id');

        $this->assertSame(0, Prematricula::count());
        $this->assertSame(0, Estudiante::count());
    }

    public function test_no_acepta_fecha_de_nacimiento_futura(): void
    {
        Mail::fake();
        $e = $this->escenario();

        $this->actingAs($e['docente'])
            ->post('/prematricula', $this->payload($e, ['est_nacimiento' => now()->addDay()->toDateString()]))
            ->assertSessionHasErrors('est_nacimiento');
    }

    public function test_una_matricula_valida_sigue_funcionando_y_recibe_codigo_segun_su_id(): void
    {
        Mail::fake();
        $e = $this->escenario();

        $this->actingAs($e['docente'])->post('/prematricula', $this->payload($e))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('prematricula.index'));
        $this->actingAs($e['docente'])->post('/prematricula', $this->payload($e, ['est_cedula' => '707070707']))
            ->assertSessionHasNoErrors();

        foreach (Prematricula::all() as $p) {
            $this->assertSame('PM-' . str_pad($p->id, 5, '0', STR_PAD_LEFT), $p->codigo);
        }
    }

    public function test_no_se_puede_ratificar_dos_veces_al_mismo_estudiante_en_el_periodo(): void
    {
        Mail::fake();
        $e = $this->escenario();
        [$estudiante, $tutor] = $this->estudianteConTutor($e);
        $this->matricular($e, $e['periodoAnterior'], $estudiante, $tutor);

        $datos = $this->payload($e, [
            'est_nombre' => 'Juan', 'est_apellido' => 'Pérez', 'est_cedula' => '111111111',
            'nivel_id' => $e['nivel8']->id, 'seccion_id' => $e['seccion81']->id,
        ]);
        $url = '/prematricula/ratificar/' . $estudiante->id;

        $this->actingAs($e['docente'])->post($url, $datos)->assertSessionHasNoErrors();
        $this->actingAs($e['docente'])->post($url, $datos)->assertSessionHasErrors('est_cedula');

        $this->assertSame(1, Prematricula::where('periodo_id', $e['periodo']->id)->count());
    }

    // ===== Borrados que arrastraban datos en cascada =====

    public function test_borrar_la_matricula_de_un_periodo_no_borra_al_estudiante_ni_su_otra_matricula(): void
    {
        $e = $this->escenario();
        [$estudiante, $tutor] = $this->estudianteConTutor($e);
        // Al ratificar se reutilizan el estudiante y el mismo tutor.
        $anterior = $this->matricular($e, $e['periodoAnterior'], $estudiante, $tutor);
        $actual = $this->matricular($e, $e['periodo'], $estudiante, $tutor);
        SolicitudBeca::create([
            'estudiante_id' => $estudiante->id, 'periodo_id' => $e['periodoAnterior']->id,
            'prematricula_id' => $anterior->id, 'tipo' => 'comedor', 'datos' => ['integrantes' => 3],
        ]);

        $this->actingAs($e['admin'])->delete(route('admin.prematriculas.destroy', $actual))
            ->assertRedirect(route('admin.prematriculas.index'));

        $this->assertNull($actual->fresh());
        $this->assertNotNull($anterior->fresh(), 'la matrícula del otro período debe seguir existiendo');
        $this->assertNotNull($estudiante->fresh());
        $this->assertNotNull($tutor->fresh());
        $this->assertSame(1, SolicitudBeca::count());
    }

    public function test_borrar_la_unica_matricula_si_elimina_al_estudiante_y_su_encargado(): void
    {
        $e = $this->escenario();
        [$estudiante, $tutor] = $this->estudianteConTutor($e);
        $unica = $this->matricular($e, $e['periodo'], $estudiante, $tutor);

        $this->actingAs($e['admin'])->delete(route('admin.prematriculas.destroy', $unica));

        $this->assertNull($estudiante->fresh());
        $this->assertNull($tutor->fresh());
    }

    public function test_eliminar_un_docente_no_borra_sus_matriculas(): void
    {
        $e = $this->escenario();
        [$estudiante, $tutor] = $this->estudianteConTutor($e);
        $matricula = $this->matricular($e, $e['periodo'], $estudiante, $tutor);

        $this->actingAs($e['admin'])->delete(route('admin.docentes.destroy', $e['docente']))
            ->assertSessionHas('success');

        $this->assertNull($e['docente']->fresh());
        $this->assertSame($e['admin']->id, $matricula->fresh()->user_id);
        $this->assertSame($e['admin']->id, $tutor->fresh()->user_id);
    }

    public function test_no_se_elimina_un_taller_con_estudiantes(): void
    {
        $e = $this->escenario();
        [$estudiante, $tutor] = $this->estudianteConTutor($e);
        $this->matricular($e, $e['periodo'], $estudiante, $tutor);
        $taller = SeccionTaller::where('seccion_id', $e['seccion71']->id)->first();

        $this->actingAs($e['admin'])->delete(route('admin.configuracion.seccion.taller.eliminar', $taller))
            ->assertSessionHas('error');

        $this->assertNotNull($taller->fresh());
    }

    public function test_guardar_un_nivel_sin_rango_de_secciones_no_da_error(): void
    {
        $e = $this->escenario();

        $this->actingAs($e['admin'])->post(route('admin.configuracion.nivel'), [
            'modalidad_id' => $e['diurna']->id, 'numero' => '9', 'nombre' => '9° año',
        ])->assertSessionHas('success');
    }

    // ===== Inyección en Excel y XSS =====

    public function test_excel_guarda_como_texto_lo_que_parece_formula(): void
    {
        $hoja = (new Spreadsheet())->getActiveSheet();
        $binder = new ValorSeguroBinder();

        $binder->bindValue($hoja->getCell('A1'), '=HYPERLINK("http://malo","clic")');
        $binder->bindValue($hoja->getCell('A2'), 'Juan Pérez');
        $binder->bindValue($hoja->getCell('A3'), 42);

        $this->assertSame(DataType::TYPE_STRING, $hoja->getCell('A1')->getDataType());
        $this->assertSame(DataType::TYPE_STRING, $hoja->getCell('A2')->getDataType());
        $this->assertSame(DataType::TYPE_NUMERIC, $hoja->getCell('A3')->getDataType());
    }

    public function test_el_formulario_no_permite_cerrar_el_script_con_una_direccion(): void
    {
        $e = $this->escenario();
        [$estudiante, $tutor] = $this->estudianteConTutor($e);
        $this->matricular($e, $e['periodoAnterior'], $estudiante, $tutor);
        $estudiante->update(['direccion' => '</script><script>alert(1)</script>, Los Chiles, Los Chiles, Centro']);

        $this->actingAs($e['docente'])->get('/prematricula/ratificar/' . $estudiante->id)
            ->assertOk()
            ->assertDontSee('</script><script>alert(1)', false);
    }
}
