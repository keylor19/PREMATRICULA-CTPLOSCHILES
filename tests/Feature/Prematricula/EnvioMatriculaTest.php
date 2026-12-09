<?php

namespace Tests\Feature\Prematricula;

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
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Errores 500 reportados al darle "Enviar matrícula". */
class EnvioMatriculaTest extends TestCase
{
    use RefreshDatabase;

    private function escenario(): array
    {
        Mail::fake();
        $diurna = Modalidad::create(['nombre' => 'Diurna', 'activa' => true]);
        Periodo::create([
            'anio' => now()->year, 'nombre' => 'Matrícula', 'activo' => true,
            'fecha_inicio' => now()->subDay()->toDateString(), 'fecha_fin' => now()->addMonth()->toDateString(),
        ]);
        $nivel = Nivel::create(['modalidad_id' => $diurna->id, 'numero' => '7', 'nombre' => 'Sétimo', 'seccion_inicio' => 1, 'seccion_fin' => 1, 'activo' => true]);
        $seccion = Seccion::create(['nivel_id' => $nivel->id, 'nombre' => '7-1', 'numero' => 1, 'activa' => true]);
        SeccionTaller::create(['seccion_id' => $seccion->id, 'grupo' => 'A', 'nombre' => 'Turismo', 'capacidad' => 10]);
        $docente = User::factory()->docente()->create();
        $docente->modalidades()->attach($diurna->id);

        return [$docente, [
            'modalidad_id' => $diurna->id, 'nivel_id' => $nivel->id, 'seccion_id' => $seccion->id, 'grupo_taller' => 'A',
            'est_nombre' => 'Ana', 'est_apellido' => 'Solís', 'est_cedula' => '208880777',
            'est_nacimiento' => '2012-03-04', 'est_genero' => 'Femenino', 'est_nacionalidad' => 'Costarricense',
            'est_provincia' => 'Alajuela', 'est_canton' => 'Los Chiles', 'est_distrito' => 'Los Chiles', 'est_poblado' => 'Centro',
            'est_adecuacion' => 'No aplica', 'colegio_procedencia' => 'Escuela Central', 'anio_cursado_anterior' => '2025',
            'tut_nombre' => 'Laura Mora', 'tut_relacion' => 'Madre', 'tut_cedula' => '202220222',
            'tut_telefono' => '82220000', 'tut_email' => 'laura@example.test',
            'tut_provincia' => 'Alajuela', 'tut_canton' => 'Los Chiles', 'tut_distrito' => 'Los Chiles', 'tut_poblado' => 'Centro',
            'principal' => '1', 'fisico_cedula' => '1', 'fisico_notas' => '1', 'fisico_cedula_encargado' => '1',
        ]];
    }

    public function test_encargados_2_y_3_sin_correo_se_guardan(): void
    {
        [$docente, $datos] = $this->escenario();

        $this->actingAs($docente)->post('/prematricula', $datos + [
            'tut2_nombre' => 'Berny Gómez', 'tut2_relacion' => 'Padre', 'tut2_cedula' => '205270742', 'tut2_telefono' => '84840061',
            'tut3_nombre' => 'Rosa Mora', 'tut3_relacion' => 'Abuela', 'tut3_telefono' => '83330000',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame(1, Prematricula::count());
        $this->assertNull(Tutor::where('cedula', '205270742')->value('email'));
        $this->assertCount(3, Prematricula::first()->tutores);
    }

    public function test_doble_envio_da_mensaje_y_no_error_500(): void
    {
        [$docente, $datos] = $this->escenario();

        // Simula la carrera: el estudiante se guardó entre la validación y el insert.
        Estudiante::saving(function () {
            static $una = false;
            if (!$una) {
                $una = true;
                \Illuminate\Support\Facades\DB::table('estudiantes')->insert([
                    'nombre' => 'Ana', 'apellido' => 'Solís', 'cedula' => '208880777',
                    'fecha_nacimiento' => '2012-03-04', 'direccion' => 'Centro', 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });

        $this->actingAs($docente)->from('/prematricula/create')->post('/prematricula', $datos)
            ->assertRedirect('/prematricula/create')
            ->assertSessionHasErrors('est_cedula');
        $this->assertSame(0, Prematricula::count());
    }

    public function test_admin_y_auxiliar_descargan_el_pdf_de_cualquier_matricula(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        [$docente, $datos] = $this->escenario();
        $this->actingAs($docente)->post('/prematricula', $datos)->assertSessionHasNoErrors();
        $p = Prematricula::firstOrFail();

        foreach ([User::factory()->admin()->create(), User::factory()->auxiliar()->create()] as $usuario) {
            $this->actingAs($usuario)->get(route('prematricula.pdf', $p))->assertOk()->assertDownload('Matricula-' . $p->codigo . '.pdf');
        }
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.prematriculas.show', $p))
            ->assertSee(route('prematricula.pdf', $p), false);
        $this->actingAs(User::factory()->docente()->create())->get(route('prematricula.pdf', $p))->assertForbidden();
    }

    public function test_los_espacios_repetidos_se_juntan_al_guardar(): void
    {
        [$docente, $datos] = $this->escenario();

        $this->actingAs($docente)->post('/prematricula', array_merge($datos, [
            'est_nombre' => "  ANA      MARÍA ", 'est_apellido' => "SOLÍS \u{00A0}\t  MORA",
            'tut_nombre' => 'Laura    Mora   Pérez',
        ]))->assertSessionHasNoErrors();

        $e = Estudiante::firstOrFail();
        $this->assertSame('ANA MARÍA', $e->nombre);
        $this->assertSame('SOLÍS MORA', $e->apellido);
        $this->assertSame('Laura Mora Pérez', Tutor::firstOrFail()->nombre_completo);
    }

    public function test_la_boleta_siempre_queda_en_una_hoja(): void
    {
        [$docente, $datos] = $this->escenario();
        $largo = str_repeat('Del comando de Los Chiles cincuenta metros norte y trescientos este, casa verde. ', 4);
        $this->actingAs($docente)->post('/prematricula', array_merge($datos, [
            'est_poblado' => $largo, 'tut_poblado' => $largo,
            'tut2_nombre' => 'Rosa Mora Quintanilla Montiel', 'tut2_relacion' => 'Abuela', 'tut2_cedula' => '203330333',
            'tut3_nombre' => 'Pedro Pablo Quintanilla Montiel', 'tut3_relacion' => 'Tío',
            'padre_nombre' => 'Carlos Alberto Solís Quintanilla', 'padre_direccion' => $largo,
            'madre_nombre' => 'Laura María Mora Montiel', 'madre_direccion' => $largo,
        ]))->assertSessionHasNoErrors();

        $p = Prematricula::firstOrFail()->load(['estudiante.familiares', 'tutor', 'tutores', 'documentos', 'nivel', 'seccion', 'periodo', 'modalidad', 'carrera', 'user']);
        $pdf = \App\Services\BoletaPdfBuilder::boletaEnUnaPagina($p);
        $this->assertSame(1, preg_match_all('#/Type\s*/Page[^s]#', $pdf));
    }
}
