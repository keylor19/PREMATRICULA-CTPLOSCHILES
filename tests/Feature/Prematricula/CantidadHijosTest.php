<?php

namespace Tests\Feature\Prematricula;

use App\Exports\PrematriculasExport;
use App\Models\Carrera;
use App\Models\Modalidad;
use App\Models\Nivel;
use App\Models\Periodo;
use App\Models\Prematricula;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Maatwebsite\Excel\Excel as ExcelTipo;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/** Nocturna + estudiante mayor de edad: se pide la cantidad de hijos. */
class CantidadHijosTest extends TestCase
{
    use RefreshDatabase;

    private function escenario(): array
    {
        Mail::fake();
        $nocturna = Modalidad::create(['nombre' => 'Nocturna', 'activa' => true]);
        $periodo = Periodo::create([
            'anio' => now()->year, 'nombre' => 'Matrícula', 'activo' => true,
            'fecha_inicio' => now()->subDay()->toDateString(), 'fecha_fin' => now()->addMonth()->toDateString(),
        ]);
        $nivel = Nivel::create(['modalidad_id' => $nocturna->id, 'numero' => '10', 'nombre' => 'Décimo', 'seccion_inicio' => 1, 'seccion_fin' => 1, 'activo' => true]);
        $carrera = Carrera::create(['modalidad_id' => $nocturna->id, 'nivel_id' => $nivel->id, 'nombre' => 'Contabilidad', 'capacidad' => 10, 'activa' => true]);
        $docente = User::factory()->docente()->create();
        $docente->modalidades()->attach($nocturna->id);

        return compact('nocturna', 'periodo', 'nivel', 'carrera', 'docente');
    }

    private function datos(array $e, array $extra = []): array
    {
        return array_merge([
            'modalidad_id' => $e['nocturna']->id, 'nivel_id' => $e['nivel']->id, 'carrera_id' => $e['carrera']->id,
            'est_nombre' => 'Rosa', 'est_apellido' => 'Mora', 'est_cedula' => '207770777',
            'est_nacimiento' => now()->subYears(30)->toDateString(), 'est_genero' => 'Femenino', 'est_nacionalidad' => 'Costarricense',
            'est_provincia' => 'Alajuela', 'est_canton' => 'Los Chiles', 'est_distrito' => 'Los Chiles', 'est_poblado' => 'Centro',
            'est_adecuacion' => 'No aplica', 'est_email_personal' => 'rosa@example.test', 'est_telefono' => '88887777',
            'colegio_procedencia' => 'Escuela Central', 'anio_cursado_anterior' => '2010',
            'fisico_cedula' => '1', 'fisico_notas' => '1',
        ], $extra);
    }

    public function test_nocturna_mayor_de_edad_exige_y_guarda_la_cantidad_de_hijos(): void
    {
        $e = $this->escenario();

        $this->actingAs($e['docente'])->post('/prematricula', $this->datos($e))
            ->assertSessionHasErrors('est_cantidad_hijos');

        $this->actingAs($e['docente'])->post('/prematricula', $this->datos($e, ['est_cantidad_hijos' => '3']))
            ->assertSessionHasNoErrors();

        $p = Prematricula::firstOrFail();
        $this->assertSame(3, $p->estudiante->cantidad_hijos);

        // Sale en la hoja de matrícula (detalle) y en el Excel.
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('admin.prematriculas.show', $p))->assertOk()->assertSee('Cantidad de hijos');
        $this->actingAs($e['docente'])->get(route('prematricula.pdf', $p))->assertOk();

        $ruta = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($ruta, Excel::raw(new PrematriculasExport($e['periodo']->id, $e['nocturna']->id), ExcelTipo::XLSX));
        $filas = IOFactory::load($ruta)->getSheet(0)->toArray();
        unlink($ruta);
        $fila = array_combine($filas[0], $filas[1]);
        $this->assertEquals(3, $fila['Cantidad de hijos']);
    }

    public function test_cero_hijos_es_valido(): void
    {
        $e = $this->escenario();

        $this->actingAs($e['docente'])->post('/prematricula', $this->datos($e, ['est_cantidad_hijos' => '0']))
            ->assertSessionHasNoErrors();
        $this->assertSame(0, Prematricula::firstOrFail()->estudiante->cantidad_hijos);

        // En el Excel sale 0, no una celda vacía.
        $ruta = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($ruta, Excel::raw(new PrematriculasExport($e['periodo']->id, $e['nocturna']->id), ExcelTipo::XLSX));
        $filas = IOFactory::load($ruta)->getSheet(0)->toArray();
        unlink($ruta);
        $this->assertSame('0', (string) array_combine($filas[0], $filas[1])['Cantidad de hijos']);
    }

    public function test_menor_de_edad_no_se_pide_ni_se_guarda(): void
    {
        $e = $this->escenario();

        $this->actingAs($e['docente'])->post('/prematricula', $this->datos($e, [
            'est_nacimiento' => now()->subYears(15)->toDateString(), 'est_cantidad_hijos' => '2',
            'tut_nombre' => 'Laura Mora', 'tut_relacion' => 'Madre', 'tut_cedula' => '202220222',
            'tut_telefono' => '82220000', 'tut_email' => 'laura@example.test',
            'tut_provincia' => 'Alajuela', 'tut_canton' => 'Los Chiles', 'tut_distrito' => 'Los Chiles', 'tut_poblado' => 'Centro',
            'principal' => '1', 'fisico_cedula_encargado' => '1',
        ]))->assertSessionHasNoErrors();

        $this->assertNull(Prematricula::firstOrFail()->estudiante->cantidad_hijos);
    }
}
